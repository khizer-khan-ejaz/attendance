<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Department, Designation};
use Illuminate\Http\Request;

/** Module 13 - Admin: Designation master */
class DesignationController extends Controller {
    public function index() {
        return view('admin.master.designations', [
            'designations' => Designation::with('department')->latest()->get(),
            'departments'  => Department::all(),
        ]);
    }

    public function store(Request $request) {
        $request->validate(['name' => 'required|string|max:255', 'department_id' => 'nullable|exists:departments,id']);
        Designation::create($request->only('name', 'department_id', 'grade'));
        return back()->with('success', 'Designation added.');
    }

    public function update(Request $request, Designation $designation) {
        $designation->update($request->only('name', 'department_id', 'grade'));
        return back()->with('success', 'Designation updated.');
    }

    public function destroy(Designation $designation) {
        $designation->delete();
        return back()->with('success', 'Designation removed.');
    }
}
