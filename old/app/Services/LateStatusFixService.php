<?php
namespace App\Services;

use App\Models\{Attendance, AttendanceCorrection};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One-off repair for the Carbon 3 signed-diff bug: late_minutes were stored negative,
 * so check-ins after the grace period were saved as "present" instead of "late", and
 * overtime_minutes came out negative.
 *
 * Re-evaluates every present/late day with a check-in against the employee's shift:
 *  - present → late when the check-in is after shift start + grace
 *  - late_minutes recomputed, negative overtime_minutes made positive
 * Never turns late into present, and leaves locked days and days settled by an
 * approved attendance correction untouched.
 */
class LateStatusFixService {
    public function __construct(protected AttendanceCalculatorService $calc) {}

    /** @return array{changes: array<int, array>, counts: array<string, int>} */
    public function run(bool $apply): array {
        $corrected = AttendanceCorrection::where('status', 'approved')->get()
            ->map(fn ($c) => $c->employee_id . '|' . Carbon::parse($c->attendance_date)->toDateString())->flip();

        $counts = ['to_late' => 0, 'late_minutes' => 0, 'overtime' => 0, 'skip_corrected' => 0, 'skip_locked' => 0];
        $changes = [];

        Attendance::with('employee.user')->whereNotNull('check_in')->whereIn('status', ['present', 'late'])
            ->orderBy('date')->chunkById(500, function ($rows) use (&$counts, &$changes, $corrected, $apply) {
                foreach ($rows as $a) {
                    if (!$a->employee) continue;
                    $day  = $a->date->toDateString();
                    $eval = $this->calc->evaluateCheckIn($a->employee, Carbon::parse($day . ' ' . $a->check_in));
                    $upd  = [];

                    if ($a->status === 'present' && $eval['status'] === 'late') {
                        if ($a->is_locked) { $counts['skip_locked']++; continue; }
                        if (isset($corrected[$a->employee_id . '|' . $day])) { $counts['skip_corrected']++; continue; }
                        $upd['status'] = 'late';
                        $counts['to_late']++;
                    }
                    if ($a->is_locked) continue;
                    if ((int) $a->late_minutes !== $eval['late_minutes']) { $upd['late_minutes'] = $eval['late_minutes']; $counts['late_minutes']++; }
                    if ($a->overtime_minutes < 0) { $upd['overtime_minutes'] = abs($a->overtime_minutes); $counts['overtime']++; }

                    if (!$upd) continue;
                    if (isset($upd['status'])) {
                        $changes[] = [
                            $a->date->format('d M Y'),
                            ($a->employee->user->name ?? '') . ' (' . $a->employee->employee_id . ')',
                            Carbon::parse($a->check_in)->format('h:i A'),
                            $eval['late_minutes'] . ' min',
                            ucfirst($a->source ?? '—'),
                        ];
                    }
                    if ($apply) DB::table('attendances')->where('id', $a->id)->update($upd);
                }
            });

        return ['changes' => $changes, 'counts' => $counts];
    }
}
