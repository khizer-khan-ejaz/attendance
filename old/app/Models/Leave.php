<?php
namespace App\Models;

use App\Models\Concerns\OrdersByEmployeeCode;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasApprovalWorkflow;

class Leave extends Model {

    use OrdersByEmployeeCode;
    use HasApprovalWorkflow;

    protected $fillable = [
        'employee_id', 'leave_type_id', 'leave_type', 'from_date', 'to_date',
        'is_half_day', 'total_days', 'reason', 'documents',
        'status', 'current_step', 'admin_note', 'cancelled_by',
    ];

    protected $casts = [
        'from_date'   => 'date',
        'to_date'     => 'date',
        'is_half_day' => 'boolean',
        'documents'   => 'array',
    ];

    public const WORKFLOW_TYPE = 'leave';

    public function employee()  { return $this->belongsTo(Employee::class); }
    public function leaveType() { return $this->belongsTo(LeaveType::class); }
}
