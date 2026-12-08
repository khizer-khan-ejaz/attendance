<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Attendance, Category, Department, Employee, Leave};
use App\Services\AuditService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AttendanceController extends Controller {

    public function daily(Request $request) {
        [$date, $statusFilter, $deptFilter, $employees, $summary, $empFilter, $catFilter, $split, $workFilter] = $this->dailyData($request);
        $departments  = Department::orderBy('name')->get();
        $categories   = Category::orderBy('name')->get();
        $employeeList = Employee::with('user')->where('status','active')->orderByCode()->get();

        return view('admin.attendance.daily',
            compact('employees','date','summary','statusFilter','deptFilter','departments','empFilter','employeeList','categories','catFilter','split','workFilter'));
    }

    /** CSV of the daily attendance list, honouring the same date/department/status filters. */
    public function dailyExport(Request $request) {
        [$date, $statusFilter, , $employees] = $this->dailyData($request);

        $headers = ['#', 'Employee ID', 'Employee', 'Location', 'Department', 'Check In', 'Check Out', 'Working Hours', 'Status'];

        $callback = function () use ($employees, $headers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($employees as $i => $emp) {
                $att = $emp->attendances->first();
                fputcsv($out, [
                    $i + 1,
                    $emp->employee_id,
                    $emp->user->name ?? '',
                    $emp->geo_radius_check ? 'Office' : 'Client',
                    $emp->department,
                    $att && $att->check_in  ? Carbon::parse($att->check_in)->format('h:i A')  : '',
                    $att && $att->check_out ? Carbon::parse($att->check_out)->format('h:i A') : '',
                    $att ? $att->working_hours : '',
                    ucfirst(str_replace('_', ' ', $emp->day_status)),
                ]);
            }
            fclose($out);
        };

        $file = 'daily_attendance_' . $date->toDateString()
              . ($statusFilter ? '_' . $statusFilter : '') . '.csv';

        return response()->streamDownload($callback, $file, ['Content-Type' => 'text/csv']);
    }

    /**
     * Shared query + status classification for the daily view and its export.
     * Returns [date, statusFilter, deptFilter, employees (each with ->day_status), summary].
     */
    public function dailyData(Request $request): array {
        $date         = $request->date ? Carbon::parse($request->date) : Carbon::today();
        $statusFilter = in_array($request->status, ['present','absent','late','leave']) ? $request->status : null;
        $deptFilter   = $request->department ?: null;
        $empFilter    = $request->employee ?: null;
        $catFilter    = $request->category ?: null;
        $workFilter   = in_array($request->worktype, ['office','client']) ? $request->worktype : null;

        $query = Employee::with(['user', 'attendances' => function($q) use ($date) {
            $q->whereDate('date', $date);
        }])->where('status','active');
        if ($deptFilter) $query->where('department_id', $deptFilter);
        if ($catFilter)  $query->where('category_id', $catFilter);
        if ($workFilter) $query->where('geo_radius_check', $workFilter === 'office' ? 1 : 0);
        $employees = $query->orderByCode()->get();

        // Employees on approved leave covering this date
        $onLeaveIds = Leave::where('status','approved')
            ->whereDate('from_date','<=',$date)
            ->whereDate('to_date','>=',$date)
            ->pluck('employee_id')
            ->all();
        $onLeaveIds = array_flip($onLeaveIds);

        $summary = ['present' => 0, 'absent' => 0, 'late' => 0, 'leave' => 0];
        // Office (geo_radius_check = 1) vs Client split per status.
        $split = [
            'present' => ['office' => 0, 'client' => 0],
            'absent'  => ['office' => 0, 'client' => 0],
            'late'    => ['office' => 0, 'client' => 0],
            'leave'   => ['office' => 0, 'client' => 0],
        ];
        foreach ($employees as $emp) {
            $att = $emp->attendances->first();
            if ($att) {
                $key = $att->status === 'half_day' ? 'present' : $att->status;
                if (!array_key_exists($key, $summary)) $key = 'present';
            } elseif (isset($onLeaveIds[$emp->id])) {
                $key = 'leave';
            } else {
                $key = 'absent';
            }
            $emp->day_status = $key;
            $summary[$key]++;
            $split[$key][$emp->geo_radius_check ? 'office' : 'client']++;
        }
        $summary['total'] = $summary['present'] + $summary['absent'] + $summary['late'] + $summary['leave'];

        if ($statusFilter) {
            $employees = $employees->filter(fn($emp) => $emp->day_status === $statusFilter)->values();
        }
        if ($empFilter) {
            $employees = $employees->filter(fn($emp) => (string) $emp->id === (string) $empFilter)->values();
        }

        return [$date, $statusFilter, $deptFilter, $employees, $summary, $empFilter, $catFilter, $split, $workFilter];
    }

    public function monthly(Request $request) {
        $month = $request->month ?? now()->month;
        $year  = $request->year  ?? now()->year;
        $deptFilter = $request->department;
        $empFilter  = $request->employee;
        $catFilter  = $request->category;
        $workFilter = in_array($request->worktype, ['office','client']) ? $request->worktype : null;

        $query = Employee::with(['user', 'attendances' => function($q) use ($month, $year) {
            $q->whereMonth('date',$month)->whereYear('date',$year);
        }])->where('status','active');
        if ($deptFilter) $query->where('department_id', $deptFilter);
        if ($catFilter)  $query->where('category_id', $catFilter);
        if ($workFilter) $query->where('geo_radius_check', $workFilter === 'office' ? 1 : 0);
        if ($empFilter)  $query->where('id', $empFilter);
        $employees    = $query->orderByCode()->get();
        $departments  = Department::orderBy('name')->get();
        $categories   = Category::orderBy('name')->get();
        $employeeList = Employee::with('user')->where('status','active')->orderByCode()->get();
        $daysInMonth  = Carbon::createFromDate($year,$month,1)->daysInMonth;
        $grid         = $this->monthlyGrid($employees, (int) $month, (int) $year, $daysInMonth);

        return view('admin.attendance.monthly',
            compact('employees','month','year','daysInMonth','departments','deptFilter','grid','employeeList','empFilter','categories','catFilter','workFilter'));
    }

    /** Excel copy of the monthly calendar — same grid, same codes, same totals. */
    public function monthlyExport(Request $request) {
        $month = (int) ($request->month ?? now()->month);
        $year  = (int) ($request->year  ?? now()->year);

        $query = Employee::with(['user', 'departmentRef', 'attendances' => function($q) use ($month, $year) {
            $q->whereMonth('date',$month)->whereYear('date',$year);
        }])->where('status','active');
        if ($request->department) $query->where('department_id', $request->department);
        if ($request->category)   $query->where('category_id', $request->category);
        if (in_array($request->worktype, ['office','client'])) $query->where('geo_radius_check', $request->worktype === 'office' ? 1 : 0);
        if ($request->employee)   $query->where('id', $request->employee);

        $daysInMonth = Carbon::createFromDate($year,$month,1)->daysInMonth;
        $employees   = $query->orderByCode()->get();

        $html = view('admin.attendance.monthly_xls', [
            'grid'        => $this->monthlyGrid($employees, $month, $year, $daysInMonth),
            'daysInMonth' => $daysInMonth,
            'month'       => $month,
            'year'        => $year,
            'monthLabel'  => Carbon::createFromDate($year,$month,1)->format('F Y'),
        ])->render();

        $file = 'monthly_attendance_' . $year . '_' . str_pad((string) $month, 2, '0', STR_PAD_LEFT);

        return response($html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename={$file}.xls",
        ]);
    }

    /**
     * One row per employee with a status code for each day of the month.
     *
     * Built here rather than in the Blade so the screen and its Excel download
     * cannot drift apart: a day with no record counts as absent once it is in
     * the past, stays blank while it is still in the future, and reads as a
     * week off on Saturdays and Sundays.
     */
    protected function monthlyGrid($employees, int $month, int $year, int $daysInMonth) {
        $map = [
            'present'  => ['P',  'att-P'], 'late'     => ['L',  'att-L'],
            'absent'   => ['A',  'att-A'], 'leave'    => ['V',  'att-V'],
            'half_day' => ['H',  'att-H'], 'wfh'      => ['W',  'att-F'],
            'on_duty'  => ['OD', 'att-D'], 'holiday'  => ['HO', 'att-O'],
            'week_off' => ['-',  'att-W'], 'weekend'  => ['-',  'att-W'],
            'future'   => ['',   'att-W'],
        ];

        return $employees->map(function ($employee) use ($map, $month, $year, $daysInMonth) {
            $byDate = $employee->attendances->keyBy(fn($a) => Carbon::parse($a->date)->format('Y-m-d'));
            // Sub-totals. Present excludes Late (Late has its own column); WFH and
            // On Duty are worked days, so they count as Present.
            $t = ['present' => 0, 'late' => 0, 'absent' => 0, 'leave' => 0, 'half_day' => 0];
            $days = [];

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $date      = Carbon::create($year, $month, $d);
                $isWeekend = in_array($date->dayOfWeek, [0, 6], true);
                $record    = $byDate[$date->format('Y-m-d')] ?? null;

                $status = $record?->status ?? ($isWeekend ? 'weekend' : ($date->isFuture() ? 'future' : 'absent'));
                [$label, $class] = $map[$status] ?? ['-', 'att-W'];

                if (in_array($status, ['present', 'wfh', 'on_duty'], true)) $t['present']++;
                elseif (isset($t[$status])) $t[$status]++;

                $days[$d] = [
                    'label'   => $label,
                    'class'   => $class,
                    'status'  => $status,
                    'weekend' => $isWeekend,
                    'in'      => $record?->check_in  ? Carbon::parse($record->check_in)->format('H:i')  : null,
                    'out'     => $record?->check_out ? Carbon::parse($record->check_out)->format('H:i') : null,
                ];
            }

            return (object) ['employee' => $employee, 'days' => $days, 'totals' => $t];
        });
    }

    /** Manual entry: mark selected employees Absent or On Leave across a date range. */
    public function markForm() {
        return view('admin.attendance.mark', [
            'departments'  => Department::orderBy('name')->get(),
            'employeeList' => Employee::with('user')->where('status','active')->orderByCode()->get(),
        ]);
    }

    /** Paginated, filterable history of manual attendance status changes (from the audit log). */
    public function markHistory(Request $request) {
        $empFilter    = $request->employee;
        $statusFilter = $request->status;
        $actionFilter = $request->action;
        $from         = $request->from;
        $to           = $request->to;

        $query = \App\Models\AuditLog::with('user')
            ->whereIn('action', $actionFilter && in_array($actionFilter, ['attendance_marked','attendance_status_changed'])
                ? [$actionFilter]
                : ['attendance_marked', 'attendance_status_changed']);

        // new_values is longtext holding valid JSON, so filter via JSON_EXTRACT.
        if ($empFilter) {
            $query->whereRaw("JSON_EXTRACT(new_values, '$.employee_id') = ?", [(int) $empFilter]);
        }
        if ($statusFilter) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.status')) = ?", [$statusFilter]);
        }
        if ($from) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.date')) >= ?", [$from]);
        }
        if ($to) {
            $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(new_values, '$.date')) <= ?", [$to]);
        }

        $logs = $query->latest('id')->paginate(25)->withQueryString();

        $empMap = Employee::with('user')
            ->whereIn('id', collect($logs->items())->pluck('new_values.employee_id')->filter()->unique())
            ->get()->keyBy('id');

        return view('admin.attendance.mark_history', [
            'logs'         => $logs,
            'empMap'       => $empMap,
            'employeeList' => Employee::with('user')->where('status','active')->orderByCode()->get(),
            'empFilter'    => $empFilter,
            'statusFilter' => $statusFilter,
            'actionFilter' => $actionFilter,
            'from'         => $from,
            'to'           => $to,
        ]);
    }

    public function markStore(Request $request) {
        $data = $request->validate([
            'employee_ids'   => 'required|array|min:1',
            'employee_ids.*' => 'exists:employees,id',
            'from_date'      => 'required|date',
            'to_date'        => 'required|date|after_or_equal:from_date',
            'status'         => 'required|in:present,absent,late,half_day,leave,wfh,on_duty,holiday,week_off',
            'include_weekends' => 'nullable|boolean',
            'overwrite'      => 'nullable|boolean',
        ]);

        $from = Carbon::parse($data['from_date']);
        $to   = Carbon::parse($data['to_date']);
        $includeWeekends = $request->boolean('include_weekends');
        $overwrite       = $request->boolean('overwrite');

        $created = 0; $skipped = 0;
        foreach ($data['employee_ids'] as $empId) {
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                if (!$includeWeekends && $d->isWeekend()) continue;

                $existing = Attendance::where('employee_id', $empId)->whereDate('date', $d)->first();
                if ($existing && !$overwrite) { $skipped++; continue; }
                // Never clobber a day the employee actually punched in.
                if ($existing && $existing->check_in) { $skipped++; continue; }

                $oldStatus = $existing?->status;

                $row = Attendance::updateOrCreate(
                    ['employee_id' => $empId, 'date' => $d->toDateString()],
                    ['status' => $data['status'], 'source' => 'web', 'notes' => 'Marked ' . $data['status'] . ' by admin']
                );

                // History: one audit entry per changed day, capturing old -> new status.
                AuditService::log(
                    $existing ? 'attendance_status_changed' : 'attendance_marked',
                    Attendance::class,
                    $row->id,
                    ['status' => $oldStatus, 'date' => $d->toDateString(), 'employee_id' => $empId],
                    ['status' => $data['status'], 'date' => $d->toDateString(), 'employee_id' => $empId]
                );
                $created++;
            }
        }

        // Summary entry for the whole bulk action.
        AuditService::log('attendance_bulk_mark', Employee::class, null, null, [
            'status'      => $data['status'],
            'from_date'   => $from->toDateString(),
            'to_date'     => $to->toDateString(),
            'employees'   => count($data['employee_ids']),
            'days_marked' => $created,
            'days_skipped'=> $skipped,
        ]);

        return back()->with('success', "Marked {$created} day(s) as {$data['status']}." . ($skipped ? " Skipped {$skipped} existing/punched day(s)." : ''));
    }

    public function employeeWise(Request $request, Employee $employee) {
        $month = $request->month ?? now()->month;
        $year  = $request->year  ?? now()->year;
        $attendances = $employee->attendances()
            ->whereMonth('date',$month)->whereYear('date',$year)
            ->orderBy('date')
            ->get();
        $daysInMonth = Carbon::createFromDate($year,$month,1)->daysInMonth;
        return view('admin.attendance.employee_wise',
            compact('employee','attendances','month','year','daysInMonth'));
    }

    public function report(Request $request) {
        $from   = $request->from   ?? now()->startOfMonth()->toDateString();
        $to     = $request->to     ?? now()->toDateString();
        $dept   = $request->department;
        $empId  = $request->employee_id;

        $query = Attendance::with('employee.user')
            ->whereBetween('date', [$from, $to]);
        if ($dept) $query->whereHas('employee', fn($q)=>$q->where('department_id',$dept));
        if ($empId) $query->where('employee_id', $empId);

        $attendances = (clone $query)->orderByEmployeeCode('date', 'desc')->paginate(50)->withQueryString();
        $employees   = Employee::with('user')->where('status','active')->orderByCode()->get();
        $departments = Department::orderBy('name')->get();

        // Summary stats
        $stats = [
            'total'   => $query->count(),
            'present' => (clone $query)->whereIn('status',['present','late'])->count(),
            'absent'  => (clone $query)->where('status','absent')->count(),
            'late'    => (clone $query)->where('status','late')->count(),
            'leave'   => (clone $query)->where('status','leave')->count(),
        ];

        return view('admin.attendance.report',
            compact('attendances','from','to','departments','employees','stats','dept','empId'));
    }
}
