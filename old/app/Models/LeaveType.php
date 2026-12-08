<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model {
    protected $fillable = [
        'company_id', 'name', 'code', 'days_per_year', 'is_paid',
        'requires_document', 'carry_forward', 'max_carry_forward', 'is_active',
    ];
    protected $casts = ['is_paid' => 'boolean', 'requires_document' => 'boolean', 'carry_forward' => 'boolean'];

    public function company()  { return $this->belongsTo(Company::class); }
    public function balances() { return $this->hasMany(LeaveBalance::class); }
    public function leaves()   { return $this->hasMany(Leave::class); }
}
