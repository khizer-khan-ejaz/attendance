<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalWorkflow extends Model {
    protected $fillable = ['company_id', 'request_type', 'department_id', 'location_id', 'name', 'is_default', 'is_active'];
    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean'];

    public function company()    { return $this->belongsTo(Company::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function location()   { return $this->belongsTo(Location::class); }
    public function steps()      { return $this->hasMany(ApprovalWorkflowStep::class, 'workflow_id')->orderBy('step_order'); }
}
