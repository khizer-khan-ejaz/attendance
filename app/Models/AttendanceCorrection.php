<?php
namespace App\Models;

use App\Models\Concerns\OrdersByEmployeeCode;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasApprovalWorkflow;

class AttendanceCorrection extends Model {

    use OrdersByEmployeeCode;
    use HasApprovalWorkflow;

    protected $fillable = [
        'employee_id', 'attendance_id', 'attendance_date', 'correction_type',
        'requested_check_in', 'requested_check_out', 'reason', 'remarks',
        'attachment_path', 'status', 'current_step', 'synced_to_payroll',
    ];
    protected $casts = ['attendance_date' => 'date', 'synced_to_payroll' => 'boolean'];

    public const WORKFLOW_TYPE = 'correction';

    public function employee()   { return $this->belongsTo(Employee::class); }
    public function attendance() { return $this->belongsTo(Attendance::class); }
}
