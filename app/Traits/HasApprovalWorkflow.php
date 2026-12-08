<?php
namespace App\Traits;

use App\Models\ApprovalAction;

/**
 * Shared behaviour for Leave, WfhRequest, OdRequest, AttendanceCorrection.
 * Each using model must define const WORKFLOW_TYPE and have status/current_step columns.
 */
trait HasApprovalWorkflow {

    public function approvalActions() {
        return ApprovalAction::where('request_type', static::WORKFLOW_TYPE)
            ->where('request_id', $this->id)
            ->orderBy('step_order');
    }

    public function isPending(): bool {
        return !in_array($this->status, ['approved', 'rejected', 'cancelled']);
    }

    public function isApproved(): bool {
        return $this->status === 'approved';
    }

    public function isRejected(): bool {
        return $this->status === 'rejected';
    }

    public function statusLabel(): string {
        return match ($this->status) {
            'pending'          => 'Pending',
            'manager_approved' => 'Awaiting HR',
            'approved'         => 'Approved',
            'rejected'         => 'Rejected',
            'cancelled'        => 'Cancelled',
            default            => ucfirst((string) $this->status),
        };
    }
}
