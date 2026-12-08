<?php
namespace App\Models;

use App\Models\Concerns\OrdersByEmployeeCode;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasApprovalWorkflow;

class WfhRequest extends Model {

    use OrdersByEmployeeCode;
    use HasApprovalWorkflow;

    protected $table = 'wfh_requests';
    protected $fillable = [
        'employee_id', 'type', 'from_date', 'to_date', 'reason',
        'location', 'internet_availability', 'manager_comments', 'status', 'current_step',
    ];
    protected $casts = ['from_date' => 'date', 'to_date' => 'date', 'internet_availability' => 'boolean'];

    public const WORKFLOW_TYPE = 'wfh';

    public function employee() { return $this->belongsTo(Employee::class); }
}
