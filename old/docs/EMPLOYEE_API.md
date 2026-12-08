# Employee Add / Update API

A server-to-server endpoint for a third-party system (HRMS, payroll, joining
workflow) to push employee records into Skyper as JSON. It **creates** a new
employee or **updates** an existing one, keyed on `employee_id`.

- Endpoint: **`POST /api/integration/employees`**
- Read back: **`GET /api/integration/employees/{employee_id}`**
- Auth: **`X-Api-Key`** header (shared secret)
- Content type: `application/json`

---

## 1. Why it writes two tables

Every employee is two rows:

| Table | Holds | Key column |
|---|---|---|
| `users` | the **login / auth identity** — role, password, active flag | `email` = the **Employee ID** |
| `employees` | the **HR profile** — department, shift, contact email, GPS | `employee_id` |

`users.email` stores the **Employee ID**, not the contact address — it is the
login credential. The contact address lives in `employees.email`. The API writes
both rows in **one transaction**, so a half-created employee can never exist: if
anything fails, nothing is saved.

---

## 2. Authentication

Send the shared secret in the `X-Api-Key` header (a `Bearer` token is also
accepted):

```
X-Api-Key: your-secret-key
```

Set the key in `.env`:

```dotenv
EMPLOYEE_API_KEY=change-me-to-a-long-random-value
```

then `php artisan config:clear`. It can also be managed at runtime under
**Admin → Integrations** (`integration_settings` key `employee_api`, field
`api_key`), which takes precedence over the env value.

| Situation | Response |
|---|---|
| No key configured anywhere | `503` — endpoint disabled |
| Wrong / missing `X-Api-Key` | `401` |

---

## 3. Request body

Three shapes are accepted:

```jsonc
// a) single employee
{ "employee_id": "EMP1001", "name": "Aisha Khan", ... }

// b) explicit batch
{ "employees": [ { ... }, { ... } ] }

// c) top-level array
[ { ... }, { ... } ]
```

Each record is validated **independently**, so one bad record never rejects the
rest of the batch.

### Fields

| Field | Type | Required | Notes |
|---|---|---|---|
| `employee_id` | string | **always** | The key. Unique; also becomes the login. |
| `name` | string | on create | |
| `email` | email | no | Contact address (`employees.email`). Unique. |
| `password` | string (min 6) | no | Omit and we generate one + force a change on first login. |
| `role` | enum | no | `employee` (default) · `manager` · `hr` · `admin` |
| `phone` | string | no | |
| `department` | string | on create | Free-text label (stored as-is). |
| `designation` | string | on create | Free-text label. |
| `joining_date` | date `YYYY-MM-DD` | on create | |
| `date_of_birth` | date | no | |
| `gender` | enum | no | `male` · `female` · `other` |
| `employment_type` | enum | no | `full_time` (default) · `part_time` · `contract` · `intern` |
| `address` | string | no | |
| `status` | enum | no | `active` (default) · `inactive` |
| `office_lat` / `office_lng` | number | no | Per-employee geo-fence centre. |
| `geo_radius` | int ≥ 50 | no | Metres (default 200). |
| `geo_radius_check` | bool | no | Enforce the geo-fence (default true). |
| `emergency_contact_name` / `_phone` | string | no | |

### Foreign keys — by id or by name

Every reference can be given **two ways**: the direct internal id, or a
human-readable name. If both are sent, the **`*_id` wins**. A direct id is
validated to exist (an unknown id fails the record); an unknown **name** is
skipped without error — the free-text `department` / `designation` still carry
the label.

| Direct id | …or by name | Links to | Name matched by |
|---|---|---|---|
| `department_id` | `department_name` **or `department`** | `departments` | name (case-insensitive) — also sets `company_id` |
| `designation_id` | `designation_name` **or `designation`** | `designations` | name |
| `location_id` | `location_name` | `locations` | name |
| `shift_id` | `shift_name` | `shifts` | name |
| `manager_id` | `manager_employee_id` | `employees` | the manager's **`employee_id`** |
| `hr_id` | `hr_employee_id` | `employees` | the HR person's **`employee_id`** |
| `company_id` | — | `companies` | overrides the company inferred from the department |

`manager_id` and `hr_id` are the internal **`employees.id`** values (not the
Employee ID string). Use `manager_employee_id` / `hr_employee_id` if you prefer to
reference people by their Employee ID.

> **Create vs update.** On create, the NOT NULL columns (`name`, `department`,
> `designation`, `joining_date`) are required. On update every field is optional —
> send only what changed and the rest is left untouched (a patch).

### Defaults for company / department / designation / shift / location / manager / HR

If a payload names **no** company, department, designation, shift, location, manager, or HR
(and the free-text `department`/`designation` did not match a row), the API fills them in
from `config/employee_defaults.php` — **on create only**, and only for a field the
request did not resolve. An explicit value in the request always wins, and an
update never re-applies a default.

