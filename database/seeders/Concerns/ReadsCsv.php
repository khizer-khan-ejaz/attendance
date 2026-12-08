<?php
namespace Database\Seeders\Concerns;

use Carbon\Carbon;

/**
 * Shared reader for the legacy exports in database/seeders/data.
 *
 * The files come straight out of Excel, so line endings are a mix of LF, CRLF
 * and bare CR (classic Mac). fgetcsv() only splits on LF, so the whole file is
 * normalised in memory before parsing.
 */
trait ReadsCsv {

    /** Rows of a data/*.csv file, keyed by column name. */
    protected function csv(string $file): array {
        $path = database_path("seeders/data/{$file}");
        $raw  = @file_get_contents($path);
        if ($raw === false) throw new \RuntimeException("Unable to read {$path}");

        $handle = fopen('php://memory', 'r+');
        fwrite($handle, preg_replace("/\r\n?/", "\n", $raw));
        rewind($handle);

        $header = fgetcsv($handle);
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || count($row) !== count($header)) continue;
            $rows[] = array_combine($header, $row);
        }
        fclose($handle);

        return $rows;
    }

    /** Legacy dates are d-m-y; zero dates and out-of-range junk become null. */
    protected function date(?string $value): ?string {
        $value = trim((string) $value);
        if ($value === '' || $value === 'NULL' || str_starts_with($value, '0000')) return null;

        foreach (['d-m-y', 'd-m-Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $value);
                if ($date && $date->year > 1900 && $date->year < 2100) return $date->toDateString();
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    /** Excel writes the string "NULL" for empty cells in some exports. */
    protected function text(?string $value): ?string {
        $value = trim((string) $value);

        return ($value === '' || $value === 'NULL') ? null : $value;
    }

    /** Last 10 digits, or null when there aren't enough to be a real number. */
    protected function phone(?string $value): ?string {
        $digits = preg_replace('/\D/', '', trim((string) $value));

        return strlen($digits) >= 10 ? substr($digits, -10) : null;
    }
}
