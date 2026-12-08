<?php
namespace App\Services;

use App\Models\Employee;
use App\Models\Shift;
use Carbon\Carbon;

/**
 * Module 3: derives late/early/overtime/half-day/absent purely from a shift + punches.
 */
class AttendanceCalculatorService {

    public function evaluateCheckIn(Employee $employee, Carbon $checkInAt): array {
        $shift = $employee->shiftForDate($checkInAt) ?? $this->defaultShift();
        $shiftStart = Carbon::parse($checkInAt->toDateString() . ' ' . $shift->start_time);
        $graceEnd = $shiftStart->copy()->addMinutes($shift->grace_minutes);

        $lateMinutes = $checkInAt->greaterThan($graceEnd) ? (int) $shiftStart->diffInMinutes($checkInAt) : 0;
        $status = $lateMinutes > 0 ? 'late' : 'present';

        return [
            'shift'         => $shift,
            'status'        => $status,
            'late_minutes'  => $lateMinutes,
        ];
    }

    public function evaluateCheckOut(Employee $employee, Carbon $checkInAt, Carbon $checkOutAt): array {
        $shift = $employee->shiftForDate($checkInAt) ?? $this->defaultShift();
        $shiftEnd = Carbon::parse($checkInAt->toDateString() . ' ' . $shift->end_time);
        if ($shift->is_night_shift && $shiftEnd->lessThan($checkInAt)) {
            $shiftEnd->addDay();
        }

        $earlyMinutes = $checkOutAt->lessThan($shiftEnd) ? $checkOutAt->diffInMinutes($shiftEnd) : 0;
        $overtimeMinutes = $checkOutAt->greaterThan($shiftEnd) ? (int) $shiftEnd->diffInMinutes($checkOutAt) : 0;

        $workedMinutes = $checkInAt->diffInMinutes($checkOutAt) - $shift->break_minutes;
        $workedHours = max(0, $workedMinutes) / 60;

        $status = 'present';
        if ($workedHours < $shift->half_day_hours) {
            $status = 'half_day';
        } elseif ($earlyMinutes > 0) {
            $status = 'present'; // still present, but flagged as early leave via minutes
        }

        return [
            'status'               => $status,
            'early_leave_minutes'  => $earlyMinutes,
            'overtime_minutes'     => $overtimeMinutes,
            'worked_hours'         => round($workedHours, 2),
        ];
    }

    protected function defaultShift(): Shift {
        return new Shift([
            'start_time' => '09:00:00', 'end_time' => '18:00:00',
            'break_minutes' => 60, 'grace_minutes' => 15,
            'half_day_hours' => 4, 'full_day_hours' => 8,
        ]);
    }
}
