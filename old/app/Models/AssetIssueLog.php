<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetIssueLog extends Model {
    protected $fillable = ['asset_id', 'employee_id', 'action', 'action_date', 'remarks'];

    protected $casts = ['action_date' => 'date'];

    public function asset() {
        return $this->belongsTo(Asset::class);
    }

    public function employee() {
        return $this->belongsTo(Employee::class);
    }
}
