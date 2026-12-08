<?php
namespace App\Models;

use App\Models\Concerns\OrdersByEmployeeCode;
use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model {

    use OrdersByEmployeeCode;
    protected $fillable = ['employee_id', 'leave_type_id', 'year', 'allocated', 'used', 'carried_forward'];

    public function employee()  { return $this->belongsTo(Employee::class); }
    public function leaveType() { return $this->belongsTo(LeaveType::class); }

    public function getAvailableAttribute(): float {
        return (float) $this->allocated + (float) $this->carried_forward - (float) $this->used;
    }
}
