<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model {
    protected $fillable = [
        'company_id', 'name', 'type', 'start_time', 'end_time',
        'break_minutes', 'grace_minutes', 'half_day_hours', 'full_day_hours',
        'is_night_shift', 'week_off_days',
    ];
    protected $casts = ['week_off_days' => 'array', 'is_night_shift' => 'boolean'];

    public function company()   { return $this->belongsTo(Company::class); }
    public function employees() { return $this->hasMany(Employee::class); }

    public function isWeekOff(\DateTimeInterface $date): bool {
        $offs = $this->week_off_days ?? [0, 6];
        return in_array((int) $date->format('w'), $offs, true);
    }
}
