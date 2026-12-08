<?php
namespace App\Services;

use App\Models\{Attendance, AttendanceCorrection};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One-off repair for AM/PM slips entered through attendance corrections
 * (e.g. out 06:50 meant 18:50, or in 21:00 meant 09:00). run(false) only
 * reports; run(true) saves inside a single transaction.
 */
class AmPmFixService {

    /** @return array{attendance: array, corrections: array, skipped: array} */
    public function run(bool $apply): array {
        $out = ['attendance' => [], 'corrections' => [], 'skipped' => []];

        DB::transaction(function () use ($apply, &$out) {
            // 1) Attendance rows (out before in) that came from an approved correction.
            $rows = Attendance::with('employee')->whereNotNull('check_in')->whereNotNull('check_out')
                ->whereColumn('check_out', '<', 'check_in')->orderBy('date')->get();

            foreach ($rows as $a) {
                $code = $a->employee->employee_id ?? $a->employee_id;
                $hasCorrection = AttendanceCorrection::where('employee_id', $a->employee_id)
                    ->whereDate('attendance_date', $a->date)->where('status', 'approved')->exists();
                $fix = $hasCorrection ? $this->fixPair($a->check_in, $a->check_out) : null;

                if (!$fix) {
                    $out['skipped'][] = [$a->date->toDateString(), $code, $a->check_in, $a->check_out,
                        $hasCorrection ? 'Unclear — fix manually' : 'No approved correction'];
                    continue;
                }

                [$in, $o, $rule] = $fix;
                $out['attendance'][] = [$a->date->toDateString(), $code, "{$a->check_in} – {$a->check_out}", "$in – $o", $rule, $this->hm($in, $o)];
                if ($apply) {
                    $a->update(['check_in' => $in, 'check_out' => $o, 'working_hours' => $this->hm($in, $o)]);
                }
            }

            // 2) The correction requests themselves (any status).
            foreach (AttendanceCorrection::with('employee')->whereNotNull('requested_check_out')->orderBy('attendance_date')->get() as $c) {
                $in = $c->requested_check_in
                    ?: optional(Attendance::where('employee_id', $c->employee_id)->whereDate('date', $c->attendance_date)->first())->check_in;
                $fix = $this->fixPair($in, $c->requested_check_out);
                if (!$fix) continue;

                [$newIn, $newOut, $rule] = $fix;
                $vals = ['requested_check_out' => $newOut];
                if ($c->requested_check_in) {
                    $vals['requested_check_in'] = $newIn;
                } elseif ($newIn !== $in) {
                    continue;   // the in-time slip lives on the attendance row, not the request
                }

                $out['corrections'][] = ['#' . $c->id, $c->attendance_date->toDateString(), $c->employee->employee_id ?? $c->employee_id, $c->status,
                    ($c->requested_check_in ?: '(' . $in . ')') . ' – ' . $c->requested_check_out,
                    ($vals['requested_check_in'] ?? '') . ' – ' . $newOut, $rule];
                if ($apply) $c->update($vals);
            }
        });

        return $out;
    }

    /** [newIn, newOut, rule] for a clear 12-hour slip, else null. */
    protected function fixPair(?string $in, ?string $out): ?array {
        if (!$in || !$out) return null;
        $i = Carbon::parse("2000-01-01 $in");
        $o = Carbon::parse("2000-01-01 $out");
        if ($o->gte($i)) return null;   // fine already, or in == out (not a clean slip)

        $o12 = $o->copy()->addHours(12);
        if ($o->hour < 12 && $o12->gt($i) && $o12->isSameDay($i) && $i->diffInMinutes($o12) >= 60) {
            return [$in, $o12->format('H:i:s'), 'Out +12h (AM→PM)'];
        }
        $i12 = $i->copy()->subHours(12);
        if ($i->hour >= 12 && $i12->lt($o) && $i12->diffInMinutes($o) >= 60) {
            return [$i12->format('H:i:s'), $out, 'In −12h (PM→AM)'];
        }
        return null;
    }

    protected function hm(string $in, string $out): string {
        $d = Carbon::parse("2000-01-01 $in")->diff(Carbon::parse("2000-01-01 $out"));
        return $d->h . 'h ' . $d->i . 'm';
    }
}
