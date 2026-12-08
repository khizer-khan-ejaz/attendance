<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Category, Department, Designation, Employee, Location, Shift, User};
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, Storage};

/** Module 13 - Admin: Employee Master */
class EmployeeController extends Controller {

    public function index(Request $request) {
        $query = Employee::with(['user', 'departmentRef', 'designationRef', 'manager.user']);
        if ($request->search) {
            $query->whereHas('user', fn($q) => $q->where('name', 'like', "%{$request->search}%"))
                ->orWhere('email', 'like', "%{$request->search}%")
                ->orWhere('employee_id', 'like', "%{$request->search}%")
                ->orWhere('department_id', 'like', "%{$request->search}%");
        }
        if ($request->status) $query->where('status', $request->status);
        if ($request->department) $query->where('department_id', $request->department);
        if ($request->category) $query->where('category_id', $request->category);

        $query->with('category');
        $employees    = $query->orderByCode()->paginate(15)->withQueryString();
        $departments  = Department::orderBy('name')->get();
        $categories   = Category::orderBy('name')->get();

        return view('admin.employees.index', compact('employees', 'departments', 'categories'));
    }

    public function create() {
        return view('admin.employees.create', [
            'departments'  => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
            'categories'   => Category::orderBy('name')->get(),
            'locations'    => Location::orderBy('name')->get(),
            'shifts'       => Shift::orderBy('name')->get(),
            'managers'     => Employee::with('user')->orderByCode()
                                ->whereHas('user', function ($query) {
                                    $query->where('role', 'manager');
                                })
                                ->get(),
        ]);
    }

    public function store(Request $request) {
        $request->validate([
            'name'             => 'required|string|max:100',
            'email'            => 'required|email|unique:employees,email',
            'password'         => 'required|min:6',
            'role'             => 'required|in:employee,manager,hr,admin',
            // Employee ID doubles as the login credential stored in users.email.
            'employee_id'      => 'required|unique:employees,employee_id|unique:users,email',
            'department_id'    => 'nullable|exists:departments,id',
            'designation_id'   => 'nullable|exists:designations,id',
            'category_id'      => 'nullable|exists:categories,id',
            'location_id'      => 'nullable|exists:locations,id',
            'shift_id'         => 'nullable|exists:shifts,id',
            'manager_id'       => 'nullable|exists:employees,id',
            'joining_date'     => 'required|date',
            'phone'            => 'nullable|string|max:15',
            'office_lat'       => 'nullable|numeric',
            'office_lng'       => 'nullable|numeric',
            'geo_radius'       => 'nullable|integer|min:50',
            'geo_radius_check' => 'nullable|boolean',
            'photo'            => 'nullable|image|max:2048',
        ]);

        // Login credential: users.email holds the Employee ID, not the contact address.
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->employee_id,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
            'phone'    => $request->phone,
        ]);

        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('employees', 'public') : null;

        $employee = Employee::create([
            'user_id'          => $user->id,
            'employee_id'      => $request->employee_id,
            'email'            => $request->email,
            'department_id'    => $request->department_id,
            'designation_id'   => $request->designation_id,
            'category_id'      => $request->category_id,
            'location_id'      => $request->location_id,
            'shift_id'         => $request->shift_id,
            'manager_id'       => $request->manager_id,
            'company_id'       => optional(Department::find($request->department_id))->company_id,
            'phone'            => $request->phone,
            'joining_date'     => $request->joining_date,
            'address'          => $request->address,
            'photo'            => $photoPath,
            'office_lat'       => $request->office_lat,
            'office_lng'       => $request->office_lng,
            'geo_radius'       => $request->geo_radius ?? 200,
            'geo_radius_check' => $request->boolean('geo_radius_check', true),
            'status'           => 'active',
        ]);

        AuditService::log('employee_created', Employee::class, $employee->id);

        return redirect()->route('admin.employees.index')->with('success', 'Employee created successfully.');
    }

    public function edit(Employee $employee) {
        return view('admin.employees.edit', [
            'employee'     => $employee,
            'departments'  => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
            'categories'   => Category::orderBy('name')->get(),
            'locations'    => Location::orderBy('name')->get(),
            'shifts'       => Shift::orderBy('name')->get(),
            'managers'     => Employee::with('user')->where('id', '!=', $employee->id)->orderByCode()->get(),
        ]);
    }

    public function update(Request $request, Employee $employee) {
        $request->validate([
            'name'             => 'required|string|max:100',
            'email'            => 'required|email|unique:employees,email,' . $employee->id,
            'role'             => 'required|in:employee,manager,hr,admin',
            'department_id'    => 'nullable|exists:departments,id',
            'designation_id'   => 'nullable|exists:designations,id',
            'category_id'      => 'nullable|exists:categories,id',
            'location_id'      => 'nullable|exists:locations,id',
            'shift_id'         => 'nullable|exists:shifts,id',
            'manager_id'       => 'nullable|exists:employees,id',
            'joining_date'     => 'required|date',
            'phone'            => 'nullable|string|max:15',
            'office_lat'       => 'nullable|numeric',
            'office_lng'       => 'nullable|numeric',
            'geo_radius'       => 'nullable|integer|min:50',
            'geo_radius_check' => 'nullable|boolean',
            'photo'            => 'nullable|image|max:2048',
        ]);

        // users.email stays the Employee ID; the contact address is updated on the employee row below.
        $employee->user->update(['name' => $request->name, 'email' => $employee->employee_id, 'role' => $request->role]);
        if ($request->password) {
            $employee->user->update(['password' => Hash::make($request->password)]);
        }

        $photoPath = $employee->photo;
        if ($request->hasFile('photo')) {
            if ($photoPath) Storage::disk('public')->delete($photoPath);
            $photoPath = $request->file('photo')->store('employees', 'public');
        }

        $employee->update([
            'email'            => $request->email,
            'department_id'    => $request->department_id,
            'designation_id'   => $request->designation_id,
            'category_id'      => $request->category_id,
            'location_id'      => $request->location_id,
            'shift_id'         => $request->shift_id,
            'manager_id'       => $request->manager_id,
            'phone'            => $request->phone,
            'joining_date'     => $request->joining_date,
            'address'          => $request->address,
            'photo'            => $photoPath,
            'office_lat'       => $request->office_lat,
            'office_lng'       => $request->office_lng,
            'geo_radius'       => $request->geo_radius ?? 200,
            'geo_radius_check' => $request->boolean('geo_radius_check', true),
        ]);

        AuditService::log('employee_updated', Employee::class, $employee->id);

        return redirect()->route('admin.employees.index')->with('success', 'Employee updated successfully.');
    }

    public function toggleStatus(Employee $employee) {
        $status = $employee->status === 'active' ? 'inactive' : 'active';
        $employee->update(['status' => $status]);
        // Keep the login account in step so a deactivated employee cannot sign in.
        $employee->user?->update(['is_active' => $status === 'active']);
        AuditService::log('employee_status_toggled', Employee::class, $employee->id);
        return back()->with('success', 'Employee status updated.');
    }

    public function destroy(Employee $employee) {
        if ($employee->photo) Storage::disk('public')->delete($employee->photo);
        AuditService::log('employee_deleted', Employee::class, $employee->id);
        $employee->user->delete(); // cascades to employee
        return back()->with('success', 'Employee deleted.');
    }

    public function show(Employee $employee) {
        $employee->load('user', 'attendances', 'leaves', 'manager.user', 'departmentRef', 'designationRef', 'category');
        $monthAttendance = $employee->monthAttendance(now()->month, now()->year);
        return view('admin.employees.show', compact('employee', 'monthAttendance'));
    }
}
