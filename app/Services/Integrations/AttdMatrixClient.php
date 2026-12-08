<?php
namespace App\Services\Integrations;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * HTTP client for the Attd_Matrix punch feed.
 *
 * Transport only — it fetches, validates and normalises the vendor payload.
 * Turning punches into attendance rows is AttdMatrixSyncService's job.
 */
class AttdMatrixClient {

    public function __construct(protected array $config) {}

    public static function make(): self {
        return new self(config('attd_matrix'));
    }

    /**
     * Pull punches for a date.
     *
     * The endpoint requires its date parameter — sending none is an error, not a
     * request for today — so we always send one, defaulting to today.
     *
     * @return Collection<int, array{employee_code:string, punch_time:Carbon, proc_flag:int, mid:?string, punch_type:string, raw:array}>
     */
    public function fetch(?Carbon $date = null): Collection {
        $date ??= Carbon::today();

        $query = [];
        if ($this->config['date_param']) {
            $query[$this->config['date_param']] = $date->format($this->config['date_format']);
        }

        $response = Http::timeout($this->config['timeout'])
            ->retry($this->config['retries'], 500, throw: false)
            ->acceptJson()
            ->get($this->config['base_url'], $query);

        if (!$response->successful()) {
            throw new RuntimeException("Attd_Matrix feed returned HTTP {$response->status()}.");
        }

        return $this->normalise($this->unwrap($response->json()), $date);
    }

    /**
     * Pull the punch list out of the response body.
     *
     * The endpoint answers with an envelope — {status, date, count, data} — and
     * reports a bad or missing date as status:false with a message rather than a
     * non-200. An older revision returned a bare array, so that shape is still
     * accepted in case the vendor rolls back.
     */
    protected function unwrap(mixed $body): array {
        if (!is_array($body)) {
            throw new RuntimeException('Attd_Matrix feed did not return JSON — the vendor probably served an error page.');
        }

        if (!array_key_exists('data', $body) && !array_key_exists('status', $body)) {
            return $body; // legacy flat array
        }

        if (($body['status'] ?? null) === false) {
            throw new RuntimeException(
                'Attd_Matrix feed rejected the request: ' . ($body['message'] ?? 'no reason given') . '.'
            );
        }

        if (!is_array($body['data'] ?? null)) {
            throw new RuntimeException('Attd_Matrix feed returned no "data" array.');
        }

        return $body['data'];
    }

    /**
     * Map raw vendor rows to our shape, dropping anything unusable and
     * (when the vendor cannot filter) keeping only the requested date.
     */
    protected function normalise(array $rows, Carbon $date): Collection {
        $wanted = $date->toDateString();
        $filterLocally = !$this->config['date_param'];

        return collect($rows)
            ->map(function ($row) {
                if (!is_array($row) || empty($row['UserId']) || empty($row['Edatetime'])) {
                    return null;
                }

                try {
                    $punchTime = Carbon::parse($row['Edatetime']);
                } catch (\Throwable) {
                    return null; // unparseable timestamp — skip rather than abort the run
                }

                return [
                    'employee_code' => trim((string) $row['UserId']),
                    'punch_time'    => $punchTime,
                    'proc_flag'     => (int) ($row['PROCflg'] ?? 0),
                    'mid'           => isset($row['MID']) ? trim((string) $row['MID']) : null,
                    'punch_type'    => $this->punchType($row['MID'] ?? null),
                    'raw'           => $row,
                ];
            })
            ->filter()
            ->when($filterLocally, fn ($c) => $c->filter(
                fn ($p) => $p['punch_time']->toDateString() === $wanted
            ))
            ->sortBy(fn ($p) => $p['punch_time']->getTimestamp())
            ->values();
    }

    /**
     * Direction the reader reported, from the feed's MID (machine id) column.
     *
     * Verified against the live feed on 2026-08-26: MID 2 is an entry reader and
     * 1 an exit reader. A third value, 0, appears on roughly ten punches a day
     * (and on some employees exclusively), so it means "reader did not say" and
     * maps to unknown rather than being forced into a direction.
     */
    protected function punchType(mixed $mid): string {
        return match (trim((string) $mid)) {
            '2'     => 'in',
            '1'     => 'out',
            default => 'unknown',
        };
    }

    /**
     * Send punch events to the vendor's write endpoint.
     *
     * $events must already be in the vendor's shape — a flat list of
     * ['Edatetime' => 'Y-m-d H:i:s', 'UserId' => '...', 'PROCflg' => '1',
     *  'atdType' => 'IN'|'OUT'] — one event per punch, so a check-in and a
     * check-out are two elements.
     * The body is posted as a bare JSON array with no envelope, and long days
     * are split into chunks so a single request never grows unbounded.
     *
     * @param  list<array{Edatetime:string, UserId:string, PROCflg:string, atdType:string}>  $events
     * @return array{sent:int, inserted:int, failed:int, batches:list<array>}
     */
    public function push(array $events): array {
        $push = $this->config['push'];

        if (!$push['enabled'] || !$push['url']) {
            throw new RuntimeException(
                'Outbound push is not configured. Set ATTD_MATRIX_PUSH_URL and ATTD_MATRIX_PUSH_ENABLED.'
            );
        }
        if (!$events) {
            return ['sent' => 0, 'inserted' => 0, 'failed' => 0, 'batches' => []];
        }

        $inserted = 0;
        $failed   = 0;
        $batches  = [];

        foreach (array_chunk($events, max(1, (int) $push['chunk'])) as $i => $chunk) {
            $request = Http::timeout($this->config['timeout'])
                ->retry($this->config['retries'], 500, throw: false)
                ->withHeaders(['Content-Type' => 'application/json']);

            if ($push['token']) {
                $request = $request->withToken($push['token']);
            }

            $response = $request->send(
                strtoupper($push['method']),
                $push['url'],
                ['json' => array_values($chunk)]
            );

            if (!$response->successful()) {
                throw new RuntimeException(
                    'Attd_Matrix push returned HTTP ' . $response->status() .
                    ' on batch ' . ($i + 1) . '.'
                );
            }

            $body = $this->decodeVendorBody($response->body());

            if (($body['status'] ?? null) === false) {
                throw new RuntimeException(
                    'Attd_Matrix push rejected batch ' . ($i + 1) . ': ' .
                    ($body['message'] ?? 'no reason given') . '.'
                );
            }

            $inserted += (int) ($body['inserted'] ?? 0);
            $failed   += (int) ($body['failed'] ?? 0);
            $batches[] = ['count' => count($chunk), 'status' => $response->status(), 'body' => $body];
        }

        return ['sent' => count($events), 'inserted' => $inserted, 'failed' => $failed, 'batches' => $batches];
    }

    /**
     * The endpoint prints "Connected Successfully!" before its JSON, so the raw
     * body never parses. Take everything from the first brace onward; if that
     * still isn't JSON, hand back the raw text rather than blowing up a sync.
     */
    protected function decodeVendorBody(string $body): array {
        $start = strpos($body, '{');
        $json  = $start === false ? null : json_decode(substr($body, $start), true);

        return is_array($json) ? $json : ['raw' => trim($body)];
    }

    public function endpoint(): string {
        return $this->config['base_url'];
    }

    public function pushEndpoint(): ?string {
        return $this->config['push']['url'];
    }

    public function pushEnabled(): bool {
        return $this->config['push']['enabled'] && (bool) $this->config['push']['url'];
    }
}
