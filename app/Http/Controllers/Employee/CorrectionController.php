<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Services\NotificationService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Module 4 - Attendance Correction Request */
class CorrectionController extends Controller {

    public function __construct(protected WorkflowService $workflow, protected NotificationService $notifications) {}

    public function index() {
        $employee = auth()->user()->employee;
        $corrections = $employee->corrections()->latest()->paginate(10);
        return view('employee.corrections', compact('corrections'));
    }

    public function store(Request $request) {
        $request->validate([
            'attendance_date'      => 'required|date|before_or_equal:today',
            'correction_type'      => 'required|in:missed_punch,wrong_check_in,wrong_check_out,forgot_attendance',
            // Wrong Check-In needs only the in-time, Wrong Check-Out only the out-time;
            // every other reason needs both.
            'requested_check_in'   => 'required_unless:correction_type,wrong_check_out|nullable|date_format:H:i',
            'requested_check_out'  => 'required_unless:correction_type,wrong_check_in|nullable|date_format:H:i',
            'reason'               => 'required|string|max:1000',
            'remarks'              => 'nullable|string|max:1000',
            'attachment'           => 'nullable|file|max:5120|mimes:jpg,jpeg,png,pdf',
        ]);

        // No correction for a "Present required" date — scoped to this employee's
        // work location (geo_radius_check: 1 = Office, 0 = Client; null/blank = All).
        $workType = (auth()->user()->employee?->geo_radius_check) ? 'office' : 'client';
        $holiday = \App\Models\Holiday::where('type', 'present_required')
            ->where(fn($q) => $q->whereNull('location')->orWhere('location', '')->orWhere('location', 'both')->orWhere('location', $workType))
            ->whereDate('date', $request->attendance_date)->first();
        if ($holiday) {
            return back()->withInput()->withErrors([
                'attendance_date' => 'Correction not allowed for ' . \Carbon\Carbon::parse($holiday->date)->format('d M Y') . ' — this day is marked Present Required (attendance mandatory). Contact HR.',
            ]);
        }

        $employee = auth()->user()->employee;

        // One correction per date: block a new one while an earlier request for that
        // date is pending or approved. A rejected/cancelled one may be raised again.
        $existing = $employee->corrections()->whereDate('attendance_date', $request->attendance_date)
            ->whereNotIn('status', ['rejected', 'cancelled'])->latest()->first();
        if ($existing) {
            return back()->withInput()->withErrors([
                'attendance_date' => 'You already have a correction for ' . \Carbon\Carbon::parse($request->attendance_date)->format('d M Y')
                    . ' (' . str_replace('_', ' ', $existing->status) . '). Only one correction is allowed per date.',
            ]);
        }

        // Keep only the time(s) this reason corrects.
        if ($request->correction_type === 'wrong_check_in')  $request->merge(['requested_check_out' => null]);
        if ($request->correction_type === 'wrong_check_out') $request->merge(['requested_check_in' => null]);

        // Out must come after in — against the requested in-time, or the day's recorded
        // one when only one end is corrected. Catches the AM/PM slip (06:50 for 6:50 PM).
        $recorded = $employee->attendances()->whereDate('date', $request->attendance_date)->first();
        $inTime  = $request->requested_check_in  ?: ($recorded?->check_in  ? substr($recorded->check_in, 0, 5)  : null);
        $outTime = $request->requested_check_out ?: ($recorded?->check_out ? substr($recorded->check_out, 0, 5) : null);
        if ($inTime && $outTime && $outTime <= $inTime) {
            return back()->withInput()->withErrors([
                $request->requested_check_out ? 'requested_check_out' : 'requested_check_in' =>
                    'Check-out (' . $outTime . ') must be after check-in (' . $inTime . '). For evening times choose PM — e.g. 6:50 PM, not 6:50 AM.',
            ]);
        }

        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('corrections', 'public')
            : null;

        $correction = AttendanceCorrection::create([
            'employee_id'          => $employee->id,
            'attendance_date'      => $request->attendance_date,
            'correction_type'      => $request->correction_type,
            'requested_check_in'   => $request->requested_check_in,
            'requested_check_out'  => $request->requested_check_out,
            'reason'               => $request->reason,
            'remarks'              => $request->remarks,
            'attachment_path'      => $attachmentPath,
            'status'               => 'pending',
            'current_step'         => 1,
        ]);

        $this->workflow->startWorkflow($correction, AttendanceCorrection::WORKFLOW_TYPE, $employee);

        if ($employee->manager?->user) {
            $this->notifications->notify($employee->manager->user, 'approval_pending', ['type' => 'attendance correction', 'employee' => $employee->user->name] + \App\Support\RequestDetails::mailData('correction', $correction));
        }

        return back()->with('success', 'Correction request submitted for approval.');
    }
}
