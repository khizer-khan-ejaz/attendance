<?php
namespace App\Models;

use App\Models\Concerns\OrdersByEmployeeCode;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model {

    use OrdersByEmployeeCode;
    protected $fillable = [
        'employee_id', 'date', 'check_in', 'check_out',
        'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng',
        'check_in_photo', 'check_out_photo',
        'check_in_distance', 'check_out_distance',
        'check_in_type', 'source',
        'status', 'working_hours', 'late_minutes', 'early_leave_minutes',
        'overtime_minutes', 'is_locked', 'notes',
    ];
    protected $casts = ['date' => 'date', 'is_locked' => 'boolean'];

    public function employee() { return $this->belongsTo(Employee::class); }

    public function getWorkingHoursAttribute($value) {
        if ($this->check_in && $this->check_out) {
            $in  = \Carbon\Carbon::parse($this->check_in);
            $out = \Carbon\Carbon::parse($this->check_out);
            $diff = $in->diff($out);
            return $diff->h . 'h ' . $diff->i . 'm';
        }
        return $value ?? '--';
    }

    public function getStatusBadgeAttribute(): string {
        return match($this->status) {
            'present'  => '<span class="badge badge-present">Present</span>',
            'late'     => '<span class="badge badge-late">Late</span>',
            'absent'   => '<span class="badge badge-absent">Absent</span>',
            'half_day' => '<span class="badge badge-half">Half Day</span>',
            'leave'    => '<span class="badge badge-leave">On Leave</span>',
            'wfh'      => '<span class="badge badge-wfh">WFH</span>',
            'on_duty'  => '<span class="badge badge-od">On Duty</span>',
            'holiday'  => '<span class="badge badge-holiday">Holiday</span>',
            'week_off' => '<span class="badge badge-weekoff">Week Off</span>',
            default    => '<span class="badge">--</span>',
        };
    }

    /** Human-readable status label used across employee-facing screens. */
    public function statusLabel(): string {
        return match($this->status) {
            'half_day' => 'Half Day',
            'wfh'      => 'WFH',
            'on_duty'  => 'On Duty',
            'week_off' => 'Week Off',
            'leave'    => 'On Leave',
            default    => ucfirst((string) $this->status),
        };
    }

    /** Chip colour token used by the mobile employee views (chip-green, chip-red, ...). */
    public function statusChip(): string {
        return match($this->status) {
            'present'  => 'green',
            'late'     => 'yellow',
            'absent'   => 'red',
            'half_day' => 'purple',
            'leave'    => 'blue',
            'wfh'      => 'blue',
            'on_duty'  => 'purple',
            'holiday', 'week_off' => 'gray',
            default    => 'gray',
        };
    }

    /** Font Awesome icon name (without the fa- prefix) for this status. */
    public function statusIcon(): string {
        return match($this->status) {
            'present'  => 'check-circle',
            'late'     => 'clock',
            'absent'   => 'times-circle',
            'half_day' => 'adjust',
            'leave'    => 'umbrella-beach',
            'wfh'      => 'house-laptop',
            'on_duty'  => 'briefcase',
            'holiday'  => 'gift',
            'week_off' => 'bed',
            default    => 'circle',
        };
    }

    /** [background, foreground] hex pair for the icon tile in employee lists. */
    public function statusColors(): array {
        return match($this->status) {
            'present'  => ['#f0fdf4', '#22c55e'],
            'late'     => ['#fefce8', '#ca8a04'],
            'absent'   => ['#fef2f2', '#ef4444'],
            'half_day' => ['#fdf2f8', '#be185d'],
            'leave'    => ['#eff6ff', '#2563eb'],
            'wfh'      => ['#ecfeff', '#0e7490'],
            'on_duty'  => ['#f5f3ff', '#6d28d9'],
            'holiday'  => ['#fdf2f8', '#be185d'],
            'week_off' => ['#f1f5f9', '#64748b'],
            default    => ['#f1f5f9', '#64748b'],
        };
    }
}
