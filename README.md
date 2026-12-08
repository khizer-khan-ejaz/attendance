# SKY-ATTENDX — Employee Attendance & Workforce Management System

Laravel 11 application implementing the Employee Attendance & Leave Management Scope of Work:
attendance capture, leave, WFH, on-duty, attendance corrections, a configurable multi-level
approval workflow engine, role-based dashboards, reporting, audit trail, and a REST API with
an installable PWA for mobile.

---

## 1. Requirements

| Component | Version |
|---|---|
| PHP | 8.2+ (extensions: `pdo`, `mbstring`, `openssl`, `fileinfo`, `gd`; `ldap` only if using AD) |
| Composer | 2.x |
| MySQL / MariaDB | 8.0+ / 10.5+ (SQLite works for local testing) |
| Web server | Apache or Nginx with HTTPS |

> **HTTPS is required in production.** Browsers only expose the camera and GPS APIs on secure
> origins, so face capture and geofenced check-in will not work over plain HTTP.

---

## 2. Installation

```bash
composer install

cp .env.example .env
php artisan key:generate

# Edit .env — set DB_DATABASE / DB_USERNAME / DB_PASSWORD and APP_URL

php artisan migrate --seed
php artisan storage:link          # required: serves attendance photos & attachments

php artisan serve                 # local: http://localhost:8000
```

### Scheduled tasks

Three background jobs handle biometric reconciliation, approval reminders, and end-of-day
absentee marking. Add one cron entry:

```
* * * * * cd /path/to/attendx && php artisan schedule:run >> /dev/null 2>&1
```

| Command | Frequency | Purpose |
|---|---|---|
| `attendance:process-biometric` | every 5 min | Turns raw device punches into attendance rows |
| `approvals:send-reminders` | hourly | Nudges approvers on requests pending > 24h |
| `attendance:mark-absentees` | daily 23:30 | Marks no-punch employees absent / holiday / week-off |

---

