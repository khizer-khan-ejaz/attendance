<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model {
    protected $fillable = ['name', 'code', 'logo', 'timezone', 'address', 'email', 'phone'];

    public function locations()   { return $this->hasMany(Location::class); }
    public function departments() { return $this->hasMany(Department::class); }
    public function shifts()      { return $this->hasMany(Shift::class); }
    public function holidays()    { return $this->hasMany(Holiday::class); }
    public function leaveTypes()  { return $this->hasMany(LeaveType::class); }
    public function employees()   { return $this->hasMany(Employee::class); }
}
