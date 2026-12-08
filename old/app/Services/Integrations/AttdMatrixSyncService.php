<?php
namespace App\Services\Integrations;

use App\Models\{BiometricPunch, Employee};
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Ingests the Attd_Matrix feed into biometric_punches for a given date.
 *
 * Ingestion is idempotent: a punch is keyed on (employee_code, punch_time), so
 * re-running a sync for the same date never duplicates rows. Converting those
 * punches into attendance records is left to the existing
 * `attendance:process-biometric` command, which already owns that logic.
 */
class AttdMatrixSyncService {

    public function __construct(protected AttdMatrixClient $client) {}

    /**
     * Fetch + store punches for $date.
     *
     * @return array{date:string, fetched:int, imported:int, duplicates:int, backfilled:int, unmatched:array<string>}
     */
    public function sync(Carbon $date): array {
        $punches = $this->client->fetch($date);

        $imported = 0;
        $duplicates = 0;
        $backfilled = 0;
        $unmatched = [];
        $knownCodes = Employee::pluck('employee_id')->filter()->flip();

        foreach ($punches as $punch) {
            $record = BiometricPunch::firstOrNew([
                'employee_code' => $punch['employee_code'],
                'punch_time'    => $punch['punch_time'],
            ]);

            // MID is the reader that produced the punch, stored as the device id.
            // Falls back to the configured id if the vendor ever drops the column.
            $deviceId = $punch['mid'] ?? config('attd_matrix.device_id');

            if ($record->exists) {
                $duplicates++;

                // Rows synced before the feed carried MID have the placeholder
                // device id and no direction; fill those in on re-sync rather
                // than leaving the history half-blind.
                //
                // The feed can carry two rows for one person at the same second
                // from different readers (e.g. MID 0 and MID 2), which collapse
                // onto this one row. Never let a directionless MID 0 overwrite a
                // reading that already knows in/out — otherwise each sync would
                // flip the row and the backfill count would never settle.
                $wouldDowngrade = $punch['punch_type'] === 'unknown' && $record->punch_type !== 'unknown';

                if ($punch['mid'] !== null && !$wouldDowngrade
                    && ($record->device_id !== $deviceId || $record->punch_type !== $punch['punch_type'])) {
                    $record->forceFill([
                        'device_id'  => $deviceId,
                        'punch_type' => $punch['punch_type'],
                    ])->save();
                    $backfilled++;
                }
            } else {
                $record->fill([
                    'device_id'   => $deviceId,
                    'punch_type'  => $punch['punch_type'], // MID 2 = in, 1 = out, else unknown
                    'raw_payload' => $punch['raw'],
                    'processed'   => false,
                ])->save();
                $imported++;
            }

            if (!$knownCodes->has($punch['employee_code'])) {
                $unmatched[$punch['employee_code']] = true;
            }
        }

        $summary = [
            'date'       => $date->toDateString(),
            'fetched'    => $punches->count(),
            'imported'   => $imported,
            'duplicates' => $duplicates,
            'backfilled' => $backfilled,
            'unmatched'  => array_keys($unmatched),
        ];

        AuditService::log('attd_matrix.synced', 'App\Models\BiometricPunch', null, null, $summary);

        return $summary;
    }

    /**
     * Punches already stored for a date, for the admin screen.
     *
     * Ordered by device code, then time within each code, so every person's
     * punches sit together and their first/last punch — the pair that becomes
     * check-in and check-out — can be read straight off the table.
     *
     * No longer filtered by device_id: that column now holds the feed's MID
     * (which reader recorded the punch), so it can no longer identify which
     * integration a row came from.
     */
    public function stored(Carbon $date): Collection {
        return BiometricPunch::whereDate('punch_time', $date->toDateString())
            ->orderBy('employee_code')
            ->orderBy('punch_time')
            ->get();
    }

    /**
     * Build the outbound payload for a date.
     *
     * The vendor stores punch EVENTS — one row per timestamp under a single
     * `Edatetime` column — so each attendance day expands into up to two
     * records: the check-in as `atdType` IN, the check-out as OUT.
     *
     * Rows with no matching device code, and days with no times recorded
     * (absent, leave, holiday), contribute nothing. A day still in progress
     * contributes just its check-in, because there is no check-out to send yet.
     *
     * Ordered by employee, then by time, so each person's in/out pair sits
     * together in the payload.
     *
     * @return list<array{Edatetime:string, UserId:string, PROCflg:string, atdType:string}>
     */
    public function outboundEvents(Carbon $date): array {
        $day  = $date->toDateString();
        $flag = (string) config('attd_matrix.push.proc_flag', '1');

        $events = [];

        $rows = \App\Models\Attendance::with('employee')
            ->whereDate('date', $day)
            ->get();

        foreach ($rows as $attendance) {
            $code = $attendance->employee?->employee_id;
            if (!$code) {
                continue; // no device code to send it against
            }

            foreach (['IN' => $attendance->check_in, 'OUT' => $attendance->check_out] as $type => $time) {
                if (!$time) {
                    continue; // nothing recorded for this end of the day
                }

                $stamp = $this->stamp($day, $time);
                if (!$stamp) {
                    continue; // malformed time — skip the event, not the run
                }

                $events[] = [
                    'Edatetime' => $stamp,
                    'UserId'    => (string) $code,
                    'PROCflg'   => $flag,
                    'atdType'   => $type,
                ];
            }
        }

        usort($events, fn ($a, $b) => [$a['UserId'], $a['Edatetime']] <=> [$b['UserId'], $b['Edatetime']]);

        return $events;
    }

    /** Join a Y-m-d day to an H:i:s time, or null when the time will not parse. */
    protected function stamp(string $day, string $time): ?string {
        try {
            return Carbon::parse($day . ' ' . $time)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
}
