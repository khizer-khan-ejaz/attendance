<?php
/**
 * Example client — push employees into Skyper from a third-party system.
 *
 * Standalone PHP (no framework, just cURL) so it can be dropped into any
 * environment. Run:  php push-employees.php
 *
 * Reads employee-batch.json from this folder and POSTs it to the integration
 * endpoint, then prints the per-record result.
 */

$BASE_URL = getenv('SKYPER_URL') ?: 'http://127.0.0.1:8000';
$API_KEY  = getenv('SKYPER_API_KEY') ?: 'sky_test_9f3a2b7c1e0d4856';

$endpoint = rtrim($BASE_URL, '/') . '/api/integration/employees';
$payload  = file_get_contents(__DIR__ . '/employee-batch.json');

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Accept: application/json',
        'X-Api-Key: ' . $API_KEY,
    ],
]);

$body   = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error  = curl_error($ch);
curl_close($ch);

if ($error) {
    fwrite(STDERR, "Request failed: $error\n");
    exit(1);
}

echo "HTTP $status\n";

$data = json_decode($body, true);
if (!is_array($data)) {
    echo $body . "\n";
    exit($status >= 400 ? 1 : 0);
}

printf(
    "processed=%d  created=%d  updated=%d  failed=%d\n",
    $data['processed'] ?? 0,
    $data['created']   ?? 0,
    $data['updated']   ?? 0,
    $data['failed']    ?? 0
);

foreach ($data['results']['failed'] ?? [] as $fail) {
    $eid = $fail['employee_id'] ?? '(no id)';
    echo "  FAILED $eid:\n";
    foreach ($fail['errors'] as $field => $messages) {
        echo "    - $field: " . implode('; ', (array) $messages) . "\n";
    }
}

// HTTP 200 = all ok, 207 = partial, anything >=400 with no successes = failure.
exit(($status === 200 || $status === 207) ? 0 : 1);
