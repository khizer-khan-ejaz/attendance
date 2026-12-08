<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Company, LeaveType};
use Illuminate\Http\Request;

/** Module 5/13 - Admin: Leave policy master */
class LeaveTypeController extends Controller {
    public function index() {
        return view('admin.master.leave_types', [
            'leaveTypes' => LeaveType::with('company')->get(),
            'companies'  => Company::all(),
        ]);
    }

    public function store(Request $request) {
        $request->validate([
            'company_id'    => 'required|exists:companies,id',
            'name'          => 'required|string|max:255',
            'code'          => 'required|string|max:20|unique:leave_types,code',
            'days_per_year' => 'required|numeric|min:0',
        ]);
        LeaveType::create([
            ...$request->only('company_id', 'name', 'code', 'days_per_year', 'max_carry_forward'),
            'is_paid'           => $request->boolean('is_paid', true),
            'requires_document' => $request->boolean('requires_document'),
            'carry_forward'     => $request->boolean('carry_forward'),
        ]);
        return back()->with('success', 'Leave type added.');
    }

    public function update(Request $request, LeaveType $leaveType) {
        $leaveType->update([
            ...$request->only('name', 'days_per_year', 'max_carry_forward'),
            'is_paid'           => $request->boolean('is_paid', true),
            'requires_document' => $request->boolean('requires_document'),
            'carry_forward'     => $request->boolean('carry_forward'),
            'is_active'         => $request->boolean('is_active', true),
        ]);
        return back()->with('success', 'Leave type updated.');
    }

    public function destroy(LeaveType $leaveType) {
        $leaveType->delete();
        return back()->with('success', 'Leave type removed.');
    }

    /** Bulk-allocate this year's leave balances for every active employee. */
    public function allocateBalances(Request $request, LeaveType $leaveType) {
        $year = $request->input('year', now()->year);
        \App\Models\Employee::where('status', 'active')->get()->each(function ($employee) use ($leaveType, $year) {
            \App\Models\LeaveBalance::firstOrCreate(
                ['employee_id' => $employee->id, 'leave_type_id' => $leaveType->id, 'year' => $year],
                ['allocated' => $leaveType->days_per_year]
            );
        });
        return back()->with('success', 'Leave balances allocated for ' . $year . '.');
    }
}
