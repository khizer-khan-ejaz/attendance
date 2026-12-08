<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricPunch extends Model {
    protected $fillable = ['device_id', 'employee_code', 'punch_time', 'punch_type', 'raw_payload', 'processed'];
    protected $casts = ['punch_time' => 'datetime', 'raw_payload' => 'array', 'processed' => 'boolean'];
}