## 3. Demo Logins

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@attendx.com` | `admin123` |
| HR Manager | `hr@attendx.com` | `hr123` |
| Reporting Manager | `manager@attendx.com` | `manager123` |
| Employee | `rahul@attendx.com` | `emp123` |
| Employee | `sneha@attendx.com` | `emp123` |
| Employee | `vikram@attendx.com` | `emp123` |

**Change these before going live.** Every role also has an employee profile, so managers, HR
and admins can mark their own attendance at `/app/home`.

---

## 4. Module Coverage

| # | Module | Status | Where |
|---|---|---|---|
| 1 | Authentication | Password, Mobile OTP, 2FA built. LDAP/AD + Google/Microsoft SSO built, need credentials | `/login` |
| 2 | Employee Dashboard | Complete | `/app/home` |
| 3 | Attendance Management | Web/mobile/GPS/face/QR complete. Biometric & RFID via webhook | `/app/home` |
| 4 | Attendance Correction | Complete, all 8 reason types + attachments | `/app/corrections` |
| 5 | Leave Management | Complete, 10 leave types + balances | `/app/leaves` |
| 6 | Work From Home | Complete | `/app/wfh` |
| 7 | On Duty | Complete | `/app/od` |
| 8 | Shift Management | Complete, 5 shift types + rosters | `/admin/shifts` |
| 9 | Holiday Calendar | Complete, location/department scoped | `/admin/holidays` |
| 10 | Attendance Calendar | Complete | `/admin/attendance/monthly` |
| 11 | Manager Dashboard | Complete | `/manager/dashboard` |
| 12 | HR Dashboard | Complete + payroll lock | `/hr/dashboard` |
| 13 | Admin Dashboard | Complete, all masters | `/admin/dashboard` |
| 14 | Notification Engine | Email + in-app live. SMS/WhatsApp adapters need gateway credentials | `/admin/integrations` |
| 15 | Reports | 13 reports + CSV export | `/admin/reports` |
| 16 | Approval Workflow Engine | Complete, fully configurable | `/admin/workflows` |
| 17 | RBAC | Complete, 4 roles | Middleware + `/admin/employees` |
| 18 | Audit Trail | Complete | `/admin/reports/audit-trail` |
| 19 | Integration | REST API live. ERP/AD/gateway adapters need credentials | `/admin/integrations` |
| 20 | Mobile Application | Installable PWA with offline queue | `/app/home` |

### What is built vs. what needs your credentials

Everything above is coded and wired. The items below are **adapter layers** — the code paths,
config screens, and interfaces exist, but they cannot be verified without live third-party
accounts, so budget integration testing time for each:

- **LDAP / Active Directory** — `App\Services\Auth\LdapAuthenticator`. Needs the PHP `ldap`
  extension plus host/port/bind DN under Admin → Integrations.
- **SMS / WhatsApp** — `App\Services\Gateways\*`. Ships with Twilio and Meta Cloud API examples
  and a safe log-only fallback, so notification flows work out of the box without an account.
- **SAP / Oracle ERP / MS Dynamics / Payroll** — config slots exist under Admin → Integrations;
  the outbound sync calls must be written against your specific ERP endpoints.
- **Biometric / RFID devices** — devices POST to `/webhooks/biometric` with an `X-Webhook-Secret`
  header. Payload mapping may need adjusting per device vendor.
- **Google / Microsoft SSO** — requires `laravel/socialite` credentials in `.env`.

### Native mobile apps

Modules 20's Android/iOS requirement is delivered as an **installable PWA**, not native store
apps. It covers GPS, face capture, QR, offline queueing, and installs to the home screen. If you
need true native apps for the Play Store / App Store, the REST API in `routes/api.php` is the
backend for them — but the apps themselves are a separate build.

---

## 5. Approval Workflow Engine

The SOW's configurable routing is implemented in `App\Services\WorkflowService`. Under
**Admin → Approval Workflows** you can build any chain per request type, and optionally scope it
to a department or location:

```
Employee → Manager
Employee → Manager → HR
Employee → HR
Employee → Manager → Admin
```

Resolution order: department-specific workflow → location-specific → company default → a single
Manager step as a safe fallback. Each decision is written to `approval_actions` for the audit
trail. Seeded default is **Manager → HR** for leave, WFH, OD, and corrections.

On final approval the engine applies the side effects automatically: leave marks attendance and
decrements the balance, WFH marks attendance as WFH, and corrections update the attendance row
and flag it as payroll-synced.

---

## 6. REST API (mobile / integrations)

Sanctum bearer tokens. Obtain one with `POST /api/login`.

```
POST   /api/login                 { login, password, device_name }   // login = Employee ID (email also accepted)
POST   /api/logout
GET    /api/me
GET    /api/attendance/today
GET    /api/attendance/history    ?month=&year=
POST   /api/attendance/punch      { type: check_in|check_out, latitude, longitude,
                                    photo_base64?, check_in_type?, client_uuid? }
