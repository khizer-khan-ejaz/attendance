<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\IntegrationSetting;

/** Module 2 - Employee Dashboard */
class DashboardController extends Controller {

    public function home() {
        $employee   = auth()->user()->employee;
        $attendance = $employee->todayAttendance();

        $history = $employee->attendances()->orderByDesc('date')->take(7)->get();

        $month   = now()->month;
        $year    = now()->year;
        $monthly = $employee->monthAttendance($month, $year);
        // WFH is a worked day, so it counts towards Present.
        $present = $monthly->whereIn('status', ['present', 'late', 'wfh'])->count();
        $absent  = $monthly->where('status', 'absent')->count();
        $leave   = $monthly->where('status', 'leave')->count();
        $late    = $monthly->where('status', 'late')->count();
        $wfh     = $monthly->where('status', 'wfh')->count();

        $faceCapture = IntegrationSetting::faceCaptureEnabled();

        return view('employee.home', compact(
            'employee', 'attendance', 'history',
            'present', 'absent', 'leave', 'late', 'wfh', 'month', 'year', 'faceCapture'
        ));
    }
}
