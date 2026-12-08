<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetRequestMessage extends Model {
    protected $fillable = ['asset_request_id', 'user_id', 'message', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function request() { return $this->belongsTo(AssetRequest::class, 'asset_request_id'); }
    public function user()    { return $this->belongsTo(User::class); }

    /** Messages written by the employee who raised the request that the admin has not opened yet. */
    public function scopeUnreadByAdmin($q) {
        return $q->whereNull('asset_request_messages.read_at')
            ->whereExists(fn ($s) => $s->selectRaw('1')
                ->from('asset_requests')
                ->join('employees', 'employees.id', '=', 'asset_requests.employee_id')
                ->whereColumn('asset_requests.id', 'asset_request_messages.asset_request_id')
                ->whereColumn('employees.user_id', 'asset_request_messages.user_id'));
    }
}
