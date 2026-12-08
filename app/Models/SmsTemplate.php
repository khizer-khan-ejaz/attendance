<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsTemplate extends Model {
    protected $fillable = ['key', 'message', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
}
