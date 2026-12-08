<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Company, Department, Employee};
use Illuminate\Http\Request;

/** Module 13 - Admin: Department master */
class DepartmentController extends Controller {
    public function index() {
        return view('admin.master.departments', [
            'departments' => Department::with('company', 'head.user', 'parent')->latest()->get(),
            'companies'   => Company::all(),
            'employees'   => Employee::with('user')->orderByCode()->get(),
        ]);
    }

    public function store(Request $request) {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'name'       => 'required|string|max:255',
            'code'       => 'required|string|max:50|unique:departments,code',
            'parent_id'  => 'nullable|exists:departments,id',
        ]);
        Department::create($request->only('company_id', 'name', 'code', 'parent_id', 'head_employee_id'));
        return back()->with('success', 'Department added.');
    }

    public function update(Request $request, Department $department) {
        $department->update($request->only('name', 'parent_id', 'head_employee_id'));
        return back()->with('success', 'Department updated.');
    }

    public function destroy(Department $department) {
        $department->delete();
        return back()->with('success', 'Department removed.');
    }
}
