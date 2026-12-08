<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Company, Shift, ShiftRoster};
use Illuminate\Http\Request;

/** Module 8 - Shift Management */
class ShiftController extends Controller {
    public function index() {
        return view('admin.master.shifts', [
            'shifts'    => Shift::with('company')->latest()->get(),
            'companies' => Company::all(),
        ]);
    }

    public function store(Request $request) {
        $request->validate([
            'company_id'      => 'required|exists:companies,id',
            'name'            => 'required|string|max:255',
            'type'            => 'required|in:general,night,rotational,flexible,split',
            'start_time'      => 'required',
            'end_time'        => 'required',
            'break_minutes'   => 'nullable|integer|min:0',
            'grace_minutes'   => 'nullable|integer|min:0',
            'half_day_hours'  => 'nullable|numeric|min:0',
            'full_day_hours'  => 'nullable|numeric|min:0',
        ]);
        Shift::create([
            ...$request->only('company_id', 'name', 'type', 'start_time', 'end_time', 'break_minutes', 'grace_minutes', 'half_day_hours', 'full_day_hours'),
            'is_night_shift' => $request->boolean('is_night_shift'),
            'week_off_days'  => $request->input('week_off_days', [0, 6]),
        ]);
        return back()->with('success', 'Shift created.');
    }

    public function update(Request $request, Shift $shift) {
        $shift->update([
            ...$request->only('name', 'type', 'start_time', 'end_time', 'break_minutes', 'grace_minutes', 'half_day_hours', 'full_day_hours'),
            'is_night_shift' => $request->boolean('is_night_shift'),
        ]);
        return back()->with('success', 'Shift updated.');
    }

    public function destroy(Shift $shift) {
        $shift->delete();
        return back()->with('success', 'Shift removed.');
    }

    /** Assign a rotational-shift override for one employee on one date. */
    public function assignRoster(Request $request) {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'shift_id'    => 'required|exists:shifts,id',
            'date'        => 'required|date',
        ]);
        ShiftRoster::updateOrCreate(
            ['employee_id' => $request->employee_id, 'date' => $request->date],
            ['shift_id' => $request->shift_id]
        );
        return back()->with('success', 'Roster updated.');
    }
}
