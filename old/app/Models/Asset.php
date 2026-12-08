<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model {
    protected $fillable = [
        'asset_portal_id', 'name', 'asset_tag', 'type', 'with_bag', 'with_mouse',
        'assigned_to', 'status', 'issue_date', 'return_date', 'notes',
    ];

    protected $casts = [
        'issue_date'    => 'date',
        'return_date'   => 'date',
        'with_bag'      => 'boolean',
        'with_mouse'    => 'boolean',
    ];

    public function assignee() {
        return $this->belongsTo(Employee::class, 'assigned_to');
    }
}