GET    /api/leaves      POST /api/leaves
GET    /api/wfh         POST /api/wfh
GET    /api/od          POST /api/od
GET    /api/approvals/pending
POST   /api/biometric/webhook     (header: X-Webhook-Secret)
```

---

## 7. Geofencing & Attendance Rules

- Office check-ins are validated against the employee's `office_lat` / `office_lng` within
  `geo_radius` metres. Per-employee toggle: `geo_radius_check`.
- WFH and Client-Location check-ins skip the geofence by design.
- Late arrival, early exit, overtime, and half-day are derived from the employee's assigned
  shift (including grace period and night-shift midnight rollover) by
  `App\Services\AttendanceCalculatorService`. With no shift assigned, a 09:00–18:00 / 15-minute
  grace default applies.

---

## 8. Security Notes Before Go-Live

1. Change every seeded password, and set `APP_DEBUG=false` and `APP_ENV=production`.
2. Serve over HTTPS — camera and GPS will not function otherwise.
3. Set `BIOMETRIC_WEBHOOK_SECRET` so the device webhook is not publicly writable.
4. Attendance selfies and correction attachments are stored on the public disk and are readable
   by anyone with the URL. If that conflicts with your privacy policy, move them to a private
   disk and serve through an authenticated controller.
5. Review data-retention rules for attendance photos and GPS coordinates against local law.

---

## 9. Design System

The UI implements the **SKY-ATTENDX Portal** design spec. All tokens live in two stylesheets —
edit these, not individual views, to re-skin the product.

| File | Scope |
|---|---|
| `public/css/sky.css` | Back-office shell (Admin / Manager / HR) |
| `public/css/sky-app.css` | Mobile PWA (employee self-service) |

**Typography** Plus Jakarta Sans, 400–800.

**Core tokens**

```
--page        #eef1f6      --surface-1  #ffffff     --surface-2  #f4f6fa
--text-primary #0b1020     --text-secondary #525a70 --muted      #8a91a6
--brand       #2a56d6      --brand-grad linear-gradient(135deg,#1c3fae,#2a56d6,#2a9fd6)
--sidebar-bg  #0f1730 → #141d3a
--radius      14px         --radius-sm  9px
```

**Semantic palette** — each colour is a `solid / tint / text` triplet so badges, accent bars,
icon chips and meters stay legible against one another:

| Token | Solid | Used for |
|---|---|---|
| `good` | `#0ca30c` | Present, Approved |
| `warning` | `#f5a623` | Late, Pending |
| `serious` | `#ec835a` | Half day |
| `critical` | `#d03b3b` | Absent, Rejected |
| `violet` | `#6244c5` | On leave |
| `teal` | `#1baf9e` | WFH |
| `brand3` | `#2a78d6` | On duty |
| `neutral` | `#8a91a6` | Week off, Cancelled |

Status colours are applied server-side by helper methods on `App\Models\Attendance`
(`statusLabel()`, `statusChip()`, `statusIcon()`, `statusColors()`), so a status renders
identically in every screen and only has to be changed in one place.

**Mobile principles** carried over from the spec: one decision per screen (the punch clock is
the only large object), every other target ≥ 48 px, the geofence is stated in plain words
("34 m from office" rather than raw coordinates), the offline queue surfaces as a visible
banner rather than failing silently, and request status uses the workflow's own language
("Manager OK" mirrors the `manager_approved` stage) instead of relying on colour alone.

---

## 10. Project Structure

```
app/
├── Console/Commands/       Scheduled jobs (biometric, reminders, absentees)
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          Masters, workflows, integrations, employees
│   │   ├── Api/            REST API for PWA & integrations
│   │   ├── Employee/       Self-service: attendance, leave, WFH, OD, corrections
│   │   ├── Hr/             HR dashboard + payroll lock
│   │   ├── Manager/        Team dashboard
│   │   └── Shared/         Approvals queue + reports (role-scoped)
│   └── Middleware/         RoleMiddleware, AuditMiddleware, BiometricSecretMiddleware
├── Models/                 25 Eloquent models
├── Notifications/          WorkflowNotification (mail + database)
├── Services/
│   ├── Auth/               LdapAuthenticator
│   ├── Gateways/           SMS + WhatsApp adapters
│   ├── AttendanceCalculatorService.php
│   ├── WorkflowService.php     ← approval engine
│   ├── NotificationService.php
│   ├── AuditService.php
│   ├── GeoService.php
│   └── OtpService.php
└── Traits/HasApprovalWorkflow.php

resources/views/
├── admin/{master,employees,attendance,leaves}/
├── employee/               Mobile-first PWA screens
├── hr/  manager/  shared/  auth/  vendor/pagination/

public/
├── css/sky.css             Back-office design system
├── css/sky-app.css         Mobile PWA design system
└── manifest.json, service-worker.js, offline.html
```
