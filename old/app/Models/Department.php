<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model {
    protected $fillable = ['company_id', 'name', 'code', 'parent_id', 'head_employee_id'];

    public function company()   { return $this->belongsTo(Company::class); }
    public function parent()    { return $this->belongsTo(Department::class, 'parent_id'); }
    public function children()  { return $this->hasMany(Department::class, 'parent_id'); }
    public function head()      { return $this->belongsTo(Employee::class, 'head_employee_id'); }
    public function employees() { return $this->hasMany(Employee::class); }
    public function designations() { return $this->hasMany(Designation::class); }
}
