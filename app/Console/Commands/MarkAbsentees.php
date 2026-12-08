<?php
namespace App\Console\Commands;

use App\Models\{Attendance, Employee, Holiday};
use Illuminate\Console\Command;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/** Module 3/10 - End-of-day sweep: any active employee with no attendance record for a day
 *  is marked absent (or holiday / week-off). Only days with no row at all are touched, so it
 *  is safe to re-run; a later punch, leave or correction overwrites the placeholder.
 *
 *  Each nightly run also back-fills the previous --catch-up days, so a missed night (server or
 *  scheduler down) is repaired automatically the next night. */
class MarkAbsentees extends Command {
    protected $signature = 'attendance:mark-absentees
                            {--date= : Mark a single day (Y-m-d)}
                            {--from= : Start of a range (Y-m-d), use with --to}
                            {--to= : End of a range (Y-m-d)}
                            {--catch-up=3 : Also fill this many previous days (nightly run only)}';
    protected $description = 'Mark active employees with no punch as absent (today, a date or a range)';

    public function handle() {
        foreach ($this->days() as $day) {
            $marked = $this->markDay($day);
            $this->info("Marked {$marked} employees absent for {$day->toDateString()}.");
        }
    }

    /** @return Carbon[] the days to process, oldest first, never in the future. */
    protected function days(): array {
        if ($this->option('date')) {
            return [Carbon::parse($this->option('date'))->startOfDay()];
        }
        if ($this->option('from')) {
            $to = Carbon::parse($this->option('to') ?: $this->option('from'))->startOfDay();
            return collect(CarbonPeriod::create(Carbon::parse($this->option('from'))->startOfDay(), min($to, Carbon::today())))
                ->map(fn ($d) => $d->copy())->all();
        }

        // Nightly run: today plus the previous N days.
        $n = max(0, (int) $this->option('catch-up'));
        return collect(range($n, 0))->map(fn ($i) => Carbon::today()->subDays($i))->all();
    }

    protected function markDay(Carbon $day): int {
        // "Present required" holidays are working days — employees without a punch are absent.
        $isHoliday = Holiday::whereDate('date', $day)->where('type', '!=', 'present_required')->exists();
        $marked = 0;

        Employee::where('status', 'active')
            // Never mark a day before the employee joined.
            ->where(fn ($q) => $q->whereNull('joining_date')->orWhereDate('joining_date', '<=', $day))
            ->chunk(200, function ($employees) use ($day, $isHoliday, &$marked) {
                foreach ($employees as $employee) {
                    if (Attendance::where('employee_id', $employee->id)->whereDate('date', $day)->exists()) {
                        continue; // already has a record (present/leave/wfh/etc.)
                    }

                    $shift = $employee->shiftForDate($day);
                    if ($isHoliday || ($shift && $shift->isWeekOff($day))) {
                        Attendance::create(['employee_id' => $employee->id, 'date' => $day->toDateString(), 'status' => $isHoliday ? 'holiday' : 'week_off']);
                        continue;
                    }

                    Attendance::create(['employee_id' => $employee->id, 'date' => $day->toDateString(), 'status' => 'absent', 'source' => 'web']);
                    $marked++;
                }
            });

        return $marked;
    }
}
