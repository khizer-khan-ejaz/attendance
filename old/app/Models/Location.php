<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model {
    protected $fillable = ['company_id', 'name', 'code', 'address', 'lat', 'lng', 'geo_radius', 'state', 'country'];

    public function company()   { return $this->belongsTo(Company::class); }
    public function employees() { return $this->hasMany(Employee::class); }
    public function holidays()  { return $this->hasMany(Holiday::class); }
}
