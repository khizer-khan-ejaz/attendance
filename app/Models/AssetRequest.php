<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetRequest extends Model {
    protected $fillable = [
        'employee_id', 'asset_id', 'type', 'title', 'description', 'status',
    ];

    public function employee() { return $this->belongsTo(Employee::class); }
    public function asset()    { return $this->belongsTo(Asset::class); }
    public function messages() { return $this->hasMany(AssetRequestMessage::class)->oldest(); }
    public function statusLogs() { return $this->hasMany(AssetRequestStatusLog::class)->latest(); }

    /** One distinct colour per status, used everywhere (admin + employee). */
    public static function statusColors(): array {
        return [
            'pending'   => '#f59e0b', // amber
            'wip'       => '#3b82f6', // blue
            'approved'  => '#0ea5e9', // sky
            'resolved'  => '#22c55e', // green
            'closed'    => '#334155', // slate
            'rejected'  => '#ef4444', // red
            'cancelled' => '#6b7280', // grey
        ];
    }

    public static function statusLabels(): array {
        return [
            'pending'   => 'Pending',
            'rejected'  => 'Rejected',
            'cancelled' => 'Cancelled',
            'wip'       => 'WIP',
            'approved'  => 'Approved',
            'resolved'  => 'Resolved',
            'closed'    => 'Closed',
        ];
    }

    public static function colorFor(?string $status): string {
        return static::statusColors()[$status] ?? '#6b7280';
    }

    public static function labelFor(?string $status): string {
        return static::statusLabels()[$status] ?? ucfirst((string) $status);
    }

    public function statusLabel(): string {
        return static::labelFor($this->status);
    }

    public function statusHex(): string {
        return static::colorFor($this->status);
    }
}
