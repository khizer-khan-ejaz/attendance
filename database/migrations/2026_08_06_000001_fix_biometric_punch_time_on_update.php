<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Stop biometric_punches.punch_time being overwritten on every row update.
 *
 * `$table->timestamp('punch_time')` made it the FIRST timestamp column in the
 * table, and MySQL/MariaDB with explicit_defaults_for_timestamp=OFF silently
 * gives that column `DEFAULT current_timestamp() ON UPDATE current_timestamp()`.
 *
 * So every write to a punch row — notably `attendance:process-biometric` doing
 * `$punch->update(['processed' => true])` — replaced the real device time with
 * the moment of processing. Two consequences:
 *
 *   1. The punch audit trail was destroyed for every processed row.
 *   2. Ingestion dedupe keys on (employee_code, punch_time), so once a row was
 *      processed it stopped matching and the next sync re-imported the whole day.
 *
 * Declaring the column NULL DEFAULT NULL suppresses the implicit clauses. The
 * real punch time survives in raw_payload.Edatetime for feed rows, so this also
 * repairs what it can and drops the duplicates the bug produced.
 */
return new class extends Migration {

    public function up(): void {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return; // the implicit-timestamp rule is MySQL/MariaDB only
        }

        DB::statement('ALTER TABLE biometric_punches MODIFY punch_time TIMESTAMP NULL DEFAULT NULL');

        // Restore the device time from the payload we stored alongside it.
        DB::statement("
            UPDATE biometric_punches
               SET punch_time = JSON_UNQUOTE(JSON_EXTRACT(raw_payload, '$.Edatetime'))
             WHERE raw_payload IS NOT NULL
               AND JSON_UNQUOTE(JSON_EXTRACT(raw_payload, '$.Edatetime')) IS NOT NULL
               AND punch_time <> JSON_UNQUOTE(JSON_EXTRACT(raw_payload, '$.Edatetime'))
        ");

        // The repair collapses re-imported rows back onto their real timestamps,
        // which is where the duplicates become visible. A punch is unique by
        // (employee_code, punch_time) by definition, so keep the earliest row.
        DB::statement('
            DELETE p FROM biometric_punches p
              JOIN (
                    SELECT employee_code, punch_time, MIN(id) AS keep_id
                      FROM biometric_punches
                     WHERE punch_time IS NOT NULL
                  GROUP BY employee_code, punch_time
                    HAVING COUNT(*) > 1
                   ) d
                ON d.employee_code = p.employee_code
               AND d.punch_time    = p.punch_time
             WHERE p.id > d.keep_id
        ');
    }

    /**
     * Restores the original column definition only. The deleted duplicates and
     * the repaired timestamps are not recoverable — and reinstating the implicit
     * ON UPDATE clause reintroduces the bug, so rolling back is for schema
     * parity in a fresh rebuild, not for production use.
     */
    public function down(): void {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE biometric_punches MODIFY punch_time TIMESTAMP NOT NULL');
    }
};
