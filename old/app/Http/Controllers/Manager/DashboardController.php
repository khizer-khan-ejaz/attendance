<?php
namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\{Attendance, Employee, Leave, OdRequest, WfhRequest, AttendanceCorrection};
use Carbon\Carbon;

/** Module 11 - Manager Dashboard */
class DashboardController extends Controller {

    public function index() {
        $manager = auth()->user()->employee;
        $team = Employee::where('manager_id', $manager?->id)->with('user', 'category')->get()
            ->sortBy([
                fn($a, $b) => strcasecmp($a->category->name ?? '', $b->category->name ?? '')
                    ?: strcasecmp($a->user->name ?? '', $b->user->name ?? ''),
            ])->values();
        $teamIds = $team->pluck('id');

        $today = Carbon::today();
        $todayAttendance = Attendance::whereIn('employee_id', $teamIds)->whereDate('date', $today)->get()->keyBy('employee_id');

        $present = $todayAttendance->whereIn('status', ['present', 'late'])->count();
        $absent  = $team->count() - $todayAttendance->count();
        $late    = $todayAttendance->where('status', 'late')->count();
        $wfh     = $todayAttendance->where('status', 'wfh')->count();

        // Office (geo_radius_check = 1) vs Client (0) split of present / absent today.
        $officePresent = $officeAbsent = $clientPresent = $clientAbsent = 0;
        foreach ($team as $emp) {
            $att       = $todayAttendance->get($emp->id);
            $isPresent = $att && in_array($att->status, ['present', 'late'], true);
            $noRecord  = !$att;
            if ($emp->geo_radius_check) {
                $isPresent ? $officePresent++ : ($noRecord ? $officeAbsent++ : null);
            } else {
                $isPresent ? $clientPresent++ : ($noRecord ? $clientAbsent++ : null);
            }
        }

        $pendingLeaves      = Leave::whereIn('employee_id', $teamIds)->whereNotIn('status', ['approved', 'rejected', 'cancelled'])->count();
        $pendingWfh         = WfhRequest::whereIn('employee_id', $teamIds)->whereNotIn('status', ['approved', 'rejected'])->count();
        $pendingOd          = OdRequest::whereIn('employee_id', $teamIds)->whereNotIn('status', ['approved', 'rejected'])->count();
        $pendingCorrections = AttendanceCorrection::whereIn('employee_id', $teamIds)->whereNotIn('status', ['approved', 'rejected'])->count();

        // Monthly working-hours summary per team member
        $monthlySummary = $team->map(function ($emp) {
            $records = $emp->attendances()->whereMonth('date', now()->month)->whereYear('date', now()->year)->get();
            return [
                'employee' => $emp,
                'category' => $emp->category->name ?? '—',
                'present'  => $records->whereIn('status', ['present', 'late'])->count(),
                'absent'   => $records->where('status', 'absent')->count(),
                'late'     => $records->where('status', 'late')->count(),
            ];
        });

        return view('manager.dashboard', compact(
            'team', 'todayAttendance', 'present', 'absent', 'late', 'wfh',
            'officePresent', 'officeAbsent', 'clientPresent', 'clientAbsent',
            'pendingLeaves', 'pendingWfh', 'pendingOd', 'pendingCorrections', 'monthlySummary'
        ));
    }
}
