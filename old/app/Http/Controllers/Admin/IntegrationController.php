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
        'mail' => ['host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name', 'cc'],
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
}
