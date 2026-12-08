<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalWorkflowStep extends Model {
    protected $fillable = ['workflow_id', 'step_order', 'approver_role', 'is_parallel', 'escalation_hours'];
    protected $casts = ['is_parallel' => 'boolean'];

    public function workflow() { return $this->belongsTo(ApprovalWorkflow::class, 'workflow_id'); }
}
