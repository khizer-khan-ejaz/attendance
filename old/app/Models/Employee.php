<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model {
    protected $fillable = [
        'user_id', 'employee_id', 'email', 'company_id', 'department_id', 'designation_id',
        'category_id', 'location_id', 'shift_id', 'manager_id', 'hr_id',
        'phone', 'department', 'designation', 'joining_date', 'date_of_birth', 'gender',
        'employment_type', 'address', 'photo', 'face_descriptor',
        'office_lat', 'office_lng', 'geo_radius', 'geo_radius_check', 'face_capture',
        'emergency_contact_name', 'emergency_contact_phone', 'status',
    ];
    protected $casts = [
        'joining_date'   => 'date',
        'date_of_birth'  => 'date',
        'geo_radius_check' => 'boolean',
        'face_capture'     => 'boolean',
    ];

    public function user()        { return $this->belongsTo(User::class); }
    public function company()     { return $this->belongsTo(Company::class); }
    public function departmentRef(){ return $this->belongsTo(Department::class, 'department_id'); }
    public function designationRef(){ return $this->belongsTo(Designation::class, 'designation_id'); }
    public function category()    { return $this->belongsTo(Category::class, 'category_id'); }
    public function location()    { return $this->belongsTo(Location::class); }
    public function shift()       { return $this->belongsTo(Shift::class); }
    public function manager()     { return $this->belongsTo(Employee::class, 'manager_id'); }
    public function hr()          { return $this->belongsTo(Employee::class, 'hr_id'); }
    public function directReports(){ return $this->hasMany(Employee::class, 'manager_id'); }

    public function attendances() { return $this->hasMany(Attendance::class); }
    public function leaves()      { return $this->hasMany(Leave::class); }
    public function leaveBalances(){ return $this->hasMany(LeaveBalance::class); }
    public function wfhRequests() { return $this->hasMany(WfhRequest::class); }
    public function odRequests()  { return $this->hasMany(OdRequest::class); }
    public function corrections() { return $this->hasMany(AttendanceCorrection::class); }
    public function shiftRoster() { return $this->hasMany(ShiftRoster::class); }

    /**
     * House listing order for employee codes: SKY first, TRN next, then any
     * unrecognised series, with INT and EMP read last.
     *
     * LENGTH before the value itself is what makes it natural rather than
     * lexical - without it SKY10 would sort ahead of SKY2.
     */
    public static function codeOrderRaw(string $column = 'employees.employee_id'): array {
        return [
            "CASE
                WHEN {$column} LIKE 'SKY%' THEN 1
                WHEN {$column} LIKE 'TRN%' THEN 2
                WHEN {$column} LIKE 'INT%' THEN 4
                WHEN {$column} LIKE 'EMP%' THEN 5
                ELSE 3
             END",
            "LENGTH({$column})",
            $column,
        ];
    }

    /** Apply that order to any query already selecting from (or joined to) employees. */
    public function scopeOrderByCode($query, string $column = 'employees.employee_id') {
        foreach (static::codeOrderRaw($column) as $fragment) {
            $query->orderByRaw($fragment);
        }

        return $query;
    }

    public function todayAttendance() {
        return $this->attendances()->whereDate('date', today())->first();
    }

    public function monthAttendance($month, $year) {
        return $this->attendances()
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();
    }

    /** Shift effective for a given date: roster override wins, else default shift */
    public function shiftForDate(\DateTimeInterface $date): ?Shift {
        $roster = $this->shiftRoster()->whereDate('date', $date)->first();
        return $roster ? $roster->shift : $this->shift;
    }

    public function leaveBalanceFor(int $leaveTypeId, ?int $year = null): ?LeaveBalance {
        $year = $year ?? now()->year;
        return $this->leaveBalances()->where('leave_type_id', $leaveTypeId)->where('year', $year)->first();
    }

    // Calculate distance (meters) between two GPS coords
    public static function haversine($lat1, $lng1, $lat2, $lng2): float {
        $R = 6371000;
        $phi1 = deg2rad($lat1); $phi2 = deg2rad($lat2);
        $dphi = deg2rad($lat2 - $lat1);
        $dlam = deg2rad($lng2 - $lng1);
        $a = sin($dphi/2)**2 + cos($phi1)*cos($phi2)*sin($dlam/2)**2;
        return 2 * $R * asin(sqrt($a));
    }
}
