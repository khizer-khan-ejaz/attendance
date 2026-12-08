<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\OdRequest;
use App\Services\NotificationService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;

/** Module 7 - On Duty */
class OdController extends Controller {

    public function __construct(protected WorkflowService $workflow, protected NotificationService $notifications) {}

    public function index() {
        $employee = auth()->user()->employee;
        $requests = $employee->odRequests()->latest()->paginate(10);
        return view('employee.od', compact('requests'));
    }

    public function store(Request $request) {
        $request->validate([
            'type'      => 'required|in:client_visit,business_travel,official_meeting,training,conference,site_visit',
            'from_date' => 'required|date|after_or_equal:today',
            'to_date'   => 'required|date|after_or_equal:from_date',
            'location'  => 'nullable|string|max:255',
            'reason'    => 'required|string|max:500',
        ]);

        $employee = auth()->user()->employee;

        $od = OdRequest::create([
            'employee_id' => $employee->id,
            'type'        => $request->type,
            'from_date'   => $request->from_date,
            'to_date'     => $request->to_date,
            'location'    => $request->location,
            'reason'      => $request->reason,
            'status'      => 'pending',
            'current_step'=> 1,
        ]);

        $this->workflow->startWorkflow($od, OdRequest::WORKFLOW_TYPE, $employee);

        if ($employee->manager?->user) {
            $this->notifications->notify($employee->manager->user, 'approval_pending', ['type' => 'On Duty', 'employee' => $employee->user->name] + \App\Support\RequestDetails::mailData('od', $od));
        }

        return back()->with('success', 'On-Duty request submitted for approval.');
    }
}
