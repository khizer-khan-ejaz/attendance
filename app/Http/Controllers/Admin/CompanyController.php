<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;

/** Module 13 - Admin: Company master */
class CompanyController extends Controller {
    public function index() {
        return view('admin.master.companies', ['companies' => Company::latest()->get()]);
    }

    public function store(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:companies,code',
            'timezone' => 'nullable|string',
            'address' => 'nullable|string',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
        ]);
        Company::create($request->only('name', 'code', 'timezone', 'address', 'email', 'phone'));
        return back()->with('success', 'Company added.');
    }

    public function update(Request $request, Company $company) {
        $request->validate(['name' => 'required|string|max:255']);
        $company->update($request->only('name', 'timezone', 'address', 'email', 'phone'));
        return back()->with('success', 'Company updated.');
    }

    public function destroy(Company $company) {
        $company->delete();
        return back()->with('success', 'Company removed.');
    }
}
