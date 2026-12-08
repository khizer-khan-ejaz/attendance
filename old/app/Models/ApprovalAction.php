<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalAction extends Model {
    protected $fillable = [
        'request_type', 'request_id', 'step_order', 'approver_id',
        'delegated_to', 'action', 'comments', 'acted_at',
    ];
    protected $casts = ['acted_at' => 'datetime'];

    public function approver()  { return $this->belongsTo(User::class, 'approver_id'); }
    public function delegate()  { return $this->belongsTo(User::class, 'delegated_to'); }
}
