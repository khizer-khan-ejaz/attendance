<?php
namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\{Attendance, Employee, Leave, WfhRequest, AttendanceCorrection, Department};
use Carbon\Carbon;

/** Module 12 - HR Dashboard */
class DashboardController extends Controller {

    public function index() {
        $companyId = auth()->user()->employee?->company_id;
        $today = Carbon::today();

        $employees = Employee::where('status', 'active')->when($companyId, fn($q) => $q->where('company_id', $companyId))->with('user')->orderByCode()->get();
        $todayAttendance = Attendance::whereIn('employee_id', $employees->pluck('id'))->whereDate('date', $today)->get()->keyBy('employee_id');

        $present = $todayAttendance->whereIn('status', ['present', 'late'])->count();
        $absent  = $employees->count() - $todayAttendance->count();
        $late    = $todayAttendance->where('status', 'late')->count();
        $wfh     = $todayAttendance->where('status', 'wfh')->count();

        // Office (geo_radius_check = 1) vs Client split of present / absent today.
        $officePresent = $officeAbsent = $clientPresent = $clientAbsent = 0;
        foreach ($employees as $emp) {
            $att       = $todayAttendance->get($emp->id);
            $isPresent = $att && in_array($att->status, ['present', 'late'], true);
            $noRecord  = !$att;
            if ($emp->geo_radius_check) {
                $isPresent ? $officePresent++ : ($noRecord ? $officeAbsent++ : null);
            } else {
                $isPresent ? $clientPresent++ : ($noRecord ? $clientAbsent++ : null);
            }
        }

        $departmentAttendance = Department::get()->map(function ($dept) use ($today) {
            $ids = Employee::where('department_id', $dept->id)->pluck('id');
            $records = Attendance::whereIn('employee_id', $ids)->whereDate('date', $today)->get();
            return [
                'department' => $dept,
                'total'      => $ids->count(),
                'present'    => $records->whereIn('status', ['present', 'late'])->count(),
                'absent'     => $ids->count() - $records->count(),
            ];
        });

        $leaveTrend = Leave::whereIn('employee_id', $employees->pluck('id'))
            ->where('status', 'approved')
            ->whereBetween('from_date', [now()->subMonths(5)->startOfMonth(), now()->endOfMonth()])
            ->get()
            ->groupBy(fn($l) => $l->from_date->format('M Y'))
            ->map->count();

        $wfhTrend = WfhRequest::whereIn('employee_id', $employees->pluck('id'))
            ->where('status', 'approved')
            ->whereBetween('from_date', [now()->subMonths(5)->startOfMonth(), now()->endOfMonth()])
            ->get()
            ->groupBy(fn($w) => $w->from_date->format('M Y'))
            ->map->count();

        $pendingCorrections = AttendanceCorrection::whereIn('employee_id', $employees->pluck('id'))->whereNotIn('status', ['approved', 'rejected'])->count();

        $lockedDays = Attendance::whereIn('employee_id', $employees->pluck('id'))->where('is_locked', true)->whereMonth('date', now()->month)->count();

        return view('hr.dashboard', compact(
            'present', 'absent', 'late', 'wfh', 'departmentAttendance',
            'officePresent', 'officeAbsent', 'clientPresent', 'clientAbsent',
            'leaveTrend', 'wfhTrend', 'pendingCorrections', 'lockedDays', 'employees', 'todayAttendance'
        ));
    }

    /** Module 12 - Payroll lock: freeze attendance for a month so it can be exported to payroll. */
    public function lockMonth(\Illuminate\Http\Request $request) {
        $request->validate(['month' => 'required|integer|min:1|max:12', 'year' => 'required|integer']);
        Attendance::whereMonth('date', $request->month)->whereYear('date', $request->year)->update(['is_locked' => true]);
        return back()->with('success', 'Attendance for ' . $request->month . '/' . $request->year . ' locked for payroll.');
    }

    public function unlockMonth(\Illuminate\Http\Request $request) {
        $request->validate(['month' => 'required|integer|min:1|max:12', 'year' => 'required|integer']);
        Attendance::whereMonth('date', $request->month)->whereYear('date', $request->year)->update(['is_locked' => false]);
        return back()->with('success', 'Attendance for ' . $request->month . '/' . $request->year . ' unlocked.');
    }
}
