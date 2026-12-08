<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Employee;
use App\Http\Controllers\Hr;
use App\Http\Controllers\Manager;
use App\Http\Controllers\Shared\ApprovalController;
use App\Http\Controllers\Shared\PortalProfileController;
use App\Http\Controllers\Shared\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public / Auth routes (Module 1)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    // Authenticated users go to their role home; guests to login.
    // (Prevents a / -> login -> / redirect loop, since the guest middleware
    //  bounces logged-in users back to / when no dashboard/home route exists.)
    if (auth()->check()) {
        return redirect()->route(auth()->user()->homeRoute());
    }
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::post('/login/otp/request', [AuthController::class, 'requestOtp'])->name('login.otp.request');
    Route::post('/login/otp/verify', [AuthController::class, 'loginWithOtp'])->name('login.otp.verify');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetOtp'])->name('password.otp');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');

    Route::get('/2fa', [AuthController::class, 'showTwoFactor'])->name('auth.2fa.show');
    Route::post('/2fa', [AuthController::class, 'verifyTwoFactor'])->name('auth.2fa.verify');

    Route::get('/auth/{provider}/redirect', [AuthController::class, 'redirectToProvider'])->name('auth.social.redirect');
    Route::get('/auth/{provider}/callback', [AuthController::class, 'handleProviderCallback'])->name('auth.social.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Employee portal (Modules 2-7) — any authenticated user with an employee
| profile, i.e. employee/manager/hr/admin all have access to their own data.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('app')->name('employee.')->group(function () {
    Route::get('/home', [Employee\DashboardController::class, 'home'])->name('home');
    Route::get('/more', fn () => view('employee.more'))->name('more');

    Route::post('/attendance/check-in', [Employee\AttendanceController::class, 'checkIn'])->name('attendance.checkin');
    Route::post('/attendance/check-out', [Employee\AttendanceController::class, 'checkOut'])->name('attendance.checkout');
    Route::post('/attendance/wfh', [Employee\AttendanceController::class, 'markWfh'])->name('attendance.wfh');
    Route::post('/attendance/qr', [Employee\AttendanceController::class, 'qrCheckIn'])->name('attendance.qr');
    Route::get('/attendance/history', [Employee\AttendanceController::class, 'history'])->name('attendance.history');

    Route::get('/profile', [Employee\ProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [Employee\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [Employee\ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/leaves', [Employee\LeaveController::class, 'index'])->name('leaves');
    Route::post('/leaves', [Employee\LeaveController::class, 'store'])->name('leaves.store');
    Route::post('/leaves/{leave}/cancel', [Employee\LeaveController::class, 'cancel'])->name('leaves.cancel');

    Route::get('/wfh', [Employee\WfhController::class, 'index'])->name('wfh');
    Route::post('/wfh', [Employee\WfhController::class, 'store'])->name('wfh.store');

    Route::get('/od', [Employee\OdController::class, 'index'])->name('od');
    Route::post('/od', [Employee\OdController::class, 'store'])->name('od.store');

    Route::get('/corrections', [Employee\CorrectionController::class, 'index'])->name('corrections');
    Route::post('/corrections', [Employee\CorrectionController::class, 'store'])->name('corrections.store');

    Route::get('/general-requests', [Employee\GeneralRequestController::class, 'index'])->name('general-requests');
    Route::post('/general-requests', [Employee\GeneralRequestController::class, 'store'])->name('general-requests.store');

    Route::get('/assets', [Employee\AssetController::class, 'index'])->name('assets');
    Route::post('/assets/requests', [Employee\AssetController::class, 'store'])->name('assets.requests.store');
    Route::get('/assets/requests/{assetRequest}', [Employee\AssetController::class, 'show'])->name('assets.requests.show');
    Route::post('/assets/requests/{assetRequest}/message', [Employee\AssetController::class, 'message'])->name('assets.requests.message');
    Route::post('/assets/requests/{assetRequest}/cancel', [Employee\AssetController::class, 'cancel'])->name('assets.requests.cancel');
});

// Biometric / RFID device webhook — no session auth, devices authenticate via a shared secret header instead.
Route::post('/webhooks/biometric', [Employee\AttendanceController::class, 'biometricWebhook'])
    ->middleware('biometric.secret')
    ->name('webhooks.biometric');

/*
|--------------------------------------------------------------------------
| Manager portal (Module 11)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:manager'])->prefix('manager')->name('manager.')->group(function () {
    Route::get('/dashboard', [Manager\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [PortalProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [PortalProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [PortalProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals');
    Route::post('/approvals/{type}/{id}', [ApprovalController::class, 'act'])->name('approvals.act');

    Route::get('/attendance/monthly-in-out', [ReportController::class, 'monthlyInOut'])->name('attendance.monthly-in-out');
    Route::get('/attendance/monthly-in-out/export', [ReportController::class, 'monthlyInOutExport'])->name('attendance.monthly-in-out.export');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::get('/reports/attendance-summary', [ReportController::class, 'attendanceSummary'])->name('reports.attendance');
    Route::get('/reports/attendance-summary/{employee}/detail', [ReportController::class, 'attendanceDetail'])->name('reports.attendance-detail');
    Route::get('/reports/late-arrival', [ReportController::class, 'lateArrival'])->name('reports.late');
    Route::get('/reports/early-exit', [ReportController::class, 'earlyExit'])->name('reports.early');
    Route::get('/reports/missed-punch', [ReportController::class, 'missedPunch'])->name('reports.missed');
    Route::get('/reports/leave-register', [ReportController::class, 'leaveRegister'])->name('reports.leave');
    Route::get('/reports/wfh', [ReportController::class, 'wfhReport'])->name('reports.wfh');
    Route::get('/reports/assets', [ReportController::class, 'assetReport'])->name('reports.assets');
    Route::get('/reports/overtime', [ReportController::class, 'overtimeReport'])->name('reports.overtime');
    Route::get('/reports/biometric', [ReportController::class, 'biometricPunchLog'])->name('reports.biometric');
    Route::get('/reports/biometric/{employee}/punches', [ReportController::class, 'biometricPunchDetail'])->name('reports.biometric.punches');
});

/*
|--------------------------------------------------------------------------
| HR portal (Module 12)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:hr'])->prefix('hr')->name('hr.')->group(function () {
    Route::get('/dashboard', [Hr\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [PortalProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [PortalProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [PortalProfileController::class, 'updatePassword'])->name('profile.password');

    Route::post('/payroll/lock', [Hr\DashboardController::class, 'lockMonth'])->name('payroll.lock');
    Route::post('/payroll/unlock', [Hr\DashboardController::class, 'unlockMonth'])->name('payroll.unlock');

    Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals');
    Route::post('/approvals/{type}/{id}', [ApprovalController::class, 'act'])->name('approvals.act');

    Route::get('/attendance/monthly-in-out', [ReportController::class, 'monthlyInOut'])->name('attendance.monthly-in-out');
    Route::get('/attendance/monthly-in-out/export', [ReportController::class, 'monthlyInOutExport'])->name('attendance.monthly-in-out.export');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::get('/reports/attendance-summary', [ReportController::class, 'attendanceSummary'])->name('reports.attendance');
    Route::get('/reports/attendance-summary/{employee}/detail', [ReportController::class, 'attendanceDetail'])->name('reports.attendance-detail');
    Route::get('/reports/late-arrival', [ReportController::class, 'lateArrival'])->name('reports.late');
    Route::get('/reports/early-exit', [ReportController::class, 'earlyExit'])->name('reports.early');
    Route::get('/reports/missed-punch', [ReportController::class, 'missedPunch'])->name('reports.missed');
    Route::get('/reports/corrections', [ReportController::class, 'correctionRequests'])->name('reports.corrections');
    Route::get('/reports/leave-register', [ReportController::class, 'leaveRegister'])->name('reports.leave');
    Route::get('/reports/leave-balance', [ReportController::class, 'leaveBalance'])->name('reports.leave-balance');
    Route::get('/reports/wfh', [ReportController::class, 'wfhReport'])->name('reports.wfh');
    Route::get('/reports/assets', [ReportController::class, 'assetReport'])->name('reports.assets');
    Route::get('/reports/overtime', [ReportController::class, 'overtimeReport'])->name('reports.overtime');
    Route::get('/reports/biometric', [ReportController::class, 'biometricPunchLog'])->name('reports.biometric');
    Route::get('/reports/biometric/{employee}/punches', [ReportController::class, 'biometricPunchDetail'])->name('reports.biometric.punches');
    Route::get('/reports/payroll', [ReportController::class, 'payrollReport'])->name('reports.payroll');
    Route::get('/reports/exceptions', [ReportController::class, 'exceptionReport'])->name('reports.exceptions');
    Route::get('/reports/export/{report}', [ReportController::class, 'exportCsv'])->name('reports.export');
});

/*
|--------------------------------------------------------------------------
| Admin portal (Module 13 + master data + Modules 16-19 configuration)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [PortalProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [PortalProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [PortalProfileController::class, 'updatePassword'])->name('profile.password');

    Route::resource('employees', Admin\EmployeeController::class);
    Route::post('/employees/{employee}/toggle-status', [Admin\EmployeeController::class, 'toggleStatus'])->name('employees.toggle-status');

    Route::get('/attendance/daily', [Admin\AttendanceController::class, 'daily'])->name('attendance.daily');
    Route::get('/attendance/daily/export', [Admin\AttendanceController::class, 'dailyExport'])->name('attendance.daily.export');
    Route::get('/attendance/mark', [Admin\AttendanceController::class, 'markForm'])->name('attendance.mark');
    Route::post('/attendance/mark', [Admin\AttendanceController::class, 'markStore'])->name('attendance.mark.store');
    Route::get('/attendance/mark/history', [Admin\AttendanceController::class, 'markHistory'])->name('attendance.mark.history');
    Route::get('/attendance/monthly', [Admin\AttendanceController::class, 'monthly'])->name('attendance.monthly');
    Route::get('/attendance/monthly/export', [Admin\AttendanceController::class, 'monthlyExport'])->name('attendance.monthly.export');
    Route::get('/attendance/employee/{employee}', [Admin\AttendanceController::class, 'employeeWise'])->name('attendance.employee');
    Route::get('/attendance/report', [Admin\AttendanceController::class, 'report'])->name('attendance.report');

    Route::get('/leaves', [Admin\LeaveController::class, 'index'])->name('leaves.index'); // read-only browse; act via approvals queue below

    Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals');
    Route::post('/approvals/{type}/{id}', [ApprovalController::class, 'act'])->name('approvals.act');

    Route::get('/attendance/monthly-in-out', [ReportController::class, 'monthlyInOut'])->name('attendance.monthly-in-out');
    Route::get('/attendance/monthly-in-out/export', [ReportController::class, 'monthlyInOutExport'])->name('attendance.monthly-in-out.export');
    Route::post('/attendance/monthly-in-out/email', [ReportController::class, 'monthlyInOutEmail'])->name('attendance.monthly-in-out.email');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::get('/reports/attendance-summary', [ReportController::class, 'attendanceSummary'])->name('reports.attendance');
    Route::get('/reports/attendance-summary/{employee}/detail', [ReportController::class, 'attendanceDetail'])->name('reports.attendance-detail');
    Route::get('/reports/late-arrival', [ReportController::class, 'lateArrival'])->name('reports.late');
    Route::get('/reports/early-exit', [ReportController::class, 'earlyExit'])->name('reports.early');
    Route::get('/reports/missed-punch', [ReportController::class, 'missedPunch'])->name('reports.missed');
    Route::get('/reports/corrections', [ReportController::class, 'correctionRequests'])->name('reports.corrections');
    Route::get('/reports/leave-register', [ReportController::class, 'leaveRegister'])->name('reports.leave');
    Route::get('/reports/leave-balance', [ReportController::class, 'leaveBalance'])->name('reports.leave-balance');
    Route::get('/reports/wfh', [ReportController::class, 'wfhReport'])->name('reports.wfh');
    Route::get('/reports/assets', [ReportController::class, 'assetReport'])->name('reports.assets');
    Route::get('/reports/overtime', [ReportController::class, 'overtimeReport'])->name('reports.overtime');
    Route::get('/reports/biometric', [ReportController::class, 'biometricPunchLog'])->name('reports.biometric');
    Route::get('/reports/biometric/{employee}/punches', [ReportController::class, 'biometricPunchDetail'])->name('reports.biometric.punches');
    Route::get('/reports/payroll', [ReportController::class, 'payrollReport'])->name('reports.payroll');
    Route::get('/reports/exceptions', [ReportController::class, 'exceptionReport'])->name('reports.exceptions');
    Route::get('/reports/audit-trail', [ReportController::class, 'auditTrail'])->name('reports.audit');
    Route::get('/reports/export/{report}', [ReportController::class, 'exportCsv'])->name('reports.export');

    // Module 13 - Master data
    Route::resource('companies', Admin\CompanyController::class)->except(['show', 'create', 'edit']);
    Route::resource('locations', Admin\LocationController::class)->except(['show', 'create', 'edit']);
    Route::post('/locations/{location}/qr', [Admin\LocationController::class, 'generateQr'])->name('locations.qr');
    Route::resource('departments', Admin\DepartmentController::class)->except(['show', 'create', 'edit']);
    Route::resource('categories', Admin\CategoryController::class)->except(['show', 'create', 'edit']);
    Route::resource('designations', Admin\DesignationController::class)->except(['show', 'create', 'edit']);
    Route::resource('shifts', Admin\ShiftController::class)->except(['show', 'create', 'edit']);
    Route::post('/shifts/roster', [Admin\ShiftController::class, 'assignRoster'])->name('shifts.roster');
    Route::resource('holidays', Admin\HolidayController::class)->except(['show', 'create', 'edit']);
    Route::resource('leave-types', Admin\LeaveTypeController::class)->except(['show', 'create', 'edit']);
    Route::resource('assets', Admin\AssetController::class)->except(['show', 'create', 'edit']);
    Route::get('/general-requests', [Admin\GeneralRequestController::class, 'index'])->name('general-requests.index');
    Route::get('/general-requests/{generalRequest}', [Admin\GeneralRequestController::class, 'show'])->name('general-requests.show');
    Route::post('/general-requests/{generalRequest}/status', [Admin\GeneralRequestController::class, 'updateStatus'])->name('general-requests.status');
    Route::get('/asset-requests', [Admin\AssetRequestController::class, 'index'])->name('asset-requests.index');
    Route::get('/notifications', [Admin\NotificationController::class, 'index'])->name('notifications');
    Route::get('/notifications/open/{type}/{id}', [Admin\NotificationController::class, 'open'])->name('notifications.open')->whereNumber('id');
    Route::post('/notifications/read-all', [Admin\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/asset-requests/unread',[Admin\AssetRequestController::class, 'unread'])->name('asset-requests.unread');
    Route::get('/asset-requests/{assetRequest}', [Admin\AssetRequestController::class, 'show'])->name('asset-requests.show');
    Route::post('/asset-requests/{assetRequest}/status', [Admin\AssetRequestController::class, 'updateStatus'])->name('asset-requests.status');
    Route::post('/asset-requests/{assetRequest}/message', [Admin\AssetRequestController::class, 'message'])->name('asset-requests.message');
    Route::get('/asset-requests/{assetRequest}/messages', [Admin\AssetRequestController::class, 'messages'])->name('asset-requests.messages');
    Route::post('/leave-types/{leaveType}/allocate', [Admin\LeaveTypeController::class, 'allocateBalances'])->name('leave-types.allocate');

    // Module 16 - Approval workflow engine configuration
    Route::get('/workflows', [Admin\WorkflowController::class, 'index'])->name('workflows.index');
    Route::post('/workflows', [Admin\WorkflowController::class, 'store'])->name('workflows.store');
    Route::post('/workflows/{workflow}/toggle', [Admin\WorkflowController::class, 'toggle'])->name('workflows.toggle');
    Route::delete('/workflows/{workflow}', [Admin\WorkflowController::class, 'destroy'])->name('workflows.destroy');

    // One-off repair: AM/PM slips from attendance corrections (GET = preview, POST = apply)
    Route::get('/tools/fix-ampm', [Admin\AmPmFixController::class, 'index'])->name('tools.fix-ampm');
    Route::post('/tools/fix-ampm', [Admin\AmPmFixController::class, 'apply'])->name('tools.fix-ampm.apply');
    // One-off repair: late arrivals saved as Present (Carbon 3 negative late_minutes)
    Route::get('/tools/fix-late', [Admin\LateFixController::class, 'index'])->name('tools.fix-late');
    Route::post('/tools/fix-late', [Admin\LateFixController::class, 'apply'])->name('tools.fix-late.apply');

    // Global attendance settings
    Route::get('/settings', [Admin\SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');

    // Module 19 - Integrations
    Route::get('/integrations', [Admin\IntegrationController::class, 'index'])->name('integrations.index');
    Route::post('/integrations/mail/test', [Admin\IntegrationController::class, 'testMail'])->name('integrations.mail.test');
    Route::post('/integrations/mail/test-missed-punch', [Admin\IntegrationController::class, 'testMissedPunch'])->name('integrations.mail.test-missed-punch');
    Route::get('/integrations/mail/preview/{key}', [Admin\IntegrationController::class, 'preview'])->name('integrations.mail.preview');
    Route::post('/integrations/{key}',[Admin\IntegrationController::class, 'update'])->name('integrations.update');

    // Attd_Matrix punch feed — pull / review / push by date
    Route::get('/attd-matrix', [Admin\AttdMatrixController::class, 'index'])->name('attd-matrix.index');
    Route::post('/attd-matrix/pull', [Admin\AttdMatrixController::class, 'pull'])->name('attd-matrix.pull');
    Route::post('/attd-matrix/push', [Admin\AttdMatrixController::class, 'push'])->name('attd-matrix.push');
    Route::post('/attd-matrix/process', [Admin\AttdMatrixController::class, 'process'])->name('attd-matrix.process');

    // Module 2 - Announcements
    Route::get('/announcements', [Admin\AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/announcements', [Admin\AnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('/announcements/{announcement}', [Admin\AnnouncementController::class, 'destroy'])->name('announcements.destroy');
});
