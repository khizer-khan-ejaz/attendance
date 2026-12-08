<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneralRequestStatusLog extends Model {
    protected $fillable = ['general_request_id', 'user_id', 'status', 'remarks'];

    public function user() { return $this->belongsTo(User::class); }
}
