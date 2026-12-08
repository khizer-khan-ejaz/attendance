<?php
namespace App\Services;

use App\Models\ApprovalAction;
use App\Models\ApprovalWorkflow;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Module 16 - Approval Workflow Engine
 *
 * Resolves the correct workflow for a request (by department/location, falling back
 * to the company default), creates the pending approval-action rows, and advances
 * a request through sequential (or parallel) steps as approvers act.
 */
class WorkflowService {

    /** Find the workflow that applies to this employee/request type. */
    public function resolveWorkflow(Employee $employee, string $requestType): ?ApprovalWorkflow {
        $query = ApprovalWorkflow::query()
            ->where('company_id', $employee->company_id)
            ->where('request_type', $requestType)
            ->where('is_active', true);

        return (clone $query)->where('department_id', $employee->department_id)->first()
            ?? (clone $query)->where('location_id', $employee->location_id)->first()
            ?? (clone $query)->where('is_default', true)->first()
            ?? $query->first();
    }

    /** Kick off approval tracking for a freshly-submitted request. */
    public function startWorkflow(Model $request, string $requestType, Employee $employee): void {
        $workflow = $this->resolveWorkflow($employee, $requestType);
        $steps = $workflow?->steps ?? collect();

        if ($steps->isEmpty()) {
            // No configured workflow -> single-step manager approval by default
            ApprovalAction::create([
                'request_type' => $requestType, 'request_id' => $request->id,
                'step_order' => 1, 'action' => 'pending',
            ]);
            return;
        }

        foreach ($steps as $step) {
            ApprovalAction::create([
                'request_type' => $requestType,
                'request_id'   => $request->id,
                'step_order'   => $step->step_order,
                'action'       => 'pending',
            ]);
        }
    }

    /** Who is allowed to act on the current pending step of this request? */
    public function currentApproverRole(Model $request, string $requestType): string {
        $employee = $request->employee;
        $workflow = $this->resolveWorkflow($employee, $requestType);
        $step = $workflow?->steps->firstWhere('step_order', $request->current_step);
        return $step->approver_role ?? 'manager';
    }

    public function totalSteps(Model $request, string $requestType): int {
        $employee = $request->employee;
        $workflow = $this->resolveWorkflow($employee, $requestType);
        return max(1, $workflow?->steps->count() ?? 1);
    }

    /**
     * Record an approve/reject action by $approver and advance the request.
     * Returns the new status string.
     */
    public function act(Model $request, string $requestType, User $approver, string $action, ?string $comments = null): string {
        return DB::transaction(function () use ($request, $requestType, $approver, $action, $comments) {
            $pending = ApprovalAction::where('request_type', $requestType)
                ->where('request_id', $request->id)
                ->where('step_order', $request->current_step)
                ->where('action', 'pending')
                ->lockForUpdate()
                ->first();

            if ($pending) {
                $pending->update([
                    'approver_id' => $approver->id,
                    'action'      => $action,
                    'comments'    => $comments,
                    'acted_at'    => now(),
                ]);
            }

            if ($action === 'rejected') {
                $request->status = 'rejected';
                $request->save();
                return 'rejected';
            }

            $total = $this->totalSteps($request, $requestType);
            if ($request->current_step >= $total) {
                $request->status = 'approved';
                $request->save();
                return 'approved';
            }

            $request->current_step += 1;
            $request->status = $request->current_step > 1 ? 'manager_approved' : 'pending';
            $request->save();
            return $request->status;
        });
    }

    /** Convenience: does $user have authority to approve at the request's current step? */
    public function canAct(Model $request, string $requestType, User $user): bool {
        if (!$request->isPending()) {
            return false;
        }
        // Admins may act at any step - checked before the per-step role so that a
        // manager-step request does not fall into the reporting-line test below.
        if ($user->role === 'admin') {
            return true;
        }

        $role = $this->currentApproverRole($request, $requestType);
        if ($role === 'manager') {
            $employee = $request->employee;
            return $user->employee && $employee->manager_id === $user->employee->id;
        }
        return $user->role === $role;
    }
}
