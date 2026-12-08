<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\WfhRequest;
use App\Services\NotificationService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;

/** Module 6 - Work From Home */
class WfhController extends Controller {

    public function __construct(protected WorkflowService $workflow, protected NotificationService $notifications) {}

    public function index() {
        $employee = auth()->user()->employee;
        $requests = $employee->wfhRequests()->latest()->paginate(10);
        return view('employee.wfh', compact('requests'));
    }

    public function store(Request $request) {
        $request->validate([
            'type'                  => 'required|in:full_day,half_day,temporary,permanent',
            'from_date'             => 'required|date|after_or_equal:today',
            'to_date'               => 'required|date|after_or_equal:from_date',
            'reason'                => 'required|string|max:500',
            'location'              => 'nullable|string|max:255',
            'internet_availability' => 'nullable|boolean',
        ]);

        $employee = auth()->user()->employee;

        $wfh = WfhRequest::create([
            'employee_id'            => $employee->id,
            'type'                   => $request->type,
            'from_date'              => $request->from_date,
            'to_date'                => $request->to_date,
            'reason'                 => $request->reason,
            'location'               => $request->location,
            'internet_availability'  => $request->boolean('internet_availability', true),
            'status'                 => 'pending',
            'current_step'           => 1,
        ]);

        $this->workflow->startWorkflow($wfh, WfhRequest::WORKFLOW_TYPE, $employee);

        if ($employee->manager?->user) {
            $this->notifications->notify($employee->manager->user, 'approval_pending', ['type' => 'WFH', 'employee' => $employee->user->name] + \App\Support\RequestDetails::mailData('wfh', $wfh));
        }

        return back()->with('success', 'WFH request submitted for approval.');
    }
}
