<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\{Attendance, BiometricPunch, Employee};
use App\Services\AttendanceCalculatorService;
use App\Services\AuditService;
use App\Services\GeoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

/** Module 3 - Attendance Management (check-in / check-out) */
class AttendanceController extends Controller {

    public function __construct(protected AttendanceCalculatorService $calculator) {}

    public function checkIn(Request $request) {
        $request->validate([
            'latitude'      => 'required|numeric',
            'longitude'     => 'required|numeric',
            'photo'         => 'nullable|string',   // base64 selfie (face capture)
            'check_in_type' => 'nullable|in:office,wfh,client',
            'source'        => 'nullable|in:mobile,web,gps,face,qrcode',
            'punched_at'    => 'nullable|date',   // set only by offline-queued punches; carries the real punch time
        ]);

        $employee = auth()->user()->employee;

        // Offline punches replay their original moment; live punches use server time.
        $checkInTime = $this->punchMoment($request);
        $today       = $checkInTime->copy()->startOfDay();

        $existing = $employee->attendances()->whereDate('date', $today)->first();
        if ($existing && $existing->check_in) {
            return response()->json(['success' => false, 'message' => 'Already checked in today.']);
        }

        $checkInType = $request->input('check_in_type', 'office');
        $distance = null;
        $allowedRadius = $employee->geo_radius ?? 200;

        // Geofencing only enforced for office check-ins
        if ($checkInType === 'office' && $employee->office_lat && $employee->office_lng) {
            $distance = GeoService::distanceMeters(
                $request->latitude, $request->longitude,
                $employee->office_lat, $employee->office_lng
            );

            if ($employee->geo_radius_check && $distance > $allowedRadius) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are outside the permitted office radius. Move within ' . $allowedRadius . ' meters to check in, or select WFH / Client Location.',
                    'distance' => round($distance) . 'm',
                    'allowed_radius' => $allowedRadius,
                ]);
            }
        }

        $photoPath = $request->filled('photo') ? $this->saveBase64Photo($request->photo, 'attendance/checkin') : null;

        $eval = $this->calculator->evaluateCheckIn($employee, $checkInTime);

        Attendance::updateOrCreate(
            ['employee_id' => $employee->id, 'date' => $today],
            [
                'check_in'          => $checkInTime->format('H:i:s'),
                'check_in_lat'      => $request->latitude,
                'check_in_lng'      => $request->longitude,
                'check_in_photo'    => $photoPath,
                'check_in_distance' => $distance,
                'check_in_type'     => $checkInType,
                'source'            => $request->input('source', 'web'),
                'status'            => $eval['status'],
                'late_minutes'      => $eval['late_minutes'],
            ]
        );

        AuditService::log('attendance_check_in', Attendance::class, $employee->id);

        return response()->json([
            'success'  => true,
            'message'  => 'Check-in successful! Time: ' . $checkInTime->format('h:i A'),
            'time'     => $checkInTime->format('h:i A'),
            'status'   => $eval['status'],
            'distance' => $distance ? round($distance) . 'm from office' : 'N/A',
        ]);
    }

    /**
     * Module 3 - Mark the whole of today as Work From Home.
     * Unlike a check-in this closes the day outright: there is no check-out to follow,
     * and the employee is credited the shift's full-day hours.
     */
    public function markWfh(Request $request) {
        $request->validate([
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
            'photo'     => 'nullable|string',
            'punched_at'=> 'nullable|date',   // offline-queued WFH carries its real time
        ]);

        $employee = auth()->user()->employee;
        $now      = $this->punchMoment($request);
        $today    = $now->copy()->startOfDay();
        $existing = $employee->attendances()->whereDate('date', $today)->first();

        if ($existing && ($existing->check_in || $existing->status === 'wfh')) {
            return response()->json(['success' => false, 'message' => 'Attendance is already marked for today.']);
        }

        $photoPath = $request->filled('photo') ? $this->saveBase64Photo($request->photo, 'attendance/wfh') : null;

        $shift    = $employee->shiftForDate($today);
        $fullDay  = (float) ($shift->full_day_hours ?? 8);

        Attendance::updateOrCreate(
            ['employee_id' => $employee->id, 'date' => $today],
            [
                'check_in'       => $now->format('H:i:s'),
                'check_in_lat'   => $request->latitude,
                'check_in_lng'   => $request->longitude,
                'check_in_photo' => $photoPath,
                'check_in_type'  => 'wfh',
                'source'         => $request->input('source', 'web'),
                'status'         => 'wfh',
                'working_hours'  => (int) $fullDay . 'h ' . (int) round(fmod($fullDay, 1) * 60) . 'm',
                'late_minutes'   => 0,
            ]
        );

        AuditService::log('attendance_wfh_marked', Attendance::class, $employee->id);

        return response()->json([
            'success' => true,
            'message' => 'Work from home marked for today. Enjoy your day!',
        ]);
    }

    public function checkOut(Request $request) {
        $request->validate([
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
            'photo'     => 'nullable|string',
            'punched_at'=> 'nullable|date',   // offline-queued check-out carries its real time
        ]);

        $employee     = auth()->user()->employee;
        $checkOutTime = $this->punchMoment($request);
        // Close out the day the punch belongs to (an offline punch may sync on a later day).
        $attendance   = $employee->attendances()->whereDate('date', $checkOutTime->copy()->startOfDay())->first();

        if (!$attendance || !$attendance->check_in) {
            return response()->json(['success' => false, 'message' => 'Please check in first.']);
        }
        if ($attendance->check_out) {
            return response()->json(['success' => false, 'message' => 'Already checked out today.']);
        }
        // A WFH day is closed when it is marked, so there is nothing to check out of.
        if ($attendance->status === 'wfh') {
            return response()->json(['success' => false, 'message' => 'Today is marked as work from home — no check-out needed.']);
        }

        $photoPath = $request->filled('photo') ? $this->saveBase64Photo($request->photo, 'attendance/checkout') : null;

        $distance = null;
        $allowedRadius = $employee->geo_radius ?? 200;
        if ($attendance->check_in_type === 'office' && $employee->office_lat && $employee->office_lng) {
            $distance = GeoService::distanceMeters(
                $request->latitude, $request->longitude,
                $employee->office_lat, $employee->office_lng
            );

            if ($employee->geo_radius_check && $distance > $allowedRadius) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are outside the permitted office radius. Move within ' . $allowedRadius . ' meters to check out.',
                    'distance' => round($distance) . 'm',
                    'allowed_radius' => $allowedRadius,
                ]);
            }
        }

        $checkInTime  = Carbon::parse($attendance->date->format('Y-m-d') . ' ' . $attendance->check_in);
        $eval = $this->calculator->evaluateCheckOut($employee, $checkInTime, $checkOutTime);

        $diff = $checkInTime->diff($checkOutTime);
        $workingHours = $diff->h . 'h ' . $diff->i . 'm';

        $attendance->update([
            'check_out'           => $checkOutTime->format('H:i:s'),
            'check_out_lat'       => $request->latitude,
            'check_out_lng'       => $request->longitude,
            'check_out_photo'     => $photoPath,
            'check_out_distance'  => $distance,
            'working_hours'       => $workingHours,
            'status'              => $attendance->status === 'late' ? 'late' : $eval['status'],
            'early_leave_minutes' => $eval['early_leave_minutes'],
            'overtime_minutes'    => $eval['overtime_minutes'],
        ]);

        AuditService::log('attendance_check_out', Attendance::class, $employee->id);

        return response()->json([
            'success'       => true,
            'message'       => 'Check-out successful!',
            'time'          => $checkOutTime->format('h:i A'),
            'working_hours' => $workingHours,
        ]);
    }

    /** Module 3 - QR Code check-in: a QR posted at the office resolves to a short-lived token verified here. */
    public function qrCheckIn(Request $request) {
        $request->validate(['token' => 'required|string']);
        // Token format: base64(location_id|expiry) generated by Admin > Locations > "Generate QR"
        $decoded = base64_decode($request->token);
        [$locationId, $expiry] = array_pad(explode('|', $decoded), 2, null);

        if (!$locationId || !$expiry || now()->timestamp > (int) $expiry) {
            return response()->json(['success' => false, 'message' => 'QR code expired or invalid. Ask Admin to regenerate it.']);
        }

        // Delegate to normal check-in/out flow using the location's coordinates as the GPS point.
        $location = \App\Models\Location::find($locationId);
        if (!$location) {
            return response()->json(['success' => false, 'message' => 'Location not found.']);
        }

        $merged = $request->merge([
            'latitude'  => $location->lat,
            'longitude' => $location->lng,
            'source'    => 'qrcode',
        ]);

        $employee = auth()->user()->employee;
        return $employee->todayAttendance()?->check_in ? $this->checkOut($merged) : $this->checkIn($merged);
    }

    public function history(Request $request) {
        $employee = auth()->user()->employee;
        $month    = $request->month ?? now()->month;
        $year     = $request->year  ?? now()->year;

        $attendances = $employee->attendances()
            ->whereMonth('date', $month)->whereYear('date', $year)
            ->orderBy('date', 'desc')->get();

        // WFH is a worked day, so it counts towards Present.
        $present = $attendances->whereIn('status', ['present', 'late', 'wfh'])->count();
        $absent  = $attendances->where('status', 'absent')->count();
        $late    = $attendances->where('status', 'late')->count();
        $leave   = $attendances->where('status', 'leave')->count();
        $wfh     = $attendances->where('status', 'wfh')->count();

        return view('employee.attendance_history', compact('attendances', 'month', 'year', 'present', 'absent', 'late', 'leave', 'wfh'));
    }

    /** Module 3 - Biometric/RFID device webhook. Devices POST raw punches here; a scheduled job (see Console\Commands) reconciles them into attendances. */
    public function biometricWebhook(Request $request) {
        $request->validate([
            'device_id'     => 'nullable|string',
            'employee_code' => 'required|string',
            'punch_time'    => 'required|date',
            'punch_type'    => 'nullable|in:in,out,unknown',
        ]);

        BiometricPunch::create([
            'device_id'     => $request->device_id,
            'employee_code' => $request->employee_code,
            'punch_time'    => $request->punch_time,
            'punch_type'    => $request->input('punch_type', 'unknown'),
            'raw_payload'   => $request->all(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * The moment a punch happened. Offline-queued punches send `punched_at` (the
     * time they were taken, before the network returned); live punches send nothing
     * and get server time. A client clock running fast can't push attendance into
     * the future, so anything ahead of now falls back to now.
     */
    private function punchMoment(Request $request): Carbon {
        if ($request->filled('punched_at')) {
            // The client sends a UTC ISO string; convert to app time so the stored
            // wall-clock (H:i:s and date) matches how live punches are recorded.
            $t = Carbon::parse($request->input('punched_at'))->setTimezone(config('app.timezone'));
            if ($t->lessThanOrEqualTo(Carbon::now())) {
                return $t;
            }
        }
        return Carbon::now();
    }

    private function saveBase64Photo(string $base64, string $folder): string {
        $data     = preg_replace('/^data:image\/\w+;base64,/', '', $base64);
        $image    = base64_decode($data);
        $filename = $folder . '/' . uniqid() . '.jpg';
        Storage::disk('public')->put($filename, $image);
        return $filename;
    }
}
