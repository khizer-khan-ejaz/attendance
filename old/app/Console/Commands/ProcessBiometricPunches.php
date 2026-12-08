<?php
namespace App\Console\Commands;

use App\Models\{Attendance, BiometricPunch, Employee};
use App\Services\AttendanceCalculatorService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Carbon\Carbon;

/**
 * Module 3 - Reconciles raw biometric/RFID punches into the attendances table.
 *
 * Devices fire a punch on every read — entering, leaving for lunch, coming back,
 * stepping out for a call. Attendance is derived per device code per day from
 * the ends of that day: the FIRST punch is the check-in and the LAST is the
 * check-out. Everything between them is movement and carries no meaning.
 *
 * The feed's MID column does say which reader produced each punch, and it is
 * stored, but it is deliberately not used here — see span().
 *
 * Each group is recomputed from the whole day's punches rather than from the new
 * ones alone, so a later punch simply extends check_out and re-running the
 * command never changes a result. Days are calendar days — a night shift that
 * crosses midnight lands in two groups.
 */
class ProcessBiometricPunches extends Command {
    protected $signature = 'attendance:process-biometric
                            {--date= : Recompute this date (Y-m-d) from every punch on it, processed or not}';

    protected $description = 'Process biometric/RFID punches into attendance (first punch in, last punch out)';

    public function handle(AttendanceCalculatorService $calculator): int {
        $date = null;

        if ($this->option('date')) {
            try {
                $date = Carbon::parse($this->option('date'))->toDateString();
            } catch (\Throwable) {
                $this->error('Invalid --date. Use Y-m-d, e.g. --date=2026-08-06.');
                return self::FAILURE;
            }
        }

        $groups = $this->groups($date);

        if ($groups->isEmpty()) {
            $this->info($date
                ? "No punches stored for {$date}."
                : 'No unprocessed punches.');
            return self::SUCCESS;
        }

        // employee_id is the device code; resolve every code in one query.
        $employees = Employee::whereIn('employee_id', $groups->pluck('employee_code')->unique())
            ->get()
            ->keyBy('employee_id');

        $written = $merged = $skippedLocked = $skippedForeign = $punchCount = 0;
        $unmatched = [];

        foreach ($groups as $group) {
            $punches = BiometricPunch::where('employee_code', $group->employee_code)
                ->whereDate('punch_time', $group->day)
                ->whereNotNull('punch_time')
                ->orderBy('punch_time')
                ->get();

            if ($punches->isEmpty()) {
                continue;
            }

            $punchCount += $punches->count();
            $employee = $employees->get($group->employee_code);

            if (!$employee) {
                $unmatched[$group->employee_code] = true;
                $this->markProcessed($punches);
                continue;
            }

            $outcome = $this->apply($calculator, $employee, $group->day, $punches);

            match ($outcome) {
                'locked'  => $skippedLocked++,
                'foreign' => $skippedForeign++,
                'merged'  => $merged++,
                default   => $written++,
            };

            $this->markProcessed($punches);
        }

        $this->table(
            ['Groups', 'Punches', 'Written', 'Merged (app+device)', 'Locked (skipped)', 'Manual (skipped)', 'Unmatched codes'],
            [[$groups->count(), $punchCount, $written, $merged, $skippedLocked, $skippedForeign, count($unmatched)]]
        );

        if ($unmatched) {
            $this->warn('No employee matches these device codes: ' . implode(', ', array_keys($unmatched)));
        }
        if ($skippedLocked) {
            $this->warn($skippedLocked . ' attendance row(s) are locked and were left untouched.');
        }
        if ($skippedForeign) {
            $this->warn($skippedForeign . ' attendance row(s) came from another source (manual/mobile) and were left untouched.');
        }

        return self::SUCCESS;
    }

