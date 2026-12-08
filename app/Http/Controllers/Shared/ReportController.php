<?php
namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use App\Models\{Attendance, AttendanceCorrection, AuditLog, BiometricPunch, Department, Employee, Leave, LeaveBalance, OdRequest, WfhRequest};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

/**
 * Module 15 - Reports. Each report method builds a generic [columns, rows] payload rendered
 * by the single shared/reports/table.blade.php view, scoped to whatever employees the
 * current role (manager/hr/admin) is allowed to see.
 */
class ReportController extends Controller {

    protected function scopedEmployeeIds() {
        $user = auth()->user();
        // Reports only ever cover active employees; inactive/resigned staff are excluded.
        if (in_array($user->role, ['admin', 'hr'], true)) {
            return Employee::where('status', 'active')->pluck('id');
        }
        if ($user->role === 'manager' && $user->employee) {
            return Employee::where('manager_id', $user->employee->id)->where('status', 'active')->pluck('id');
        }
        return collect([$user->employee->id ?? 0]);
    }

    public function index() {
        return view('shared.reports.index');
    }

    /** Scoped ids, optionally narrowed by the employee / category / location filters. */
    protected function filterIds(Request $request) {
        $q = Employee::whereIn('id', $this->scopedEmployeeIds());
        if ($request->filled('employee_id')) $q->where('id', (int) $request->input('employee_id'));
        if ($request->filled('category_id')) $q->where('category_id', (int) $request->input('category_id'));
        // Location = Office / Client, derived from geo_radius_check (1 = Office, 0 = Client).
        if ($request->filled('worktype')) {
            $q->where('geo_radius_check', $request->input('worktype') === 'office' ? 1 : 0);
        }
        return $q->pluck('id');
    }

    /** Employees the current role may see, for the filter-bar dropdown. */
    protected function employeeOptions() {
        return Employee::whereIn('id', $this->scopedEmployeeIds())
            ->with('user')->orderByCode()->get();
    }

    /** Apply the month/year filter to a query on the given date column. */
    protected function scopeMonthYear($query, string $column, int $month, int $year) {
        return $query->whereMonth($column, $month)->whereYear($column, $year);
    }

    protected function render(string $title, array $columns, $rows, ?string $exportKey = null, array $filter = []) {
        $filter = array_merge([
            'show'            => true,       // render the filter bar at all
            'show_month'      => true,       // month select (off for yearly reports)
            'show_employee'   => true,       // employee select
            'employee_search' => false,      // (combo is now always used for the employee filter)
            'show_category'   => true,       // category select
            'show_location'   => true,       // location = Office / Client (geo_radius_check)
            'show_asset_status' => false,    // asset status select (asset report only)
            'asset_status'    => request('asset_status'),
            'month'           => (int) request('month', now()->month),
            'year'            => (int) request('year', now()->year),
            'employee_id'     => request('employee_id'),
            'category_id'     => request('category_id'),
            'worktype'        => request('worktype'),
            'years'           => range((int) now()->year, (int) now()->year - 4),
            'employees'       => ($filter['show'] ?? true) ? $this->employeeOptions() : collect(),
            'categories'      => ($filter['show_category'] ?? true) ? \App\Models\Category::orderBy('name')->get() : collect(),
        ], $filter);

        return view('shared.reports.table', compact('title', 'columns', 'rows', 'exportKey', 'filter'));
    }

    protected function empName($record) {
        return e($record->employee->user->name ?? '—') . '<div style="font-size:11px;color:#64748b;">' . e($record->employee->employee_id ?? '') . '</div>';
    }