| Env key | Effect when the field is absent |
|---|---|
| `EMPLOYEE_DEFAULT_COMPANY_ID` | `company_id`; blank → follows the department, else first company (if `USE_FIRST`) |
| `EMPLOYEE_DEFAULT_DEPARTMENT_ID` | `department_id`; blank → first department (if `USE_FIRST`). Sets `company_id` too. |
| `EMPLOYEE_DEFAULT_DESIGNATION_ID` | `designation_id`; blank → first designation (if `USE_FIRST`) |
| `EMPLOYEE_DEFAULT_SHIFT_ID` | `shift_id` to assign; blank → first shift (if `USE_FIRST`) |
| `EMPLOYEE_DEFAULT_LOCATION_ID` | `location_id` to assign; blank → first location (if `USE_FIRST`). Its geo-fence is copied too. |
| `EMPLOYEE_DEFAULT_MANAGER_ID` | `manager_id` to assign. No first-row fallback — set only when pinned. |
| `EMPLOYEE_DEFAULT_HR_ID` | `hr_id` to assign. No first-row fallback. |
| `EMPLOYEE_DEFAULT_USE_FIRST` | `true` (default) → shift/location fall back to the first table row when the id above is blank. |

So a minimal payload (just name / department / designation / joining_date) still
lands a fully-populated employee. The `stored` block in the response shows exactly
which ids were assigned.

---

## 4. Responses

```jsonc
{
  "success": true,          // false if any record failed
  "processed": 3,
  "created": 1,
  "updated": 2,
  "failed": 0,
  "results": {
    "created": [ { "index": 0, "employee_id": "EMP1001", "id": 87 } ],
    "updated": [ { "index": 1, "employee_id": "EMP1002", "id": 42 } ],
    "failed":  [ ]
  }
}
```

| HTTP | Meaning |
|---|---|
| `200` | Every record succeeded |
| `207` | Partial — some created/updated, some failed (see `results.failed`) |
| `422` | Bad payload shape, or **every** record failed validation |
| `401` | Bad / missing API key |
| `503` | API key not configured |

A failed record reports its per-field errors:

```jsonc
{
  "index": 1,
  "employee_id": "EMP1003",
  "errors": {
    "name": ["The name field is required."],
    "email": ["The email field must be a valid email address."]
  }
}
```

---

## 5. Examples

Ready-to-use files live in [`docs/examples/`](examples/):

| File | Purpose |
|---|---|
| [`employee-single.json`](examples/employee-single.json) | Every field, one employee (references by name) |
| [`employee-with-ids.json`](examples/employee-with-ids.json) | Same, referencing manager/hr/location/shift by internal id |
| [`employee-batch.json`](examples/employee-batch.json) | Three employees in one call |
| [`employee-update.json`](examples/employee-update.json) | Patch — only the changed fields |
| [`push-employees.php`](examples/push-employees.php) | Standalone PHP/cURL client |

### curl — create or update one

```bash
curl -X POST https://your-host/api/integration/employees \
  -H "Content-Type: application/json" \
  -H "X-Api-Key: your-secret-key" \
  -d @docs/examples/employee-single.json
```

### curl — batch

```bash
curl -X POST https://your-host/api/integration/employees \
  -H "Content-Type: application/json" \
  -H "X-Api-Key: your-secret-key" \
  -d @docs/examples/employee-batch.json
```

### curl — read one back

```bash
curl https://your-host/api/integration/employees/EMP1001 \
  -H "X-Api-Key: your-secret-key"
```

### PHP client

```bash
SKYPER_URL=https://your-host SKYPER_API_KEY=your-secret-key \
  php docs/examples/push-employees.php
```

---

## 6. Behaviour notes

- **Idempotent.** Re-sending the same record updates it in place; running the
  same batch twice reports the second run as all-`updated`, never duplicates.
- **Passwords.** Omit `password` and a random one is set with
  `must_change_password = true`, so the third party need not manage credentials.
  Send one to control it yourself. Passwords are never returned.
- **Audit.** Each write is logged as `employee_api_created` /
  `employee_api_updated` in `audit_logs`.
- **Deletion is intentionally not exposed.** To deactivate someone, send
  `"status": "inactive"` rather than deleting the record, so their attendance
  history is preserved.

---

## 7. Files

| File | Role |
|---|---|
| [`routes/api.php`](../routes/api.php) | Route registration |
| [`app/Http/Middleware/ApiKeyMiddleware.php`](../app/Http/Middleware/ApiKeyMiddleware.php) | `X-Api-Key` shared-secret guard |
| [`app/Http/Controllers/Api/EmployeeController.php`](../app/Http/Controllers/Api/EmployeeController.php) | Validation, reference resolution, dual-write |
