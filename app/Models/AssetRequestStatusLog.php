<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetRequestStatusLog extends Model {
    protected $fillable = ['asset_request_id', 'user_id', 'status', 'remarks'];

    public function request() { return $this->belongsTo(AssetRequest::class, 'asset_request_id'); }
    public function user()    { return $this->belongsTo(User::class); }
}