    /**
     * Attendance Summary — yearly matrix: one row per employee with a present-day
     * count for each month (Jan…Dec). "Present" counts days marked present, late
     * or half-day. Filtered by Year + Employee (month select is not shown).
     */
    public function attendanceSummary(Request $request) {
        $ids  = $this->filterIds($request);
        $year = (int) $request->input('year', now()->year);

        $rows = $this->attendanceMatrix($ids, $year);

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => '<a href="#" class="js-emp-detail" data-id="' . $r->id . '" style="white-space:nowrap;color:var(--brand);font-weight:600;text-decoration:none;">' . e($r->name) . '</a>'],
            ['label' => 'Emp Code', 'render' => fn($r) => '<a href="#" class="js-emp-detail" data-id="' . $r->id . '" style="color:var(--brand);text-decoration:none;">' . e($r->code) . '</a>'],
            ['label' => 'Location', 'render' => fn($r) => $r->office
                ? '<span class="badge badge-present"><i class="fas fa-building"></i> Office</span>'
                : '<span class="badge badge-od"><i class="fas fa-user-tie"></i> Client</span>'],
        ];
        foreach (self::MONTHS as $m => $name) {
            $columns[] = ['label' => $name, 'render' => fn($r) => ($r->months[$m] ?? 0) ?: '<span style="color:#cbd5e1">0</span>'];
        }
        $columns[] = ['label' => 'Total', 'render' => fn($r) => '<b>' . $r->months->sum() . '</b>'];

        $role = auth()->user()->role;
        return $this->render('Attendance Summary — ' . $year, $columns, $rows, 'attendance', [
            'show_month'      => false,
            'employee_search' => true,
            'show_category'   => true,
            'show_location'   => true,
            'emp_detail_url'  => route("$role.reports.attendance-detail", ['employee' => '__ID__', 'year' => $year]),
        ]);
    }

    /** JSON: one employee's day-by-day attendance for a year, laid out as month calendars. */
    public function attendanceDetail(Request $request, Employee $employee) {
        abort_unless($this->scopedEmployeeIds()->contains($employee->id), 403);

        $year = (int) $request->input('year', now()->year);

        $byDate = Attendance::where('employee_id', $employee->id)
            ->whereYear('date', $year)
            ->get()
            ->keyBy(fn($a) => Carbon::parse($a->date)->format('Y-m-d'));

        $summary = ['P' => 0, 'L' => 0, 'A' => 0, 'V' => 0, 'H' => 0, 'W' => 0, 'OD' => 0, 'HO' => 0];
        $months  = [];

        for ($m = 1; $m <= 12; $m++) {
            $start = Carbon::create($year, $m, 1);
            $cells = [];
            // Leading blanks so day 1 sits under its weekday (week starts Sunday).
            for ($i = 0; $i < $start->dayOfWeek; $i++) $cells[] = null;

            for ($d = 1; $d <= $start->daysInMonth; $d++) {
                $date      = Carbon::create($year, $m, $d);
                $isWeekend = in_array($date->dayOfWeek, [0, 6], true);
                $record    = $byDate->get($date->format('Y-m-d'));
                $status    = $record?->status ?? ($isWeekend ? 'weekend' : ($date->isFuture() ? 'future' : 'absent'));
                [$label, $class] = self::STATUS_MAP[$status] ?? ['-', 'att-W'];

                if (isset($summary[$label]) && !$isWeekend) $summary[$label]++;

                $cells[] = [
                    'day'    => $d,
                    'code'   => $label,
                    'class'  => $class,
                    'status' => ucwords(str_replace('_', ' ', $status)),
                    'in'     => $record?->check_in  ? Carbon::parse($record->check_in)->format('h:i A')  : null,
                    'out'    => $record?->check_out ? Carbon::parse($record->check_out)->format('h:i A') : null,
                ];
            }
            $months[] = ['name' => $start->format('F'), 'cells' => $cells];
        }

        return response()->json([
            'name'    => $employee->user->name ?? '—',
            'code'    => $employee->employee_id,
            'year'    => $year,
            'summary' => $summary,
            'months'  => $months,
        ]);
    }

    /** Short month labels, shared by the summary grid and its export. */
    /** Longest believable in→out span (16h); anything beyond is treated as bad data. */
    protected const MAX_SHIFT_MINUTES = 16 * 60;

    protected const MONTHS = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'May',6=>'Jun',7=>'Jul',8=>'Aug',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dec'];

    /** One object per employee: name, code, office flag, and a month => present-day count map. */
    protected function attendanceMatrix($ids, int $year) {
        $employees = Employee::where('status', 'active')->whereIn('id', $ids)->with('user', 'category', 'location')->get()
            ->sortBy([
                fn($a, $b) => strcasecmp($a->category->id ?? '', $b->category->id ?? '')
                    ?: strcasecmp($a->user->name ?? '', $b->user->name ?? ''),
            ])->values();

        $counts = Attendance::whereIn('employee_id', $employees->pluck('id'))
            ->whereYear('date', $year)
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->selectRaw('employee_id, MONTH(date) as m, COUNT(*) as c')
            ->groupBy('employee_id', 'm')
            ->get()
            ->groupBy('employee_id')
            ->map(fn($g) => $g->pluck('c', 'm'));

        return $employees->map(fn($emp) => (object) [
            'id'       => $emp->id,
            'name'     => $emp->user->name ?? '—',
            'code'     => $emp->employee_id,
            'office'   => (bool) $emp->geo_radius_check,
            'category' => $emp->category->name ?? '—',
            'location' => $emp->location->name ?? '—',
            'months'   => $counts->get($emp->id, collect()),
        ]);
    }

    /** attendance status -> [letter code, css class], shared by grid and calendar popup. */
    protected const STATUS_MAP = [
        'present'  => ['P',  'att-P'], 'late'     => ['L',  'att-L'],
        'absent'   => ['A',  'att-A'], 'leave'    => ['V',  'att-V'],
        'half_day' => ['H',  'att-H'], 'wfh'      => ['W',  'att-F'],
        'on_duty'  => ['OD', 'att-D'], 'holiday'  => ['HO', 'att-O'],
        'week_off' => ['-',  'att-W'], 'weekend'  => ['-',  'att-W'],
        'future'   => ['',   'att-W'],
    ];

    public function lateArrival(Request $request) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $records = $this->scopeMonthYear(Attendance::whereIn('employee_id', $ids)->where('status', 'late'), 'date', $month, $year)
            ->with('employee.user')->orderByEmployeeCode()->get();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => $this->empName($r)],
            ['label' => 'Date', 'render' => fn($r) => $r->date->format('d M Y')],
            ['label' => 'Check In', 'render' => fn($r) => \Carbon\Carbon::parse($r->check_in)->format('h:i A')],
            ['label' => 'Late By', 'render' => fn($r) => $r->late_minutes . ' min'],
        ];
        return $this->render('Late Arrival Report', $columns, $records);
    }

    public function earlyExit(Request $request) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $records = $this->scopeMonthYear(Attendance::whereIn('employee_id', $ids)->where('early_leave_minutes', '>', 0), 'date', $month, $year)
            ->with('employee.user')->orderByEmployeeCode()->get();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => $this->empName($r)],
            ['label' => 'Date', 'render' => fn($r) => $r->date->format('d M Y')],
            ['label' => 'Check Out', 'render' => fn($r) => \Carbon\Carbon::parse($r->check_out)->format('h:i A')],
            ['label' => 'Early By', 'render' => fn($r) => $r->early_leave_minutes . ' min'],
        ];
        return $this->render('Early Exit Report', $columns, $records);
    }

    public function missedPunch(Request $request) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $records = $this->scopeMonthYear(
                Attendance::whereIn('employee_id', $ids)->where(fn($q) => $q->whereNull('check_in')->orWhereNull('check_out')),
                'date', $month, $year)
            ->with('employee.user')->orderByEmployeeCode()->get();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => $this->empName($r)],
            ['label' => 'Date', 'render' => fn($r) => $r->date->format('d M Y')],
            ['label' => 'Check In', 'render' => fn($r) => $r->check_in ? \Carbon\Carbon::parse($r->check_in)->format('h:i A') : '<span style="color:#dc2626">Missing</span>'],
            ['label' => 'Check Out', 'render' => fn($r) => $r->check_out ? \Carbon\Carbon::parse($r->check_out)->format('h:i A') : '<span style="color:#dc2626">Missing</span>'],
        ];
        return $this->render('Missed Punch Report', $columns, $records);
    }

    public function correctionRequests(Request $request) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $records = $this->scopeMonthYear(AttendanceCorrection::whereIn('employee_id', $ids), 'attendance_date', $month, $year)
            ->with('employee.user')->orderByEmployeeCode('attendance_date', 'desc')->get();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => $this->empName($r)],
            ['label' => 'Date', 'render' => fn($r) => $r->attendance_date->format('d M Y')],
            ['label' => 'Type', 'render' => fn($r) => ucwords(str_replace('_', ' ', $r->correction_type))],
            ['label' => 'Reason', 'render' => fn($r) => e(\Illuminate\Support\Str::limit($r->reason, 50))],
            ['label' => 'Status', 'render' => fn($r) => '<span class="badge badge-' . $r->status . '">' . ucfirst(str_replace('_',' ',$r->status)) . '</span>'],
        ];
        return $this->render('Attendance Correction Requests', $columns, $records);
    }

    /** Employee-wise asset register: every asset currently held, grouped by employee. */
    protected function assetRows($ids, ?string $status = null) {
        $q = \App\Models\Asset::whereIn('assets.assigned_to', $ids)
            ->when($status, fn ($q) => $q->where('assets.status', $status))
            ->with('assignee.user')
            ->join('employees', 'employees.id', '=', 'assets.assigned_to')
            ->select('assets.*');

        // House employee-code order (SKY, TRN, …), then asset name within each employee.
        foreach (Employee::codeOrderRaw() as $fragment) {
            $q->orderByRaw($fragment);
        }

        return $q->orderBy('assets.name')->get();
    }

    public function assetReport(Request $request) {
        $records = $this->assetRows($this->filterIds($request), $request->input('asset_status'));

        // Distinct employees, for the title. The name repeats on every row because the
        // shared table is client-side sortable.
        $perEmp = $records->countBy('assigned_to');

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => e($r->assignee->user->name ?? '—')
                . '<div style="font-size:11px;color:#64748b;">' . e($r->assignee->employee_id ?? '') . '</div>'],
            ['label' => 'Location', 'render' => fn($r) => $r->assignee?->geo_radius_check
                ? '<span class="badge badge-present"><i class="fas fa-building"></i> Office</span>'
                : '<span class="badge badge-od"><i class="fas fa-user-tie"></i> Client</span>'],
            ['label' => 'Asset', 'render' => fn($r) => '<b>' . e($r->name) . '</b>'],
            ['label' => 'Tag', 'render' => fn($r) => e($r->asset_tag)],
            ['label' => 'Type', 'render' => fn($r) => e($r->type ?: '—')],
            ['label' => 'Bag', 'render' => fn($r) => $r->with_bag ? 'Yes' : 'No'],
            ['label' => 'Mouse', 'render' => fn($r) => $r->with_mouse ? 'Yes' : 'No'],
            ['label' => 'Status', 'render' => fn($r) => '<span class="badge ' . ($r->status === 'returned' ? 'badge-absent' : 'badge-approved') . '">' . ucfirst($r->status) . '</span>'],
            ['label' => 'Issue Date', 'render' => fn($r) => $r->issue_date ? $r->issue_date->format('d M Y') : '—'],
            ['label' => 'Return Date', 'render' => fn($r) => $r->return_date ? $r->return_date->format('d M Y') : '—'],
        ];

        return $this->render(
            'Asset Report — Employee-wise (' . $perEmp->count() . ' employees, ' . $records->count() . ' assets)',
            $columns, $records, 'assets', ['show_month' => false, 'show_asset_status' => true]
        );
    }

    public function leaveRegister(Request $request) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $records = $this->scopeMonthYear(Leave::whereIn('employee_id', $ids), 'from_date', $month, $year)
            ->with(['employee.user', 'leaveType'])->orderByEmployeeCode('from_date', 'desc')->get();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => $this->empName($r)],
            ['label' => 'Leave Type', 'render' => fn($r) => $r->leaveType->name ?? ucfirst((string) $r->leave_type)],
            ['label' => 'From', 'render' => fn($r) => $r->from_date->format('d M Y')],
            ['label' => 'To', 'render' => fn($r) => $r->to_date->format('d M Y')],
            ['label' => 'Days', 'render' => fn($r) => $r->total_days],
            ['label' => 'Status', 'render' => fn($r) => '<span class="badge badge-' . $r->status . '">' . ucfirst(str_replace('_',' ',$r->status)) . '</span>'],
        ];
        return $this->render('Leave Register', $columns, $records, 'leave');
    }

    public function leaveBalance(Request $request) {
        $ids  = $this->filterIds($request);
        $year = (int) $request->input('year', now()->year);
        $records = LeaveBalance::whereIn('employee_id', $ids)->where('year', $year)->with(['employee.user', 'leaveType'])->orderByEmployeeCode('leave_type_id')->get();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => $this->empName($r)],
            ['label' => 'Leave Type', 'render' => fn($r) => $r->leaveType->name],
            ['label' => 'Allocated', 'render' => fn($r) => $r->allocated],
            ['label' => 'Used', 'render' => fn($r) => $r->used],
            ['label' => 'Carried Forward', 'render' => fn($r) => $r->carried_forward],
            ['label' => 'Available', 'render' => fn($r) => '<b>' . $r->available . '</b>'],
        ];
        return $this->render('Leave Balance — ' . $year, $columns, $records, null, ['show_month' => false]);
    }

    public function wfhReport(Request $request) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $records = $this->scopeMonthYear(WfhRequest::whereIn('employee_id', $ids), 'from_date', $month, $year)
            ->with('employee.user')->orderByEmployeeCode('from_date', 'desc')->get();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => $this->empName($r)],
            ['label' => 'Type', 'render' => fn($r) => ucwords(str_replace('_', ' ', $r->type))],
            ['label' => 'From', 'render' => fn($r) => $r->from_date->format('d M Y')],
            ['label' => 'To', 'render' => fn($r) => $r->to_date->format('d M Y')],
            ['label' => 'Location', 'render' => fn($r) => e($r->location ?? '—')],
            ['label' => 'Status', 'render' => fn($r) => '<span class="badge badge-' . $r->status . '">' . ucfirst(str_replace('_',' ',$r->status)) . '</span>'],
        ];
        return $this->render('Work From Home Report', $columns, $records);
    }

    public function overtimeReport(Request $request) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $records = $this->scopeMonthYear(Attendance::whereIn('employee_id', $ids)->where('overtime_minutes', '>', 0), 'date', $month, $year)
            ->with('employee.user')->orderByEmployeeCode()->get();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => $this->empName($r)],
            ['label' => 'Date', 'render' => fn($r) => $r->date->format('d M Y')],
            ['label' => 'Check Out', 'render' => fn($r) => \Carbon\Carbon::parse($r->check_out)->format('h:i A')],
            ['label' => 'Overtime', 'render' => fn($r) => round($r->overtime_minutes / 60, 1) . ' hrs'],
        ];
        return $this->render('Overtime Report', $columns, $records);
    }

    public function payrollReport(Request $request) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $records = Attendance::whereIn('employee_id', $ids)->whereMonth('date', $month)->whereYear('date', $year)
            ->with('employee.user')->orderByEmployeeCode()->get()->groupBy('employee_id')
            ->map(fn($rows) => (object) [
                'employee'         => $rows->first()->employee,
                'present'          => $rows->whereIn('status', ['present', 'late'])->count(),
                'absent'           => $rows->where('status', 'absent')->count(),
                'leave'            => $rows->where('status', 'leave')->count(),
                'wfh'              => $rows->where('status', 'wfh')->count(),
                'overtime_minutes' => $rows->sum('overtime_minutes'),
                'locked'           => $rows->every(fn($r) => $r->is_locked),
            ])->values();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => e($r->employee->user->name) . '<div style="font-size:11px;color:#64748b;">' . e($r->employee->employee_id) . '</div>'],
            ['label' => 'Present', 'render' => fn($r) => $r->present],
            ['label' => 'Absent', 'render' => fn($r) => $r->absent],
            ['label' => 'Leave', 'render' => fn($r) => $r->leave],
            ['label' => 'WFH', 'render' => fn($r) => $r->wfh],
            ['label' => 'Overtime', 'render' => fn($r) => round($r->overtime_minutes / 60, 1) . ' hrs'],
            ['label' => 'Payroll Lock', 'render' => fn($r) => $r->locked ? '<span class="badge badge-approved">Locked</span>' : '<span class="badge badge-pending">Open</span>'],
        ];
        return $this->render('Payroll Attendance — ' . $month . '/' . $year, $columns, $records);
    }

    /**
     * Monthly Attendance — In-time / Out-time wise.
     *
     * One row per employee, one column per day of the selected month, each cell
     * carrying that day's first check-in and last check-out. Days with no
     * attendance row are rendered blank rather than dropped, so an empty cell is
     * itself the finding.
     */
    public function monthlyInOut(Request $request) {
        [$month, $year] = $this->reportMonth($request);
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end   = $start->copy()->endOfMonth();

        $employees = Employee::with('user')
            ->whereIn('id', $this->scopedEmployeeIds())
            ->when($request->filled('department_id'), fn($q) => $q->where('department_id', $request->input('department_id')))
            ->when($request->filled('category_id'), fn($q) => $q->where('category_id', $request->input('category_id')))
            ->when(in_array($request->worktype, ['office','client']), fn($q) => $q->where('geo_radius_check', $request->worktype === 'office' ? 1 : 0))
            ->when($request->filled('employee'), fn($q) => $q->where('id', $request->input('employee')))
            ->orderByCode()
            ->get();

        // Keyed employee_id -> day-of-month -> attendance, so the grid is a lookup.
        $attendance = Attendance::whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->groupBy('employee_id')
            ->map(fn($rows) => $rows->keyBy(fn($r) => (int) $r->date->day));

        // Holidays from the master list (except "present required" days, which are working days).
        $holidays = \App\Models\Holiday::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->where('type', '!=', 'present_required')
            ->get()->keyBy(fn($h) => (int) $h->date->day);

        $days = collect(range(1, $end->day))->map(fn($d) => [
            'day'     => $d,
            'date'    => $start->copy()->day($d),
            'weekend' => $start->copy()->day($d)->isWeekend(),
            'holiday' => $holidays->get($d)?->name,
        ]);

        $rows = $employees->map(function ($employee) use ($attendance, $days) {
            $byDay = $attendance->get($employee->id, collect());

            $cells = $days->mapWithKeys(function ($day) use ($byDay) {
                $record = $byDay->get($day['day']);
                $in     = $record?->check_in  ? Carbon::parse($record->check_in)  : null;
                $out    = $record?->check_out ? Carbon::parse($record->check_out) : null;

                // A check-out past midnight belongs to the same shift, so roll the
                // day forward rather than reporting a negative duration.
                if ($in && $out && $out->lt($in)) {
                    $out = $out->copy()->addDay();
                }

                // Carbon 3 hands back a float here; the totals are whole minutes.
                $mins = $in && $out ? (int) round($in->diffInMinutes($out)) : 0;

                // A rolled-over span longer than any real shift is bad data (usually an
                // AM/PM mix-up, e.g. out 06:50 meant 18:50) — flag it, don't count it.
                $invalid = $mins > self::MAX_SHIFT_MINUTES;
                if ($invalid) $mins = 0;

                return [$day['day'] => [
                    'in'      => $in?->format('H:i'),
                    'out'     => $out?->format('H:i'),
                    'status'  => $record->status ?? null,
                    'minutes' => $mins,
                    'invalid' => $invalid,
                    // That day's worked time as H:MM, only when both punches exist.
                    'hours'   => $in && $out && !$invalid ? intdiv($mins, 60) . ':' . str_pad((string) ($mins % 60), 2, '0', STR_PAD_LEFT) : null,
                ]];
            });

            $minutes = $cells->sum('minutes');

            // Absent = a Mon–Fri day, up to today and on/after joining, with no check-in —
            // unless the day is covered by leave, holiday, WFH or on-duty.
            $joined = $employee->joining_date ? Carbon::parse($employee->joining_date)->startOfDay() : null;
            $absentDays = $days->filter(function ($day) use ($cells, $joined) {
                $date = $day['date'];
                if ($day['weekend'] || $day['holiday'] || $date->isFuture() || ($joined && $date->lt($joined))) return false;
                $c = $cells[$day['day']];
                return $c['in'] === null && !in_array($c['status'], ['leave', 'holiday', 'week_off', 'wfh', 'on_duty'], true);
            })->pluck('day')->flip();
            $absent = $absentDays->count();
            // Flag each counted day so the email calendar can mark it.
            $cells = $cells->map(fn ($c, $d) => $c + ['absent' => isset($absentDays[$d])]);

            return (object) [
                'employee'  => $employee,
                'cells'     => $cells,
                'absent'    => $absent,
                'present'   => $cells->filter(fn($c) => $c['in'] !== null)->count(),
                'missing'   => $cells->filter(fn($c) => $c['in'] !== null && $c['out'] === null)->count(),
                'minutes'   => $minutes,
                'work_time' => $this->formatMinutes($minutes),
            ];
        });

        return view('shared.attendance.monthly-in-out', [
            'rows'          => $rows,
            'grandWorkTime' => $this->formatMinutes((int) $rows->sum('minutes')),
            'days'        => $days,
            'month'       => $month,
            'year'        => $year,
            'monthLabel'  => $start->format('F Y'),
            'years'       => range((int) now()->year, (int) now()->year - 3),
            'departments' => Department::orderBy('name')->get(),
            'departmentId' => $request->input('department_id'),
            'categories'   => \App\Models\Category::orderBy('name')->get(),
            'categoryId'   => $request->input('category_id'),
            'worktype'     => in_array($request->worktype, ['office','client']) ? $request->worktype : null,
            'employeeList' => Employee::with('user')->whereIn('id', $this->scopedEmployeeIds())->where('status','active')->orderByCode()->get(),
            'employeeId'   => $request->input('employee'),
        ]);
    }

    /**
     * Excel download of the grid — one row per employee, two columns per day
     * (In and Out) so a day reads left-to-right, then the month totals.
     *
     * Written as an HTML table with an .xls extension: it needs no
     * PhpSpreadsheet dependency and keeps the two-tier day header.
     */
    public function monthlyInOutExport(Request $request) {
        [$month, $year] = $this->reportMonth($request);
        $report = $this->monthlyInOut($request)->getData();
        $file   = "monthly_in_out_{$year}_" . str_pad((string) $month, 2, '0', STR_PAD_LEFT);

        return $this->monthlyInOutXls($report, $file);
    }

    /** Email one employee their Monthly In-Out for the selected month (same cells as the page). */
    public function monthlyInOutEmail(Request $request) {
        $request->validate(['employee' => 'required|integer']);
        $report = $this->monthlyInOut($request)->getData();
        $row = $report['rows']->first();

        if (!$row || (int) $row->employee->id !== (int) $request->input('employee')) {
            return back()->with('error', 'Employee not found for this report.');
        }
        $to = $row->employee->user?->routeNotificationForMail();
        if (!$to) {
            return back()->with('error', ($row->employee->user->name ?? 'This employee') . ' has no email address on file.');
        }

        try {
            \Illuminate\Support\Facades\Mail::send('emails.monthly-in-out', [
                'row' => $row, 'days' => $report['days'], 'monthLabel' => $report['monthLabel'],
            ], fn ($m) => $m->to($to)->subject('Your attendance — ' . $report['monthLabel']));
        } catch (\Throwable $e) {
            return back()->with('error', 'Email could not be sent: ' . $e->getMessage());
        }

        return back()->with('success', 'Attendance for ' . $report['monthLabel'] . ' emailed to ' . ($row->employee->user->name ?? '') . ' (' . $to . ').');
    }

    /** Excel workbook (HTML table dialect) with a day row above the In/Out row. */
    protected function monthlyInOutXls(array $report, string $file) {
        $html = view('shared.attendance.monthly-in-out-xls', $report)->render();

        return Response::make($html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename={$file}.xls",
        ]);
    }

    /** Minutes as "42h 15m" - the grid totals run well past 24 hours, so no date maths here. */
    protected function formatMinutes(int $minutes): string {
        return intdiv($minutes, 60) . 'h ' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT) . 'm';
    }

    /**
     * Month and year come in as two separate selects; anything out of range
     * falls back to the current month rather than throwing on a hand-edited URL.
     */
    protected function reportMonth(Request $request): array {
        $month = (int) $request->input('month', now()->month);
        $year  = (int) $request->input('year',  now()->year);

        if ($month < 1 || $month > 12) $month = (int) now()->month;
        if ($year < 2000 || $year > (int) now()->year + 1) $year = (int) now()->year;

        return [$month, $year];
    }

    public function exceptionReport(Request $request) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $records = $this->scopeMonthYear(
                Attendance::whereIn('employee_id', $ids)->where(fn($q) => $q->where('late_minutes', '>', 0)->orWhere('early_leave_minutes', '>', 0)->orWhereNull('check_out')),
                'date', $month, $year)
            ->with('employee.user')->orderByEmployeeCode()->get();

        $columns = [
            ['label' => 'Employee', 'render' => fn($r) => $this->empName($r)],
            ['label' => 'Date', 'render' => fn($r) => $r->date->format('d M Y')],
            ['label' => 'Exception', 'render' => fn($r) => $r->late_minutes > 0 ? 'Late ' . $r->late_minutes . 'm' : ($r->early_leave_minutes > 0 ? 'Early leave ' . $r->early_leave_minutes . 'm' : 'No check-out')],
            ['label' => 'Status', 'render' => fn($r) => $r->status_badge],
        ];
        return $this->render('Exception Report', $columns, $records);
    }

    public function auditTrail(Request $request) {
        abort_unless(auth()->user()->isBackOffice(), 403);
        $logs = AuditLog::with('user')->latest()->paginate(30)->withQueryString();

        $columns = [
            ['label' => 'User', 'render' => fn($r) => e($r->user->name ?? 'System')],
            ['label' => 'Action', 'render' => fn($r) => e($r->action)],
            ['label' => 'IP', 'render' => fn($r) => e($r->ip_address ?? '—')],
            ['label' => 'Device', 'render' => fn($r) => e(($r->device ?? '') . ' / ' . ($r->browser ?? ''))],
            ['label' => 'When', 'render' => fn($r) => $r->created_at->format('d M Y h:i A')],
        ];
        return $this->render('Audit Trail', $columns, $logs, null, ['show' => false]);
    }

    /** Module 15 - Generic CSV export */
    /**
     * Biometric punch report, one row per employee.
     *
     * Attendance reports show the derived check-in/check-out pair; this one shows
     * what the device actually recorded, so a day with six reads is visible as
     * six reads. Clicking a row opens every punch behind that summary — served
     * by biometricPunchDetail() below.
     *
     * Employees with no punches in the window are kept in the list on purpose:
     * a blank row is how you spot someone whose finger never registers.
     */
    public function biometricPunchLog(Request $request) {
        [$from, $to] = $this->reportRange($request);

        $employees = Employee::with('user')
            ->whereIn('id', $this->scopedEmployeeIds())
            ->orderByCode()
            ->get();

        // employee_id is the device code the punch rows carry.
        $codes = $employees->pluck('employee_id')->filter()->values();

        $stats = DB::table('biometric_punches')
            ->selectRaw('employee_code,
                         COUNT(*) AS punches,
                         COUNT(DISTINCT DATE(punch_time)) AS days,
                         MIN(punch_time) AS first_punch,
                         MAX(punch_time) AS last_punch,
                         SUM(processed = 0) AS pending')
            ->whereIn('employee_code', $codes)
            ->whereBetween('punch_time', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->groupBy('employee_code')
            ->get()
            ->keyBy('employee_code');

        $rows = $employees->map(function ($employee) use ($stats) {
            $stat = $stats->get($employee->employee_id);

            return (object) [
                'employee'    => $employee,
                'code'        => $employee->employee_id,
                'name'        => $employee->user->name ?? '—',
                'department'  => $employee->department,
                'punches'     => (int) ($stat->punches ?? 0),
                'days'        => (int) ($stat->days ?? 0),
                'pending'     => (int) ($stat->pending ?? 0),
                'first_punch' => $stat->first_punch ?? null,
                'last_punch'  => $stat->last_punch ?? null,
            ];
        })
        ->sortBy([['punches', 'desc'], ['name', 'asc']])
        ->values();

        return view('shared.reports.biometric', [
            'rows' => $rows,
            'from' => $from,
            'to'   => $to,
        ]);
    }

    /**
     * Every punch behind one employee's summary row, as JSON for the popup.
     *
     * Scoped the same way as the report itself, so a manager cannot read a punch
     * log for somebody outside their team by editing the URL.
     */
    public function biometricPunchDetail(Request $request, Employee $employee) {
        abort_unless($this->scopedEmployeeIds()->contains($employee->id), 403);

        [$from, $to] = $this->reportRange($request);

        $punches = BiometricPunch::where('employee_code', $employee->employee_id)
            ->whereBetween('punch_time', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->orderBy('punch_time')
            ->get();

        // Group by day so the popup can show each date with its own punch list.
        $days = $punches->groupBy(fn ($punch) => $punch->punch_time->toDateString())
            ->map(fn ($dayPunches, $day) => [
                'date'    => $day,
                'label'   => Carbon::parse($day)->format('D, d M Y'),
                'count'   => $dayPunches->count(),
                'first'   => $dayPunches->first()->punch_time->format('H:i:s'),
                'last'    => $dayPunches->last()->punch_time->format('H:i:s'),
                'punches' => $dayPunches->map(fn ($punch) => [
                    'time'      => $punch->punch_time->format('H:i:s'),
                    'device'    => $punch->device_id,
                    'type'      => $punch->punch_type,
                    'proc_flag' => $punch->raw_payload['PROCflg'] ?? null,
                    'processed' => (bool) $punch->processed,
                ])->values(),
            ])
            ->values();

        return response()->json([
            'employee' => [
                'name'       => $employee->user->name ?? '—',
                'code'       => $employee->employee_id,
                'department' => $employee->department,
            ],
            'from'    => $from,
            'to'      => $to,
            'total'   => $punches->count(),
            'days'    => $days,
        ]);
    }

    /**
     * From/to window shared by the biometric report and its popup, defaulting to
     * the current month. Both must resolve it identically or the popup would show
     * a different window than the row that opened it.
     */
    protected function reportRange(Request $request): array {
        try {
            $from = Carbon::parse($request->input('from', now()->startOfMonth()->toDateString()))->toDateString();
        } catch (\Throwable) {
            $from = now()->startOfMonth()->toDateString();
        }

        try {
            $to = Carbon::parse($request->input('to', now()->toDateString()))->toDateString();
        } catch (\Throwable) {
            $to = now()->toDateString();
        }

        return $from <= $to ? [$from, $to] : [$to, $from];
    }

    public function exportCsv(Request $request, string $report) {
        $ids = $this->filterIds($request);
        [$month, $year] = $this->reportMonth($request);
        $rows = match ($report) {
            'attendance' => $this->attendanceMatrix($ids, $year)
                ->map(fn($r) => array_merge(
                    [$r->code, $r->name, $r->office ? 'Office' : 'Client'],
                    array_map(fn($m) => (int) ($r->months[$m] ?? 0), array_keys(self::MONTHS)),
                    [(int) $r->months->sum()]
                )),
            'leave' => $this->scopeMonthYear(Leave::whereIn('employee_id', $ids), 'from_date', $month, $year)->with('employee.user')->orderByEmployeeCode('from_date')->get()
                ->map(fn($l) => [$l->employee->employee_id, $l->employee->user->name, $l->from_date->toDateString(), $l->to_date->toDateString(), $l->status]),
            'assets' => $this->assetRows($ids, $request->input('asset_status'))
                ->map(fn($a) => [
                    $a->assignee->employee_id ?? '', $a->assignee->user->name ?? '',
                    $a->assignee?->geo_radius_check ? 'Office' : 'Client',
                    $a->name, $a->asset_tag, $a->type,
                    $a->with_bag ? 'Yes' : 'No', $a->with_mouse ? 'Yes' : 'No', $a->status,
                    $a->issue_date?->toDateString(), $a->return_date?->toDateString(),
                ]),
            default => collect(),
        };

        $headers = match ($report) {
            'attendance' => array_merge(['Employee ID', 'Name', 'Location'], array_values(self::MONTHS), ['Total']),
            'leave'      => ['Employee ID', 'Name', 'From', 'To', 'Status'],
            'assets'     => ['Employee ID', 'Name', 'Location', 'Asset', 'Tag', 'Type', 'Bag', 'Mouse', 'Status', 'Issue Date', 'Return Date'],
            default      => [],
        };

        $callback = function () use ($rows, $headers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        };

        return Response::stream($callback, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename={$report}_report.csv",
        ]);
    }
}