    /**
     * The (device code, day) pairs to rebuild.
     *
     * Without --date only groups holding unprocessed punches are touched; with
     * it, every group on that date is rebuilt — which is how attendance computed
     * under older logic gets corrected.
     *
     * @return Collection<int, object{employee_code:string, day:string}>
     */
    protected function groups(?string $date): Collection {
        return BiometricPunch::query()
            ->selectRaw('employee_code, DATE(punch_time) as day')
            ->whereNotNull('punch_time')
            ->when($date,
                fn ($q) => $q->whereDate('punch_time', $date),
                fn ($q) => $q->where('processed', false),
            )
            ->groupBy('employee_code', 'day')
            ->orderBy('day')
            ->orderBy('employee_code')
            ->get();
    }

    /**
     * Write one day's attendance for one employee from its worked span.
     *
     * @param  Collection<int, BiometricPunch>  $punches  ordered by punch_time
     * @return string  'written', 'locked' or 'foreign'
     */
    protected function apply(
        AttendanceCalculatorService $calculator,
        Employee $employee,
        string $day,
        Collection $punches,
    ): string {
        $attendance = Attendance::firstOrNew(['employee_id' => $employee->id, 'date' => $day]);

        if ($attendance->is_locked) {
            return 'locked';
        }

        // A day settled by an approved attendance correction keeps the corrected
        // times. Re-processing the date (nightly matrix sync, admin "process",
        // --date) used to rebuild biometric-sourced rows from the raw punches and
        // silently undo the correction. Now it may only fill an end that is empty.
        if ($attendance->exists && \App\Models\AttendanceCorrection::where('employee_id', $employee->id)
                ->whereDate('attendance_date', $day)->where('status', 'approved')->exists()) {
            return $this->fillEmptyEnds($calculator, $attendance, $employee, $punches);
        }

        // A day already entered by hand or from the mobile app keeps its own times —
        // we never overwrite them. But if only one end was recorded there (e.g. the
        // employee checked IN on the app and OUT on the machine, or vice-versa),
        // fill the MISSING end from the day's device punches so both are captured.
        // `attendance:mark-absentees` writes absent/holiday/week_off placeholders with
        // source='web' and no check_in; those have no time so they don't reach here.
        if ($attendance->exists && $attendance->check_in && $attendance->source !== 'biometric') {
            return $this->mergeMissingEnd($calculator, $attendance, $employee, $day, $punches);
        }

        [$inAt, $outAt] = $this->span($punches);

        $checkIn = $calculator->evaluateCheckIn($employee, $inAt);

        $values = [
            'check_in'      => $inAt->format('H:i:s'),
            'check_in_type' => 'office',
            'source'        => 'biometric',
            'status'        => $checkIn['status'],
            'late_minutes'  => $checkIn['late_minutes'],
        ];

        if ($outAt) {
            $checkOut = $calculator->evaluateCheckOut($employee, $inAt, $outAt);

            $values += [
                'check_out'           => $outAt->format('H:i:s'),
                'early_leave_minutes' => $checkOut['early_leave_minutes'],
                'overtime_minutes'    => $checkOut['overtime_minutes'],
            ];
        }

        $attendance->fill($values)->save();

        return 'written';
    }

