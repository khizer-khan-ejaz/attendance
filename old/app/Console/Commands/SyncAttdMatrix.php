<?php
namespace App\Console\Commands;

use App\Services\Integrations\{AttdMatrixClient, AttdMatrixSyncService};
use Carbon\Carbon;
use Illuminate\Console\Command;

/** Pulls the Attd_Matrix punch feed into biometric_punches for a given date. */
class SyncAttdMatrix extends Command {
    protected $signature = 'attendance:sync-matrix
                            {--date= : Date to sync (Y-m-d). Defaults to today.}
                            {--process : Also run attendance:process-biometric afterwards}
                            {--push : Also push the day\'s attendance events back to the vendor}
                            {--dry-run : With --push, print the payload instead of sending it}';

    protected $description = 'Sync punches from the Attd_Matrix feed for a selected date';

    public function handle(AttdMatrixSyncService $sync, AttdMatrixClient $client): int {
        try {
            $date = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::today();
        } catch (\Throwable) {
            $this->error('Invalid --date. Use Y-m-d, e.g. --date=2026-08-06.');
            return self::FAILURE;
        }

        $this->info("Syncing Attd_Matrix punches for {$date->toDateString()}…");

        try {
            $result = $sync->sync($date);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->table(['Fetched', 'Imported', 'Duplicates', 'MID backfilled', 'Unmatched codes'], [[
            $result['fetched'], $result['imported'], $result['duplicates'],
            $result['backfilled'], count($result['unmatched']),
        ]]);

        if ($result['unmatched']) {
            $this->warn('No employee matches these device codes: ' . implode(', ', $result['unmatched']));
        }

        if ($result['fetched'] === 0) {
            $this->warn('The vendor reported no punches for ' . $date->toDateString()
                . ' — check the date is one the devices were actually running on.');
        }

        if ($this->option('process')) {
            $this->call('attendance:process-biometric', ['--date' => $date->toDateString()]);
        }

        if ($this->option('push')) {
            return $this->pushEvents($sync, $client, $date);
        }

        return self::SUCCESS;
    }

    /** Send the day's computed attendance back to the vendor's write endpoint. */
    protected function pushEvents(AttdMatrixSyncService $sync, AttdMatrixClient $client, Carbon $date): int {
        // Skip rather than throw when push is switched off, so the nightly
        // schedule does not report a failure on a deliberately read-only setup.
        if (!$client->pushEnabled()) {
            $this->warn('Push is disabled (ATTD_MATRIX_PUSH_ENABLED / ATTD_MATRIX_PUSH_URL) — nothing sent.');
            return self::SUCCESS;
        }

        $events = $sync->outboundEvents($date);

        if (!$events) {
            $this->warn('Nothing to push — no attendance with punch times for ' . $date->toDateString() . '.');
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->line(json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $this->info('Dry run — ' . count($events) . ' event(s) not sent.');
            return self::SUCCESS;
        }

        $this->info('Pushing ' . count($events) . ' event(s) to ' . $client->pushEndpoint() . '…');

        try {
            $result = $client->push($events);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->table(['Sent', 'Inserted', 'Failed'], [[$result['sent'], $result['inserted'], $result['failed']]]);
        $this->printBatches($result['batches']);

        if ($result['failed'] > 0) {
            return self::FAILURE;
        }
        if ($result['inserted'] === 0) {
            $this->warn('The endpoint reported 0 inserted — it returns a zero count even on success, '
                . 'so verify the rows landed in Mx_ATDEventTrn.');
        }

        return self::SUCCESS;
    }

    /**
     * Show what the vendor actually replied, batch by batch.
     *
     * Worth printing in full: the endpoint's counters are unreliable, so the raw
     * body (including any SQL it echoes back) is often the only real evidence a
     * push landed.
     *
     * @param  list<array{count:int, status:int, body:array}>  $batches
     */
    protected function printBatches(array $batches): void {
        if (!$batches) {
            return;
        }

        $this->newLine();
        $this->line('<comment>Vendor response per batch:</comment>');

        $this->table(
            ['#', 'Events', 'HTTP', 'Status', 'Inserted', 'Failed'],
            collect($batches)->map(fn ($b, $i) => [
                $i + 1,
                $b['count'],
                $b['status'],
                match ($b['body']['status'] ?? null) {
                    true    => 'true',
                    false   => 'false',
                    null    => '—',
                    default => (string) $b['body']['status'],
                },
                $b['body']['inserted'] ?? '—',
                $b['body']['failed'] ?? '—',
            ])->all()
        );

        if (!$this->output->isVerbose()) {
            $this->line('<comment>Re-run with -v to see each raw response body.</comment>');
            return;
        }

        foreach ($batches as $i => $batch) {
            $this->line('<comment>Batch ' . ($i + 1) . ' body:</comment>');
            $this->line(json_encode($batch['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
    }
}
