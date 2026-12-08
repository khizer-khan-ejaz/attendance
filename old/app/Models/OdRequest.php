<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasApprovalWorkflow;

class OdRequest extends Model {
    use HasApprovalWorkflow;

    protected $table = 'od_requests';
    protected $fillable = [
        'employee_id', 'type', 'from_date', 'to_date', 'location', 'reason', 'status', 'current_step',
    ];
    protected $casts = ['from_date' => 'date', 'to_date' => 'date'];

    public const WORKFLOW_TYPE = 'od';

    public function employee() { return $this->belongsTo(Employee::class); }
}
