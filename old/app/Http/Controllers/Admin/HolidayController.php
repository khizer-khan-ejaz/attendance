<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Company, Holiday};
use Illuminate\Http\Request;

/** Module 9 - Holiday Calendar */
class HolidayController extends Controller {
    public function index() {
        return view('admin.master.holidays', [
            'holidays'  => Holiday::orderBy('date')->get(),
            'companies' => Company::all(),
        ]);
    }

    public function store(Request $request) {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'name'       => 'required|string|max:255',
            'date'       => 'required|date',
            'type'       => 'required|in:national,state,optional,present_required',
            'location'   => 'nullable|in:office,client,both',
        ]);
        Holiday::create([
            ...$request->only('company_id', 'name', 'date', 'type'),
            'location'    => $request->input('location') ?: null,
            'is_optional' => $request->input('type') === 'optional',
        ]);
        return back()->with('success', 'Holiday added.');
    }

    public function update(Request $request, Holiday $holiday) {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'name'       => 'required|string|max:255',
            'date'       => 'required|date',
            'type'       => 'required|in:national,state,optional,present_required',
            'location'   => 'nullable|in:office,client,both',
        ]);
        $holiday->update([
            ...$request->only('company_id', 'name', 'date', 'type'),
            'location'    => $request->input('location') ?: null,
            'is_optional' => $request->input('type') === 'optional',
        ]);
        return back()->with('success', 'Holiday updated.');
    }

    public function destroy(Holiday $holiday) {
        $holiday->delete();
        return back()->with('success', 'Holiday removed.');
    }
}
