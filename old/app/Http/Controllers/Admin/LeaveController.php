<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Leave;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $query = Leave::with('employee.user')->latest();

        if ($request->status) $query->where('status', $request->status);
        if ($request->department) {
            $query->whereHas('employee', fn($q) => $q->where('department_id', $request->department));
        }

        $leaves = $query->paginate(20);
        $departments = \App\Models\Department::orderBy('name')->get();

        return view('admin.leaves.index', compact('leaves', 'departments'));
    }

    public function action(Request $request, Leave $leave)
    {
        $request->validate([
            'action'   => 'required|in:approved,rejected',
            'note'     => 'nullable|string|max:300',
        ]);

        $leave->update([
            'status'     => $request->action,
            'admin_note' => $request->note,
        ]);

        if ($request->action === 'approved') {
            $dates = \Carbon\CarbonPeriod::create($leave->from_date, $leave->to_date);
            foreach ($dates as $date) {
                \App\Models\Attendance::updateOrCreate(
                    ['employee_id' => $leave->employee_id, 'date' => $date->toDateString()],
                    ['status' => 'leave']
                );
            }
        }

        return back()->with('success', 'Leave has been ' . $request->action . '.');
    }
}
