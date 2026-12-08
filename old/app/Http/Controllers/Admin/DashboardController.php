<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Employee, Attendance, Leave, WfhRequest, OdRequest, AttendanceCorrection, AuditLog};
use Carbon\Carbon;

class DashboardController extends Controller {
    public function index() {
        $today         = Carbon::today();
        $totalEmp      = Employee::where('status','active')->count();
        // Same classification as Attendance → Daily, so both pages always show the
        // same numbers (active employees only; one status per employee; an
        // attendance row wins over a leave). Present here includes late arrivals.
        [, , , , $summary, , , $split] = app(AttendanceController::class)->dailyData(new \Illuminate\Http\Request());
        $presentToday  = $summary['present'] + $summary['late'];
        $lateToday     = $summary['late'];
        $absentToday   = $summary['absent'];
        $onLeaveToday  = $summary['leave'];
        $totalToday    = $summary['total'];

        // Office (geo_radius_check = 1) vs Client split of present / absent today.
        $officePresent = $split['present']['office'] + $split['late']['office'];
        $clientPresent = $split['present']['client'] + $split['late']['client'];
        $officeAbsent  = $split['absent']['office'];
        $clientAbsent  = $split['absent']['client'];
        $pendingLeaves = Leave::where('status','pending')->count();
        $pendingWfh    = WfhRequest::whereNotIn('status', ['approved', 'rejected'])->count();
        $pendingOd     = OdRequest::whereNotIn('status', ['approved', 'rejected'])->count();
        $pendingCorrections = AttendanceCorrection::whereNotIn('status', ['approved', 'rejected'])->count();
        $recentAuditLogs = AuditLog::with('user')->latest()->take(8)->get();

        // Last 7 days attendance chart data
        $chartLabels = [];
        $chartPresent = [];
        $chartAbsent  = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $chartLabels[]  = $day->format('D d');
            $present = Attendance::whereDate('date', $day)->whereIn('status',['present','late'])->count();
            $chartPresent[] = $present;
            $chartAbsent[]  = $totalEmp - $present;
        }

        $recentAttendances = Attendance::with('employee.user')
            ->whereDate('date', $today)
            ->latest()
            ->take(10)
            ->get();

        $pendingLeaveList = Leave::with('employee.user')
            ->where('status','pending')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalEmp','presentToday','absentToday','onLeaveToday','totalToday','lateToday',
            'officePresent','clientPresent','officeAbsent','clientAbsent',
            'pendingLeaves','chartLabels','chartPresent','chartAbsent',
            'recentAttendances','pendingLeaveList',
            'pendingWfh','pendingOd','pendingCorrections','recentAuditLogs'
        ));
    }
}
