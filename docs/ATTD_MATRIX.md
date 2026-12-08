# Attd_Matrix Integration

Two-way integration with the external Attd_Matrix biometric middleware.

**Inbound (working)** — pulls raw device punches into `biometric_punches`, which the existing
`attendance:process-biometric` job turns into attendance rows.

**Outbound (live, counts unreliable)** — posts punch events (check-in and check-out) to the
vendor's `attendance_api.php`.
Enabled by default; the endpoint reports `inserted:0` even on success, so treat its counts as
advisory. See [Enabling push](#4-enabling-push).

- Admin screen: **`/admin/attd-matrix`** (sidebar → Configuration → Attd_Matrix Sync)
- Read endpoint: `http://157.66.30.170:85/Attd_Matrix/index.php?date=YYYY-MM-DD`
- Write endpoint: `http://157.66.30.170:85/Attd_Matrix/attendance_api.php`

---

## 1. Verified endpoint behaviour

Probed against the live service on **2026-08-06**. These are measured facts, not assumptions
from a spec — there is no vendor documentation.

| Question | Finding |
|---|---|
| Response format | JSON envelope — `{status, date, count, data}` |
| Fields (per punch) | `MID`, `Edatetime`, `UserId`, `PROCflg` |
| Date filtering | **Yes — `?date=YYYY-MM-DD`, and it is required.** |
| Date range returned | **Any date.** 2026-07-15, 08-04, 08-05 and 08-06 all returned full days |
| Missing / bad date | HTTP **200** with `{status:false, message:"Invalid date format. Please use YYYY-MM-DD."}` |
| Auth | None |
| Server | IIS 10.0 / PHP 8.2.33 |

```
GET http://157.66.30.170:85/Attd_Matrix/index.php?date=2026-08-06
```

```json
{
  "status": true,
  "date": "2026-08-06",
  "count": 177,
  "data": [
    { "MID": "2", "Edatetime": "2026-08-26 09:04:40", "UserId": "SKY1090138", "PROCflg": "1" },
    { "MID": "1", "Edatetime": "2026-08-26 18:34:28", "UserId": "SKY1090138", "PROCflg": "1" }
  ]
}
```

> **This is a change.** An earlier probe found the endpoint ignoring every parameter and always
> serving the current day as a bare JSON array. The vendor has since added the filter and the
> envelope. `AttdMatrixClient::unwrap()` still accepts the old bare-array shape, and local
> date filtering still exists behind `ATTD_MATRIX_DATE_PARAM=null`, in case of a rollback.

`UserId` maps to `employees.employee_id`. `PROCflg` is the vendor's own processed flag and is
stored in `raw_payload` for reference — **our pipeline does not act on it**, because its meaning
is undocumented.

### MID — which reader recorded the punch

Added by the vendor and first seen on **2026-08-26**. It is stored in `biometric_punches.device_id`
and mapped to `punch_type`:

| MID | Meaning | `punch_type` |
|---|---|---|
| `2` | Entry reader | `in` |
| `1` | Exit reader | `out` |
| `0` | Reader reported no direction | `unknown` |

`MID = 0` is **not** an error case — it appears on 9–12 punches a day, and some employees produce
nothing else, so those readers simply do not declare a direction. Forcing them into in/out would
invent data.

Re-syncing a past date **backfills** `device_id` and `punch_type` on rows stored before MID
existed; the sync summary counts them under "MID backfilled".

> The feed can send **two rows for the same person at the same second** from different readers
> (observed: `SKY109041` at `10:58:01` with MID `0` and `2`). They collapse onto one row, because
> dedupe keys on `(employee_code, punch_time)`. A directionless `MID 0` is never allowed to
> overwrite a row that already knows in/out — otherwise every sync would flip the row and the
> backfill count would never settle.

Because `device_id` now carries MID, it can no longer identify which integration a row came from,
so `stored()` (the admin screen) no longer filters on it.

### Two consequences

1. **Date selection happens server-side.** The client always sends `date` (defaulting to today);
   it never asks for "whatever you have".
2. **A missed day can be backfilled.** Just re-run the sync with `--date=`. Verified against
   2026-08-04 — 399 punches pulled days later.

---

## 2. Configuration

All keys live in [`config/attd_matrix.php`](../config/attd_matrix.php) and are env-overridable.
Nothing is required for inbound sync to work — the defaults point at the live endpoint.

| Env key | Default | Purpose |
|---|---|---|
| `ATTD_MATRIX_URL` | the endpoint above | Feed URL |
| `ATTD_MATRIX_TIMEOUT` | `30` | HTTP timeout (seconds) |
| `ATTD_MATRIX_RETRIES` | `2` | Retry attempts on failure |
| `ATTD_MATRIX_DEVICE_ID` | `attd_matrix` | Fallback only — `device_id` normally holds the feed's `MID`. Used if the vendor stops sending MID |
| `ATTD_MATRIX_DATE_PARAM` | `date` | Query parameter the feed filters by. Set to empty **only** if the vendor removes the filter again — the client then filters locally. |
| `ATTD_MATRIX_DATE_FORMAT` | `Y-m-d` | Format for the above |
| `ATTD_MATRIX_PUSH_ENABLED` | `false` | Master switch for outbound |
| `ATTD_MATRIX_PUSH_URL` | *(null)* | Vendor write endpoint |
| `ATTD_MATRIX_PUSH_METHOD` | `POST` | HTTP verb for push |
| `ATTD_MATRIX_PUSH_TOKEN` | *(null)* | Sent as a bearer token if set |

Run `php artisan config:clear` after changing any of these.

---

## 3. Pulling data

### Admin screen

`/admin/attd-matrix` — pick a date, then:

| Button | Effect |
|---|---|
| **Pull from Device** | Fetches the feed and stores punches for the selected date |
| **Process to Attendance** | Rebuilds attendance for the selected date — first punch per device code as check-in, last as check-out |
| **Push Attendance** | Disabled until a write endpoint is configured |

The page shows punches received, how many matched an employee, unmatched device codes, and a
preview of the outbound payload.

The **Received** table is ordered by **device code**, then by time within each code, so each
person's punches form one contiguous block and the first/last pair that becomes check-in and
check-out is readable at a glance. Ordering comes from `stored()` in `AttdMatrixSyncService`. MySQL's
collation sorts codes case-insensitively, which is deliberate here — it keeps a mis-cased code like
`Sky1090001` next to `SKY1090001` instead of stranding it at the end of the table.

### Command line

```bash
php artisan attendance:sync-matrix                          # today
php artisan attendance:sync-matrix --date=2026-08-06        # explicit date
php artisan attendance:sync-matrix --date=2026-07-15        # backfill a past day
php artisan attendance:sync-matrix --process                # sync, then build attendance rows
```

Output (real run, `--date=2026-08-06`):

```
Fetched  Imported  Duplicates  MID backfilled  Unmatched codes
353      353       0           0               6
```

**Sync is idempotent.** Punches are keyed on `(employee_code, punch_time)`, so re-running the
same date imports nothing new — a second run of the above reports `0 imported / 63 duplicates`.
Safe to run on a short interval.

### Data flow

```
Attd_Matrix feed
      │  AttdMatrixClient::fetch()      normalise + filter to date
      ▼
biometric_punches                       deduped on (employee_code, punch_time)
      │  attendance:process-biometric   existing job, unchanged
      ▼
attendances                             check_in / check_out / late_minutes / status
```

Punches now arrive with a direction: `punch_type` is derived from `MID` (2 = in, 1 = out,
0 = unknown). **The processor does not use it yet** — attendance is still derived by the first/last
rule below. See the note at the end of this section.

### First in, last out — per device code, per day

`attendance:process-biometric` groups punches by **device code + calendar date** and takes the
**first punch as check-in** and the **last as check-out**. Everything in between — lunch, a step
outside, a second badge read at the same door — is movement and contributes nothing.

```
SKY109059 on 2026-08-26:  09:35:53  09:36:02  11:04:18  12:15:40  13:22:07  14:48:10
                          └─ check_in                                        └─ check_out
```

**MID is not consulted here.** It is stored on every punch and shown in the admin table and the
biometric report, but position decides direction. Keying on the earliest `in` was tried and
reverted: a person read by a directionless reader (MID 0) on arrival and by an entry reader hours
later had their check-in moved from `09:37:52` to `18:24:58`, shrinking a full day to 29 minutes.
The rule lives in one place — `span()` in `ProcessBiometricPunches` — if that trade-off ever
changes.

Each group is rebuilt from the **whole day's** punches, not just newly arrived ones, which means:

- A punch arriving later in the day simply **extends** `check_out`.
- Re-running the command produces byte-identical results — verified across 48 employees.
- A day with a **single punch** gets a check-in and **no check-out** (still on site).
- Rows that are `is_locked`, or whose `source` is not `biometric` (a manual or mobile entry), are
  **left untouched** and reported in the summary.

```bash
php artisan attendance:process-biometric                     # groups with unprocessed punches
php artisan attendance:process-biometric --date=2026-08-06    # rebuild that whole date
```

`--date` recomputes every group on the date regardless of the `processed` flag — that's how days
computed under older logic get corrected. On the admin screen, **Process to Attendance** applies it
to the selected date.

> Days are **calendar** days. A night shift crossing midnight becomes two groups, so the evening
> punch and the morning punch land on separate dates.

> **Mobile and web entries win over device punches.** A day whose attendance row already has a
> `check_in` from another source is left untouched — on 2026-08-26 that was 14 of 43 employees who
> had both an app check-in and badge reads. The biometric punches are still stored and visible in
> the report; they just do not overwrite what the employee submitted. Flip the guard in `apply()`
> if device data should take precedence.

---

## 4. Enabling push

Push is on by default (`ATTD_MATRIX_PUSH_ENABLED=true`) and points at `attendance_api.php`. To
turn it off, set that env key false and run `php artisan config:clear`; the button then greys out
and `AttdMatrixClient::push()` throws rather than posting into a void.

### Payload shape

A **flat JSON array of punch events** — no envelope. One element per timestamp under a single
`Edatetime` column, so a person's day produces **two records**: one for the check-in, one for the
check-out.

```json
[
  { "Edatetime": "2026-08-25 04:56:35", "UserId": "SKY1090103", "PROCflg": "1", "atdType": "IN" },
  { "Edatetime": "2026-08-25 21:53:06", "UserId": "SKY1090103", "PROCflg": "1", "atdType": "OUT" }
]
```

The timestamps are the attendance `check_in` and `check_out`, each prefixed with the attendance
date, and `atdType` names which one it is — `IN` for the check-in, `OUT` for the check-out. Events
are ordered by employee, then by time, so each person's IN/OUT pair sits together.

The loop is driven by a `type => time` map rather than a positional list, so the label can never
drift from the timestamp it describes.

A day still in progress contributes **only its check-in** — there is no check-out to send yet. Rows
send nothing when the employee has no matching device code, or the day has no times at all
(absent, leave, holiday). On 2026-08-25 that produced 82 events for 41 people.

`Edatetime` is also the **inbound** feed's timestamp field, parsed by
`AttdMatrixClient::normalise()` — the same vocabulary in both directions.

Built by `outboundEvents()` in
[`AttdMatrixSyncService.php`](../app/Services/Integrations/AttdMatrixSyncService.php). Long days
are split into batches of `ATTD_MATRIX_PUSH_CHUNK` (default 500).

### Response quirks

The endpoint prefixes its JSON with the literal text `Connected Successfully!`, so the raw body is
**not valid JSON** — `AttdMatrixClient::decodeVendorBody()` strips it. It also returned
`inserted:0 / failed:0` for a two-record probe, echoing the SQL it built instead of real row
counts, so **verify rows landed in `Mx_ATDEventTrn`** rather than trusting `inserted`.

### Seeing what the vendor replied

Because those counters can't be trusted, the reply is shown per batch rather than summarised away:

- **Admin screen** — a **Vendor Push Response** card appears after a push, listing each batch's
  event count, HTTP status, `status`/`inserted`/`failed`, and the raw bodies underneath. It is
  flashed for one request, so it disappears on the next page load.
- **CLI** — `--push` prints a per-batch table. Add `-v` to dump each raw response body:

```bash
php artisan attendance:sync-matrix --date=2026-08-06 --push -v
php artisan attendance:sync-matrix --date=2026-08-06 --push --dry-run   # print payload, send nothing
```

Fields the vendor omits render as `—` rather than `0`, so "didn't answer" is distinguishable from
"answered zero".

### Timing

Push **after the day closes**, not during it. Mid-day, most `OutTime` values are still `null`
because people haven't checked out. The natural slot is after `attendance:mark-absentees` runs
at 23:30, when the day's records are final.

Push runs automatically once a day as part of the nightly catch-up (see
[Operational warnings](#5-operational-warnings)), and on demand from the admin screen or
`attendance:sync-matrix --push`. Add `--dry-run` to print the payload without sending it.

---

## 5. Operational warnings

### The nightly catch-up

[`routes/console.php`](../routes/console.php) runs the whole round trip for the day just gone:

```php
Schedule::command('attendance:sync-matrix --date=yesterday --process --push')
    ->dailyAt('01:00')
    ->withoutOverlapping();
```

One command, three steps in order — **pull** yesterday's punches, **process** them into attendance,
**push** that attendance back to the vendor. It runs at 01:00, after `attendance:mark-absentees`
has closed the previous day at 23:30, so the figures being sent are final rather than mid-shift.

`--date=yesterday` is parsed by Carbon at run time, so the date is always relative to the run.
`withoutOverlapping()` stops a slow vendor from stacking runs, and the push step no-ops with a
warning when `ATTD_MATRIX_PUSH_ENABLED` is false rather than failing the job.

Verified on 2026-08-27: `347 fetched -> 26 attendance rows written -> 79 events` ready to push.
A day with no punches (a Sunday, say) reports zero and pushes nothing.

The 5-minute `attendance:process-biometric` still handles the current day; this only backfills and
finalises the previous one.

> **The scheduler itself must be running.** Laravel's schedule only fires if something runs
> `php artisan schedule:run` every minute. On this machine **nothing does** — there is no Windows
> task for it and no `schedule:work` process, so none of the entries above (including the existing
> 5-minute and 23:30 jobs) currently fire. Register it once, from an elevated prompt:
>
> ```
> schtasks /create /tn "Skyper Attendance Scheduler" /sc minute /mo 1 /tr "C:\xampp\php\php.exe \"D:\Laravel Projects\skyper-attendance v3\artisan\" schedule:run"
> ```
>
> For a quick test instead, run `php artisan schedule:work` in a terminal and leave it open.

### `punch_time` was being overwritten (fixed 2026-08-06)

`biometric_punches.punch_time` was the first `TIMESTAMP` column in its table, and MariaDB with
`explicit_defaults_for_timestamp=OFF` silently gave it
`DEFAULT current_timestamp() ON UPDATE current_timestamp()`. Every row update — including
`attendance:process-biometric` setting `processed = true` — replaced the real device time with the
processing time. That destroyed the punch audit trail and broke ingestion dedupe, so each sync
re-imported an entire day it had already stored.

Fixed by
[`2026_08_06_000001_fix_biometric_punch_time_on_update`](../database/migrations/2026_08_06_000001_fix_biometric_punch_time_on_update.php),
which drops the implicit clauses, repairs `punch_time` from `raw_payload.Edatetime`, and deletes
the duplicate rows the bug produced. **If you maintain a separate deployment DB, run
`php artisan migrate` there too** — the corruption is invisible until you compare `punch_time`
against `raw_payload`:

```sql
SELECT COUNT(*) FROM biometric_punches
 WHERE punch_time <> JSON_UNQUOTE(JSON_EXTRACT(raw_payload, '$.Edatetime'));
```

Attendance rows computed before the fix are unaffected — the processor read `punch_time` before
corrupting it.

### Unmatched device codes

Codes with no matching `employees.employee_id` are still stored, but produce no attendance. The
admin screen counts them and the command lists them.

Observed on 2026-08-06: `EXT0007`, `EXCONS003`, `Emp0001`, `Sky1090001`.

`Sky1090001` looks like a case mismatch against `SKY1090001` — matching is currently
**case-sensitive**. Decide whether these are genuinely unknown people or a casing problem before
relying on the totals.

### Plain HTTP

The feed is unauthenticated HTTP on a non-standard port. Punch data crosses the network in
clear text. If the server is not on a trusted private network, treat this as a finding for
[README §8 Security Notes](../README.md#8-security-notes-before-go-live).

---

## 6. Files

| File | Role |
|---|---|
| [`config/attd_matrix.php`](../config/attd_matrix.php) | Endpoint, timeouts, push settings |
| [`app/Services/Integrations/AttdMatrixClient.php`](../app/Services/Integrations/AttdMatrixClient.php) | HTTP transport — fetch, normalise, push |
| [`app/Services/Integrations/AttdMatrixSyncService.php`](../app/Services/Integrations/AttdMatrixSyncService.php) | Ingestion, dedupe, outbound payload |
| [`app/Console/Commands/SyncAttdMatrix.php`](../app/Console/Commands/SyncAttdMatrix.php) | `attendance:sync-matrix` |
| [`app/Http/Controllers/Admin/AttdMatrixController.php`](../app/Http/Controllers/Admin/AttdMatrixController.php) | Admin screen actions |
| [`resources/views/admin/master/attd_matrix.blade.php`](../resources/views/admin/master/attd_matrix.blade.php) | Admin screen |

`AttdMatrixClient` is bound as a singleton in `AppServiceProvider` — its constructor takes a
config array, so it cannot be autowired.

---

## 7. Troubleshooting

| Symptom | Cause / fix |
|---|---|
| Past date returns 0 punches | The devices logged nothing that day. The feed itself does serve history — check `index.php?date=…` in a browser. |
| `feed rejected the request: Invalid date format…` | The `date` parameter didn't reach the endpoint. Check `ATTD_MATRIX_DATE_PARAM` is `date`, then `php artisan config:clear`. |
| `Attd_Matrix feed returned HTTP 500` | Vendor server error. Check the endpoint in a browser. |
| `feed did not return JSON` / `returned no "data" array` | Vendor returned HTML or a changed envelope — usually an IIS error page. |
| Punches imported but no attendance | Run `attendance:process-biometric --date=…`, or use **Process to Attendance**. |
| `check_out` only seconds after `check_in` | Old behaviour — the processor took the *second* punch as check-out. Rebuild the day with `--date=`. |
| `check_out` empty for someone who left | Only one punch exists for that code and date. Pull again; the feed may not have the exit punch yet. |
| Attendance not updating for a date | The row is `is_locked`, or its `source` isn't `biometric`. Both are skipped by design and counted in the summary. |
| Employee shows "Unmatched" | No employee has that `employee_id`. Check for case differences. |
| Push button greyed out | Expected until `ATTD_MATRIX_PUSH_URL` and `ATTD_MATRIX_PUSH_ENABLED` are set. |
| Push says "not configured" after setting env | Run `php artisan config:clear`. |
| Duplicates climbing, imports zero | Correct behaviour on re-sync — those punches are already stored. |
