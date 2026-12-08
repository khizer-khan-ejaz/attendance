<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\GeneralRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Employee: general HR requests (payroll, documents, grievance, …). */
class GeneralRequestController extends Controller {

    public function index() {
        return view('employee.general_requests', [
            'requests'   => GeneralRequest::where('employee_id', auth()->user()->employee->id)->latest()->get(),
            'categories' => GeneralRequest::categories(),
        ]);
    }

    public function store(Request $request) {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(GeneralRequest::categories()))],
            'remarks'  => 'required|string|max:2000',
        ]);

        GeneralRequest::create($data + [
            'employee_id' => auth()->user()->employee->id,
            'status'      => 'pending',
        ]);

        return redirect()->route('employee.general-requests')->with('success', 'Request submitted.');
    }
}
