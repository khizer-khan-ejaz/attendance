<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Services\NotificationService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Carbon\Carbon;

/** Module 5 - Leave Management */
class LeaveController extends Controller {

    public function __construct(protected WorkflowService $workflow, protected NotificationService $notifications) {}

    public function index() {
        $employee = auth()->user()->employee;
        $leaves = $employee->leaves()->with('leaveType')->latest()->paginate(10);
        $leaveTypes = LeaveType::where('company_id', $employee->company_id)->where('is_active', true)->get();
        $balances = $employee->leaveBalances()->with('leaveType')->where('year', now()->year)->get();
        return view('employee.leaves', compact('leaves', 'leaveTypes', 'balances'));
    }

    public function store(Request $request) {
        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'from_date'     => 'required|date|after_or_equal:' . now()->subMonth()->startOfMonth()->toDateString(),
            'to_date'       => 'required|date|after_or_equal:from_date',
            'is_half_day'   => 'nullable|boolean',
            'reason'        => 'required|string|max:500',
            'documents.*'   => 'nullable|file|max:5120',
        ]);

        // "Present required" days cannot be taken as leave — scoped to this employee's
        // work location (geo_radius_check: 1 = Office, 0 = Client; null/blank = All).
        $workType = (auth()->user()->employee?->geo_radius_check) ? 'office' : 'client';
        $holiday = \App\Models\Holiday::where('type', 'present_required')
            ->where(fn($q) => $q->whereNull('location')->orWhere('location', '')->orWhere('location', 'both')->orWhere('location', $workType))
            ->whereBetween('date', [$request->from_date, $request->to_date])->first();
        if ($holiday) {
            return back()->withInput()->withErrors([
                'from_date' => 'Leave not allowed for ' . Carbon::parse($holiday->date)->format('d M Y') . ' — this day is marked Present Required (attendance mandatory). Contact HR.',
            ]);
        }

        $employee  = auth()->user()->employee;
        $from      = Carbon::parse($request->from_date);
        $to        = Carbon::parse($request->to_date);
        $totalDays = $request->boolean('is_half_day') ? 0.5 : ($from->diffInWeekdays($to) + 1);

        // Optional Holiday is capped at its yearly quota (default 2 per year).
        $leaveType = LeaveType::find($request->leave_type_id);
        if ($leaveType && $leaveType->code === 'OH') {
            $limit = (float) ($leaveType->days_per_year ?: 2);
            $used  = Leave::where('employee_id', $employee->id)
                ->where('leave_type_id', $leaveType->id)
                ->whereYear('from_date', $from->year)
                ->whereNotIn('status', ['rejected', 'cancelled'])
                ->sum('total_days');
            if ($used + $totalDays > $limit) {
                return back()->withInput()->withErrors([
                    'leave_type_id' => 'You can apply only ' . rtrim(rtrim(number_format($limit, 1), '0'), '.') . ' Optional Holiday(s) in ' . $from->year . '. Already used: ' . rtrim(rtrim(number_format($used, 1), '0'), '.') . '.',
                ]);
            }
        }

        $docs = [];
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $docs[] = $file->store('leaves', 'public');
            }
        }

        $leave = Leave::create([
            'employee_id'   => $employee->id,
            'leave_type_id' => $request->leave_type_id,
            'from_date'     => $request->from_date,
            'to_date'       => $request->to_date,
            'is_half_day'   => $request->boolean('is_half_day'),
            'total_days'    => $totalDays,
            'reason'        => $request->reason,
            'documents'     => $docs,
            'status'        => 'pending',
            'current_step'  => 1,
        ]);

        $this->workflow->startWorkflow($leave, Leave::WORKFLOW_TYPE, $employee);

        if ($employee->manager?->user) {
            $this->notifications->notify($employee->manager->user, 'approval_pending', ['type' => 'leave', 'employee' => $employee->user->name] + \App\Support\RequestDetails::mailData('leave', $leave));
        }

        return back()->with('success', 'Leave application submitted successfully.');
    }

    public function cancel(Leave $leave) {
        $this->authorizeOwn($leave);
        if (!$leave->isPending()) {
            return back()->withErrors(['leave' => 'Only pending leave requests can be cancelled.']);
        }
        $leave->update(['status' => 'cancelled', 'cancelled_by' => auth()->id()]);
        return back()->with('success', 'Leave request cancelled.');
    }

    protected function authorizeOwn(Leave $leave): void {
        abort_unless($leave->employee_id === auth()->user()->employee->id, 403);
    }
}
