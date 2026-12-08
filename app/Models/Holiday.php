<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model {
    protected $fillable = ['company_id', 'name', 'date', 'type', 'location', 'is_optional'];
    protected $casts = ['date' => 'date', 'is_optional' => 'boolean'];

    public function company()   { return $this->belongsTo(Company::class); }
}
