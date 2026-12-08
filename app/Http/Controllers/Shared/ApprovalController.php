<?php
namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\{AttendanceCorrection, Employee, Leave, OdRequest, WfhRequest};
use App\Services\NotificationService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Shared by Manager / HR / Admin portals (Modules 11, 12, 13).
 * Shows every pending request the current user is entitled to act on,
 * and records the approve/reject decision through the WorkflowService.
 */
class ApprovalController extends Controller {

    protected const MODEL_MAP = [
        'leave'      => Leave::class,
        'wfh'        => WfhRequest::class,
        'od'         => OdRequest::class,
        'correction' => AttendanceCorrection::class,
    ];

    public function __construct(protected WorkflowService $workflow, protected NotificationService $notifications) {}

    /**
     * Every request the current user can see, at every status.
     * Managers see their own reports; HR and Admin see the whole company.
     * Each row carries can_act so the view only offers buttons where the user
     * is the approver for that request's current step.
     */
    public function index(Request $request) {
        $user  = auth()->user();
        $scope = $this->scopeEmployeeIds($user);

        // Default to Pending; the "All" tab passes status=all to clear the filter.
        $status = $request->input('status') ?: 'pending';

        $requests = collect();
        foreach (self::MODEL_MAP as $type => $modelClass) {
            $items = $modelClass::with('employee.user')
                ->whereIn('employee_id', $scope)
                ->when($request->type && $request->type !== $type, fn($q) => $q->whereRaw('1 = 0'))
                ->when($status !== 'all', fn($q) => $q->where('status', $status))
                ->latest('created_at')
                ->get()
                ->map(fn($item) => [
                    'type'    => $type,
                    'model'   => $item,
                    'can_act' => $this->workflow->canAct($item, $type, $user),
                ]);
            $requests = $requests->concat($items);
        }

        $requests = $requests->sortByDesc(fn($i) => $i['model']->created_at)->values();

        // Counts are for the whole visible scope, independent of the active filter.
        $counts = ['all' => 0, 'pending' => 0, 'manager_approved' => 0, 'approved' => 0, 'rejected' => 0];
        foreach (self::MODEL_MAP as $type => $modelClass) {
            foreach ($modelClass::whereIn('employee_id', $scope)->pluck('status') as $rowStatus) {
                $counts['all']++;
                if (isset($counts[$rowStatus])) $counts[$rowStatus]++;
            }
        }

        $actionable = $requests->where('can_act', true)->count();

        return view('shared.approvals', compact('requests', 'counts', 'actionable', 'status'));
    }

    public function act(Request $request, string $type, int $id) {
        abort_unless(isset(self::MODEL_MAP[$type]), 404);
        $request->validate(['action' => 'required|in:approved,rejected', 'comments' => 'nullable|string|max:1000']);

        $modelClass = self::MODEL_MAP[$type];
        $item = $modelClass::with('employee.user')->findOrFail($id);
        $user = auth()->user();

        // Already approved/rejected (double-click, two tabs, or another approver got there
        // first): go back with a clear note instead of a bare 403 page.
        if (!$item->isPending()) {
            return redirect()->route($user->role . '.approvals')
                ->with('error', ucfirst($type) . ' request #' . $item->id . ' is already ' . str_replace('_', ' ', $item->status) . '.');
        }
        if (!$this->workflow->canAct($item, $type, $user)) {
            return redirect()->route($user->role . '.approvals')
                ->with('error', 'You are not the approver for this step of ' . $type . ' request #' . $item->id . '.');
        }

        $newStatus = DB::transaction(fn() => $this->workflow->act($item, $type, $user, $request->action, $request->comments));

        // Module 5 leave workflow side-effect: mark attendance & sync leave balance once fully approved.
        if ($type === 'leave' && $newStatus === 'approved') {
            $this->applyApprovedLeaveToAttendance($item);
        }
        if ($type === 'wfh' && $newStatus === 'approved') {
            $this->applyApprovedWfhToAttendance($item);
        }
        if ($type === 'correction' && $newStatus === 'approved') {
            $this->applyApprovedCorrection($item);
        }

        // Notify the employee on every action (manager approval, final approval, rejection).
        $employeeUser = $item->employee->user;
        $details = \App\Support\RequestDetails::mailData($type, $item->fresh(['employee.user']) ?? $item);
        if ($request->comments) {
            $details['details']['Comments'] = $request->comments;
        }
        if ($employeeUser && in_array($newStatus, ['approved', 'rejected', 'manager_approved'])) {
            $this->notifications->notify($employeeUser, $type . '_' . $newStatus, [
                'from_date' => $item->from_date ?? $item->attendance_date ?? '',
                'to_date'   => $item->to_date ?? '',
            ] + $details);
        }

        // When it advances to the next step, let that approver (HR) know it's their turn.
        if ($newStatus === 'manager_approved') {
            $nextApprover = $item->employee->hr?->user;
            if ($nextApprover) {
                $this->notifications->notify($nextApprover, 'approval_pending', [
                    'type'     => $type,
                    'employee' => $employeeUser->name ?? '',
                ] + $details);
            }
        }

        return back()->with('success', 'Request ' . $newStatus . '.');
    }

    /** Which employee_ids can this user act on requests for? */
    protected function scopeEmployeeIds($user) {
        if ($user->role === 'admin' || $user->role === 'hr') {
            return Employee::pluck('id');
        }
        if ($user->role === 'manager' && $user->employee) {
            return Employee::where('manager_id', $user->employee->id)->pluck('id');
        }
        return collect();
    }

    protected function applyApprovedLeaveToAttendance(Leave $leave): void {
        $period = \Carbon\CarbonPeriod::create($leave->from_date, $leave->to_date);
        foreach ($period as $date) {
            \App\Models\Attendance::updateOrCreate(
                ['employee_id' => $leave->employee_id, 'date' => $date->toDateString()],
                ['status' => 'leave']
            );
        }
        if ($leave->leave_type_id) {
            $balance = $leave->employee->leaveBalanceFor($leave->leave_type_id, $leave->from_date->year);
            if ($balance) {
                $balance->increment('used', $leave->total_days);
            }
        }
    }

    protected function applyApprovedWfhToAttendance(WfhRequest $wfh): void {
        $period = \Carbon\CarbonPeriod::create($wfh->from_date, $wfh->to_date);
        foreach ($period as $date) {
            \App\Models\Attendance::updateOrCreate(
                ['employee_id' => $wfh->employee_id, 'date' => $date->toDateString()],
                ['status' => 'wfh', 'check_in_type' => 'wfh']
            );
        }
    }

    protected function applyApprovedCorrection(AttendanceCorrection $correction): void {
        $attendance = \App\Models\Attendance::firstOrNew(
            ['employee_id' => $correction->employee_id, 'date' => $correction->attendance_date]
        );

        if ($correction->requested_check_in) {
            $attendance->check_in = $correction->requested_check_in;
        }
        if ($correction->requested_check_out) {
            $attendance->check_out = $correction->requested_check_out;
        }
        $attendance->status = 'present';
        $attendance->source = $attendance->source ?? 'web';
        $attendance->notes = trim(($attendance->notes ? $attendance->notes . ' | ' : '') . 'Corrected via request #' . $correction->id);
        $attendance->save();

        $correction->update(['synced_to_payroll' => true, 'attendance_id' => $attendance->id]);
    }
}
