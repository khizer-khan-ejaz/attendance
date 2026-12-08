<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IntegrationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Module 19 - Integration settings. Only outgoing mail (SMTP) is configured here;
 * the saved row overrides the .env mailer via AppServiceProvider::applyMailSettings().
 */
class IntegrationController extends Controller {

    protected const KEYS = [
        'mail' => ['host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name', 'cc',
                   'sig_name', 'sig_title', 'sig_mobile', 'sig_email'],
    ];

    public function index() {
        $settings = IntegrationSetting::all()->keyBy('key');
        return view('admin.master.integrations', ['settings' => $settings, 'definitions' => self::KEYS]);
    }

    public function update(Request $request, string $key) {
        abort_unless(array_key_exists($key, self::KEYS), 404);

        $config = [];
        foreach (self::KEYS[$key] as $field) {
            $config[$field] = $request->input($field);
        }

        IntegrationSetting::updateOrCreate(
            ['key' => $key],
            ['config' => $config, 'is_enabled' => $request->boolean('is_enabled')]
        );

        return back()->with('success', ucfirst(str_replace('_', ' ', $key)) . ' settings saved.');
    }

    /** Send a one-line test message through the saved SMTP settings. */
    public function testMail(Request $request) {
        $request->validate(['to' => 'required|email']);

        $setting = IntegrationSetting::get('mail');
        if (!$setting || !$setting->is_enabled) {
            return back()->with('error', 'Enable and save the mail settings before sending a test.');
        }

        try {
            Mail::raw(
                'This is a test message from ' . config('app.name') . '. Your SMTP settings are working.',
                fn ($m) => $m->to($request->input('to'))->subject(config('app.name') . ' — SMTP test')
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Test mail failed: ' . $e->getMessage());
        }

        return back()->with('success', 'Test email sent to ' . $request->input('to') . '.');
    }

    /**
     * Fire the real missed-punch reminder to one employee, for testing the
     * attendance:notify-missed-punches flow end to end from the UI.
     */
    public function testMissedPunch(Request $request, \App\Services\NotificationService $notifications) {
        $request->validate(['employee_id' => 'required|string']);

        $setting = IntegrationSetting::get('mail');
        if (!$setting || !$setting->is_enabled) {
            return back()->with('error', 'Enable and save the mail settings before sending a test.');
        }

        $employee = \App\Models\Employee::where('employee_id', $request->input('employee_id'))
            ->with('user')->first();

        if (!$employee || !$employee->user) {
            return back()->with('error', 'No employee found with code ' . $request->input('employee_id') . '.');
        }

        $to = $employee->user->routeNotificationForMail();
        if (!$to) {
            return back()->with('error', $employee->user->name . ' has no valid email address on file.');
        }

        try {
            $notifications->notify($employee->user, 'missed_punch', [
                'date' => now()->format('d M Y'),
                'name' => $employee->user->name,
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Missed-punch test failed: ' . $e->getMessage());
        }

        return back()->with('success', 'Missed-punch reminder sent to ' . $employee->user->name . ' (' . $to . ').');
    }

    /**
     * Every email the system sends: key => [name, recipient, when it goes out, sample data].
     * Workflow keys render through WorkflowNotification exactly as sent (an active
     * Email Template overrides the default text); 'otp' and 'smtp_test' are plain mails.
     */
    public static function mailCatalog(): array {
        $range = ['from_date' => now()->format('Y-m-d'), 'to_date' => now()->addDays(2)->format('Y-m-d')];
        $day   = ['from_date' => now()->format('Y-m-d')];
        $mk = fn ($name, $to, $when, $data = []) => compact('name', 'to', 'when', 'data');

        return [
            'approval_pending'            => $mk('New request awaiting approval', 'Manager / HR', 'An employee submits a leave, WFH, On-Duty or attendance correction (to the manager), and again to HR after the manager approves.', ['type' => 'leave', 'employee' => 'Rahul Sharma']),
            'leave_manager_approved'      => $mk('Leave — approved by manager', 'Employee', 'Manager approves a leave; it now waits for HR.', $range),
            'leave_approved'              => $mk('Leave approved', 'Employee', 'Leave is finally approved.', $range),
            'leave_rejected'              => $mk('Leave rejected', 'Employee', 'Leave is rejected.', $range),
            'wfh_manager_approved'        => $mk('WFH — approved by manager', 'Employee', 'Manager approves a WFH request; it now waits for HR.', $range),
            'wfh_approved'                => $mk('WFH approved', 'Employee', 'WFH request is finally approved.', $range),
            'wfh_rejected'                => $mk('WFH rejected', 'Employee', 'WFH request is rejected.', $range),
            'od_manager_approved'         => $mk('On-Duty — approved by manager', 'Employee', 'Manager approves an On-Duty request; it now waits for HR.', $range),
            'od_approved'                 => $mk('On-Duty approved', 'Employee', 'On-Duty request is finally approved.', $range),
            'od_rejected'                 => $mk('On-Duty rejected', 'Employee', 'On-Duty request is rejected.', $range),
            'correction_manager_approved' => $mk('Correction — approved by manager', 'Employee', 'Manager approves an attendance correction; it now waits for HR.', $day),
            'correction_approved'         => $mk('Attendance correction approved', 'Employee', 'Attendance correction is finally approved.', $day),
            'correction_rejected'         => $mk('Attendance correction rejected', 'Employee', 'Attendance correction is rejected.', $day),
            'missed_punch'                => $mk('Missed punch reminder', 'Employee', 'Every day at 10:10 AM (IST) to active employees who have not punched in and are not on leave / holiday.', ['date' => now()->format('d M Y'), 'name' => 'Rahul Sharma']),
            'otp'                         => $mk('Password reset code (OTP)', 'The user', 'Someone uses "Forgot password" on the login page.'),
            'smtp_test'                   => $mk('SMTP test', 'Address you type', 'You press "Send test" on this page.'),
        ];
    }

    /** Rendered HTML of one email, for the preview modal. */
    public function preview(string $key) {
        $cat = self::mailCatalog();
        abort_unless(isset($cat[$key]), 404);

        if ($key === 'otp' || $key === 'smtp_test') {
            $subject = $key === 'otp' ? 'Skyper Attendance — Password Reset Code' : config('app.name') . ' — SMTP test';
            $text = $key === 'otp'
                ? "Your Skyper Attendance password reset code is 482913. It is valid for 5 minutes. If you didn't request this, ignore this email."
                : 'This is a test message from ' . config('app.name') . '. Your SMTP settings are working.';
            $body = '<div style="font:12px sans-serif;background:#fff7ed;color:#9a3412;padding:8px 12px;">Sent as plain text.</div>'
                  . '<pre style="font:14px sans-serif;white-space:pre-wrap;padding:20px;">' . e($text) . '</pre>';
        } else {
            // Fill the details table from the latest real request of that type.
            $data = $cat[$key]['data'];
            $type = $key === 'approval_pending' ? 'correction' : explode('_', $key)[0];
            $model = [
                'leave' => \App\Models\Leave::class, 'wfh' => \App\Models\WfhRequest::class,
                'od' => \App\Models\OdRequest::class, 'correction' => \App\Models\AttendanceCorrection::class,
            ][$type] ?? null;
            if ($model && ($req = $model::with('employee.user')->latest('id')->first())) {
                $data += \App\Support\RequestDetails::mailData($type, $req);
            }
            $mail = (new \App\Notifications\WorkflowNotification($key, $data))->toMail(auth()->user());
            $subject = $mail->subject;
            $body = (string) $mail->render();
        }

        return response('<div style="font:13px sans-serif;padding:10px 12px;background:#f1f5f9;border-bottom:1px solid #e2e8f0;"><b>Subject:</b> '
            . e($subject) . '</div>' . $body);
    }
}
