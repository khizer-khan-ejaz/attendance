<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ApprovalWorkflow, ApprovalWorkflowStep, Company, Department, Location};
use Illuminate\Http\Request;

/** Module 16 - Approval Workflow Engine configuration UI */
class WorkflowController extends Controller {

    public function index() {
        return view('admin.master.workflows', [
            'workflows'   => ApprovalWorkflow::with('steps', 'department', 'location')->get(),
            'companies'   => Company::all(),
            'departments' => Department::all(),
            'locations'   => Location::all(),
        ]);
    }

    public function store(Request $request) {
        $request->validate([
            'company_id'   => 'required|exists:companies,id',
            'request_type' => 'required|in:leave,wfh,od,correction',
            'name'         => 'required|string|max:255',
            'department_id'=> 'nullable|exists:departments,id',
            'location_id'  => 'nullable|exists:locations,id',
            'steps'        => 'required|array|min:1',
            'steps.*'      => 'in:manager,hr,admin',
        ]);

        $workflow = ApprovalWorkflow::create([
            'company_id'    => $request->company_id,
            'request_type'  => $request->request_type,
            'department_id' => $request->department_id,
            'location_id'   => $request->location_id,
            'name'          => $request->name,
            'is_default'    => $request->boolean('is_default'),
            'is_active'     => true,
        ]);

        foreach (array_values($request->steps) as $i => $role) {
            ApprovalWorkflowStep::create([
                'workflow_id'   => $workflow->id,
                'step_order'    => $i + 1,
                'approver_role' => $role,
                'is_parallel'   => false,
            ]);
        }

        return back()->with('success', 'Approval workflow created: ' . implode(' -> ', $request->steps));
    }

    public function toggle(ApprovalWorkflow $workflow) {
        $workflow->update(['is_active' => !$workflow->is_active]);
        return back()->with('success', 'Workflow ' . ($workflow->is_active ? 'enabled' : 'disabled') . '.');
    }

    public function destroy(ApprovalWorkflow $workflow) {
        $workflow->steps()->delete();
        $workflow->delete();
        return back()->with('success', 'Workflow removed.');
    }
}
