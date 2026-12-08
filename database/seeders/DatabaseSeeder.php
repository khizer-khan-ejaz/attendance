<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\{
    User, Employee, Location, Department,
    Shift, Holiday, LeaveType, LeaveBalance,
    ApprovalWorkflow, ApprovalWorkflowStep,
    Announcement, EmailTemplate, SmsTemplate, IntegrationSetting
};

class DatabaseSeeder extends Seeder {
    public function run(): void {

        // ── COMPANY / LOCATION / ORG STRUCTURE ─────────────────────────────
        // The company and the departments belong to DesignationSeeder, which
        // builds them from jobtitles.csv. Creating them here as well is what
        // used to blow up on companies.code once anything had run before.
        $this->callOnce(DesignationSeeder::class);

        $company = DesignationSeeder::company();
        $deptIt  = Department::where('company_id', $company->id)->where('code', 'IT')->first();

        $hqLocation = Location::firstOrCreate(
            ['company_id' => $company->id, 'code' => 'NOIDA-HQ'],
            [
                'name' => 'Head Office — Noida',
                'address' => 'H-89 Ground Floor, Sec-63 Noida, Uttar Pradesh, India',
                'lat' => 28.628796, 'lng' => 77.377561,
                'geo_radius' => 100, 'state' => 'Uttar Pradesh', 'country' => 'India',
            ],
        );

        // ── SHIFTS (Module 8) ──────────────────────────────────────────────
        $generalShift = Shift::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'General Shift'],
            [
                'type' => 'general',
                'start_time' => '09:30:00', 'end_time' => '18:30:00',
                'break_minutes' => 40, 'grace_minutes' => 15,
                'half_day_hours' => 4, 'full_day_hours' => 8,
                'is_night_shift' => false, 'week_off_days' => [0, 6],
            ],
        );

        // ── LEAVE TYPES (Module 5) ─────────────────────────────────────────
        $leaveTypeData = [
            ['Casual Leave',     'CL',   12, true,  false, true,  6],
            ['Sick Leave',       'SL',   12, true,  true,  false, 0],
            ['Earned Leave',     'EL',   15, true,  false, true,  15],
            ['Privilege Leave',  'PL',   10, true,  false, true,  5],
            ['Maternity Leave',  'ML',   182, true, true,  false, 0],
            ['Paternity Leave',  'PTL',  15, true,  true,  false, 0],
            ['Comp Off',         'CO',   0,  true,  false, false, 0],
            ['Optional Holiday', 'OH',   2,  true,  false, false, 0],
            ['Loss of Pay',      'LOP',  0,  false, false, false, 0],
            ['Special Leave',    'SPL',  5,  true,  true,  false, 0],
        ];
        $leaveTypes = [];
        foreach ($leaveTypeData as [$name, $code, $days, $paid, $doc, $carry, $maxCarry]) {
            $leaveTypes[$code] = LeaveType::firstOrCreate(
                ['company_id' => $company->id, 'code' => $code],
                [
                    'name' => $name,
                    'days_per_year' => $days, 'is_paid' => $paid, 'requires_document' => $doc,
                    'carry_forward' => $carry, 'max_carry_forward' => $maxCarry, 'is_active' => true,
                ],
            );
        }

        // ── HOLIDAYS (Module 9) ────────────────────────────────────────────
        $year = now()->year;
        $holidays = [
            ['Republic Day',     "$year-01-26", 'national'],
            ['Holi',             "$year-03-14", 'national'],
            ['Independence Day', "$year-08-15", 'national'],
            ['Gandhi Jayanti',   "$year-10-02", 'national'],
            ['Diwali',           "$year-11-08", 'national'],
            ['Christmas',        "$year-12-25", 'national'],
            ['Raksha Bandhan',   "$year-08-09", 'optional'],
        ];
        foreach ($holidays as [$name, $date, $type]) {
            Holiday::firstOrCreate(
                ['company_id' => $company->id, 'name' => $name, 'date' => $date],
                ['type' => $type, 'is_optional' => $type === 'optional'],
            );
        }

        // ── APPROVAL WORKFLOWS (Module 16) ─────────────────────────────────
        // Employee -> Manager -> HR for leave, WFH, OD and corrections.
        foreach (['leave', 'wfh', 'od', 'correction'] as $type) {
            $workflow = ApprovalWorkflow::firstOrCreate(
                ['company_id' => $company->id, 'request_type' => $type],
                [
                    'name'       => 'Standard ' . strtoupper($type) . ' Flow (Manager → HR)',
                    'is_default' => true,
                    'is_active'  => true,
                ],
            );
            ApprovalWorkflowStep::firstOrCreate(
                ['workflow_id' => $workflow->id, 'step_order' => 1],
                ['approver_role' => 'manager'],
            );
            ApprovalWorkflowStep::firstOrCreate(
                ['workflow_id' => $workflow->id, 'step_order' => 2],
                ['approver_role' => 'hr', 'escalation_hours' => 24],
            );
        }

        // ── USERS & EMPLOYEES ──────────────────────────────────────────────
        // users.email holds the Employee ID (the login credential);
        // the real contact address is stored on the employee row.
        // 1. Admin
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('admin123'), 'role' => 'admin',
                'phone' => '9990000001', 'is_active' => true,
            ],
        );
        $adminEmp = Employee::updateOrCreate(
            ['employee_id' => 'EMP000'],
            [
                'user_id' => $adminUser->id, 'email' => 'admin@admin.com', 'company_id' => $company->id,
                'department_id' => $deptIt?->id,
                'location_id' => $hqLocation->id, 'shift_id' => $generalShift->id,
                'phone' => '9990000001', 'department' => 'Information Technology', 'designation' => 'System Administrator',
                'joining_date' => '2021-04-01', 'address' => 'H-89 Ground Floor, Sec-63 Noida, Uttar Pradesh, India',
                'office_lat' => 28.628796, 'office_lng' => 77.377561, 'geo_radius' => 100, 'geo_radius_check' => true,
                'status' => 'active',
            ],
        );


        // ── ANNOUNCEMENTS (Module 2) ───────────────────────────────────────
        Announcement::firstOrCreate(
            ['company_id' => $company->id, 'title' => 'Welcome to the new Skyper Attendance portal'],
            [
                'body' => 'You can now apply for leave, WFH, on-duty and attendance corrections directly from your phone. Add this site to your home screen for an app-like experience.',
                'is_active' => true, 'published_at' => now(), 'created_by' => $adminUser->id,
            ],
        );
        Announcement::firstOrCreate(
            ['company_id' => $company->id, 'title' => 'Payroll cut-off reminder'],
            [
                'body' => 'Attendance for each month is locked on the 25th. Please raise any correction requests before that date.',
                'is_active' => true, 'published_at' => now()->subDays(2), 'created_by' => $adminUser->id,
            ],
        );

        // ── NOTIFICATION TEMPLATES (Module 14) ─────────────────────────────
        $templates = [
            ['leave_approved',      'Leave Approved',            'Your leave request from {from_date} to {to_date} has been approved.'],
            ['leave_rejected',      'Leave Rejected',            'Your leave request from {from_date} to {to_date} was not approved.'],
            ['wfh_approved',        'WFH Approved',              'Your work-from-home request has been approved.'],
            ['wfh_rejected',        'WFH Rejected',              'Your work-from-home request was not approved.'],
            ['od_approved',         'On-Duty Approved',          'Your on-duty request has been approved.'],
            ['od_rejected',         'On-Duty Rejected',          'Your on-duty request was not approved.'],
            ['correction_approved', 'Attendance Corrected',      'Your attendance correction has been approved and synced to payroll.'],
            ['correction_rejected', 'Correction Rejected',       'Your attendance correction request was not approved.'],
            ['approval_pending',    'Approval Required',         'A new {type} request from {employee} is awaiting your approval.'],
            ['late_check_in',       'Late Check-In Recorded',    'You checked in late today at {time}.'],
            ['missed_punch',        'Missed Punch',              'You missed your punch on {date}. Please raise a correction request.'],
            ['attendance_locked',   'Attendance Locked',         'Attendance for {month} has been locked for payroll processing.'],
        ];
        foreach ($templates as [$key, $subject, $body]) {
            EmailTemplate::firstOrCreate(['key' => $key], ['subject' => $subject, 'body_html' => '<p>' . $body . '</p>', 'is_active' => true]);
            SmsTemplate::firstOrCreate(['key' => $key], ['message' => $body, 'is_active' => true]);
        }

        // ── INTEGRATION PLACEHOLDERS (Module 19) — all disabled by default ──
        foreach ([
            'ldap', 'sap', 'oracle_erp', 'dynamics', 'sms_gateway',
            'whatsapp', 'biometric', 'google_oauth', 'microsoft_oauth',
        ] as $key) {
            IntegrationSetting::firstOrCreate(['key' => $key], ['config' => [], 'is_enabled' => false]);
        }

        // ── STAFF ROSTER ───────────────────────────────────────────────────
        // Last, so the location and shift the employees attach to already exist.
        $this->call(EmployeeSeeder::class);
    }
}
