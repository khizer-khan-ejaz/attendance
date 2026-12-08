<?php

/*
|--------------------------------------------------------------------------
| Attd_Matrix punch feed (external biometric middleware)
|--------------------------------------------------------------------------
|
| The vendor endpoint takes a date and returns that day's raw device punches
| inside an envelope:
|
|     GET index.php?date=2026-08-06
|     { "status": true, "date": "2026-08-26", "count": 353,
|       "data": [{ "MID": "2", "Edatetime": "2026-08-26 09:04:40",
|                  "UserId": "SKY1090138", "PROCflg": "1" }, ...] }
|
| MID is the reader that recorded the punch and is stored in
| biometric_punches.device_id: 2 = entry reader (in), 1 = exit reader (out),
| 0 = reader reported no direction (unknown).
|
| Verified behaviour of the live endpoint (re-probed 2026-08-06):
|   - `date` is REQUIRED. Omitted or malformed, it answers HTTP 200 with
|     {status:false, message:"Invalid date format. Please use YYYY-MM-DD."}.
|   - Arbitrary historic dates work: 2026-07-15 and 2026-08-04/05 all returned
|     full days, so a missed sync can be backfilled.
|   - It exposes no acknowledge API on this script (writes go to the push URL
|     below).
|
| An earlier revision ignored all parameters and only ever served the current
| day; AttdMatrixClient still accepts that bare-array shape, and still filters
| locally, in case the vendor rolls back.
|
*/

return [

    'base_url' => env('ATTD_MATRIX_URL', 'http://157.66.30.170:85/Attd_Matrix/index.php'),

    'timeout' => (int) env('ATTD_MATRIX_TIMEOUT', 30),
    'retries' => (int) env('ATTD_MATRIX_RETRIES', 2),

    // Fallback device id, used only if the feed ever stops sending MID. Normally
    // device_id holds the MID of the reader that recorded the punch.
    'device_id' => env('ATTD_MATRIX_DEVICE_ID', 'attd_matrix'),

    /*
     | Name of the query parameter the vendor filters by. Set to null only if the
     | endpoint loses its filter again — the client then fetches whatever the feed
     | gives and filters locally instead.
     */
    'date_param'  => env('ATTD_MATRIX_DATE_PARAM', 'date'),
    'date_format' => env('ATTD_MATRIX_DATE_FORMAT', 'Y-m-d'),

    /*
    |----------------------------------------------------------------------
    | Outbound push (write endpoint)
    |----------------------------------------------------------------------
    |
    | attendance_api.php accepts a POST body that is a FLAT JSON ARRAY of punch
    | events — the same vocabulary the read feed uses, one object per event:
    |
    |     [{ "Edatetime": "2026-08-06 08:33:09", "UserId": "SKY1090103", "PROCflg": "1" }, ...]
    |
    | Each element becomes one row in the vendor's Mx_ATDEventTrn table, so we
    | send EVENTS (a check-in and a check-out are two records), not one summary
    | row per day. There is no envelope — no date/records wrapper, no auth token
    | unless the vendor adds one later.
    |
    | Verified behaviour of the live write endpoint (2026-08-06):
    |   - Replies HTTP 200 with `{status, inserted, failed, queries}`.
    |   - Prefixes the JSON with the literal text "Connected Successfully!", so
    |     the body is NOT valid JSON — AttdMatrixClient::push() strips it.
    |   - Returned inserted:0 / failed:0 for a 2-record probe, i.e. it echoes the
    |     SQL it built without reporting real row counts. Treat `inserted` as
    |     advisory until the vendor fixes the counter.
    |
    */
    'push' => [
        'enabled' => (bool) env('ATTD_MATRIX_PUSH_ENABLED', true),
        'url'     => env('ATTD_MATRIX_PUSH_URL', 'http://157.66.30.170:85/Attd_Matrix/attendance_api.php'),
        'method'  => env('ATTD_MATRIX_PUSH_METHOD', 'POST'),
        'token'   => env('ATTD_MATRIX_PUSH_TOKEN'),

        // Value written to PROCflg on every event we send ("1" = processed).
        'proc_flag' => env('ATTD_MATRIX_PUSH_PROCFLG', '1'),

        // Max events per HTTP request; larger days are sent in several batches.
        'chunk' => (int) env('ATTD_MATRIX_PUSH_CHUNK', 500),
    ],
];