    /**
     * Merge the day's device punches with an app/manual row so the times reflect
     * BOTH sources: the earliest punch (app or device) becomes the check-in and the
     * latest becomes the check-out. e.g. device IN 09:39 + app 10:36 → check-in 09:39;
     * app IN 09:15 + device OUT 18:30 → check-out 18:30.
     *
     * Times are only widened, never trimmed, so a genuine app time is never lost.
     * Returns 'merged' when something changed, else 'foreign'.
     *
     * @param  Collection<int, BiometricPunch>  $punches  ordered by punch_time
     */
    protected function mergeMissingEnd(
        AttendanceCalculatorService $calculator,
        Attendance $attendance,
        Employee $employee,
        string $day,
        Collection $punches,
    ): string {
        // Earliest / latest device punch of the day.
        $deviceFirst = Carbon::parse($punches->first()->punch_time);
        $deviceLast  = Carbon::parse($punches->last()->punch_time);

        $appIn  = Carbon::parse($day . ' ' . $attendance->check_in);
        $appOut = $attendance->check_out ? Carbon::parse($day . ' ' . $attendance->check_out) : null;

        // Check-in = the earliest of app check-in and device first punch.
        $inAt = $deviceFirst->lessThan($appIn) ? $deviceFirst : $appIn;

        // Check-out = the latest of app check-out and device last punch (if it beats the in).
        $latest = $appOut && $appOut->greaterThan($deviceLast) ? $appOut : $deviceLast;
        $outAt  = $latest->greaterThan($inAt) ? $latest : null;

        $values  = [];
        $changed = false;

        if ($inAt->format('H:i:s') !== (string) $attendance->check_in) {
            $checkIn = $calculator->evaluateCheckIn($employee, $inAt);
            $values += [
                'check_in'     => $inAt->format('H:i:s'),
                'status'       => $checkIn['status'],
                'late_minutes' => $checkIn['late_minutes'],
            ];
            $changed = true;
        }

        if ($outAt && $outAt->format('H:i:s') !== (string) $attendance->check_out) {
            $checkOut = $calculator->evaluateCheckOut($employee, $inAt, $outAt);
            $values += [
                'check_out'           => $outAt->format('H:i:s'),
                'early_leave_minutes' => $checkOut['early_leave_minutes'],
                'overtime_minutes'    => $checkOut['overtime_minutes'],
            ];
            $changed = true;
        }

        if ($changed) {
            $attendance->fill($values)->save();
            return 'merged';
        }

        return 'foreign';
    }

    /**
     * For a corrected day: set check-in / check-out from the device only where the
     * row has none. Existing (corrected) times are never changed.
     *
     * @param  Collection<int, BiometricPunch>  $punches  ordered by punch_time
     * @return string 'merged' when an empty end was filled, else 'foreign'
     */
    protected function fillEmptyEnds(
        AttendanceCalculatorService $calculator,
        Attendance $attendance,
        Employee $employee,
        Collection $punches,
    ): string {
        [$inAt, $outAt] = $this->span($punches);
        $values = [];

        if (!$attendance->check_in) {
            $checkIn = $calculator->evaluateCheckIn($employee, $inAt);
            $values += ['check_in' => $inAt->format('H:i:s'), 'late_minutes' => $checkIn['late_minutes']];
        }

        $in = Carbon::parse($attendance->date->format('Y-m-d') . ' ' . ($values['check_in'] ?? $attendance->check_in));
        if (!$attendance->check_out && $outAt && $outAt->greaterThan($in)) {
            $values['check_out'] = $outAt->format('H:i:s');
        }

        if (!$values) {
            return 'foreign';
        }

        $attendance->fill($values)->save();
        return 'merged';
    }

    /**
     * The day's worked span: first punch in, last punch out.
     *
     * Position decides direction, not the reader's MID. A person can be read by
     * a directionless reader (MID 0) on arrival and by an entry reader hours
     * later — keying on the earliest IN then books the evening read as the
     * arrival and shrinks a full day to minutes. Taking the ends of the day
     * avoids that, at the cost of trusting the order rather than the label.
     *
     * MID is still stored on every punch (device_id + punch_type) and shown in
     * the admin table and the biometric report; it simply does not drive this.
     *
     * A single punch yields a check-in and no check-out — the person is still
     * on site, or the exit read never arrived.
     *
     * @param  Collection<int, BiometricPunch>  $punches  ordered by punch_time, never empty
     * @return array{0: Carbon, 1: ?Carbon}
     */
    protected function span(Collection $punches): array {
        $inAt  = Carbon::parse($punches->first()->punch_time);
        $outAt = Carbon::parse($punches->last()->punch_time);

        return [$inAt, $outAt->greaterThan($inAt) ? $outAt : null];
    }

    /** @param  Collection<int, BiometricPunch>  $punches */
    protected function markProcessed(Collection $punches): void {
        BiometricPunch::whereIn('id', $punches->pluck('id'))
            ->where('processed', false)
            ->update(['processed' => true]);
    }
}
