<?php
namespace App\Console\Commands;

use App\Models\{Employee, Holiday};
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Carbon\Carbon;

/**
 * Module 3/14 - Missed-punch reminder. Runs mid-morning: any active employee who has
 * not checked in yet today (and isn't on leave/WFH/OD, a holiday or a week-off) gets an
 * email nudge to punch in or raise a correction. Scheduled at 10:10 in routes/console.php.
 */
class NotifyMissedPunches extends Command {
    protected $signature = 'attendance:notify-missed-punches';
    protected $description = 'Email active employees who have not punched in yet today';

    /** Statuses that mean the employee is legitimately off / already accounted for. */
    protected const EXCUSED = ['leave', 'wfh', 'od', 'holiday', 'week_off'];

    public function handle(NotificationService $notifications) {
        $today = Carbon::today();

        if (Holiday::whereDate('date', $today)->exists()) {
            $this->info('Today is a holiday - no missed-punch reminders sent.');
            return self::SUCCESS;
        }

        $sent = 0;

        Employee::where('status', 'active')
            ->whereHas('user', fn ($q) => $q->whereNotIn('role', ['admin', 'manager']))
            ->with('user')
            ->chunk(200, function ($employees) use ($today, $notifications, &$sent) {
                foreach ($employees as $employee) {
                    $shift = $employee->shiftForDate($today);
                    if ($shift && $shift->isWeekOff($today)) {
                        continue; // not a working day for this employee
                    }

                    $att = $employee->todayAttendance();

                    // Already punched in, or excused (leave/wfh/od/holiday/week-off) - skip.
                    if ($att && ($att->check_in || in_array($att->status, self::EXCUSED, true))) {
                        continue;
                    }

                    $user = $employee->user;
                    if (!$user || !$user->email) {
                        continue;
                    }

                    $notifications->notify($user, 'missed_punch', [
                        'date' => $today->format('d M Y'),
                        'name' => $user->name,
                    ]);
                    $sent++;
                }
            });

        $this->info("Sent {$sent} missed-punch reminder(s) for {$today->toDateString()}.");
        return self::SUCCESS;
    }
}
