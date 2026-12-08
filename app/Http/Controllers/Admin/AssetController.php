<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Asset, Employee};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Master: Company asset register (laptops, phones, etc.) with employee assignment. */
class AssetController extends Controller {

    public function index(Request $request) {
        $query = Asset::with('assignee.user');

        if ($request->search) {
            $s = $request->search;
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$s}%")
                ->orWhere('asset_tag', 'like', "%{$s}%")
                ->orWhere('type', 'like', "%{$s}%"));
        }
        if ($request->status) $query->where('status', $request->status);

        return view('admin.master.assets', [
            'assets'       => $query->orderByDesc('id')->get(),
            'employeeList' => Employee::with('user')->orderByCode()->get(),
            'statusFilter' => $request->status,
            'search'       => $request->search,
        ]);
    }

    public function store(Request $request) {
        $data = $this->validated($request);
        Asset::create($data);
        return back()->with('success', 'Asset added.');
    }

    public function update(Request $request, Asset $asset) {
        $data = $this->validated($request, $asset);
        $asset->update($data);
        return back()->with('success', 'Asset updated.');
    }

    public function destroy(Asset $asset) {
        $asset->delete();
        return back()->with('success', 'Asset removed.');
    }

    private function validated(Request $request, ?Asset $asset = null): array {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'asset_tag'     => ['required', 'string', 'max:100', Rule::unique('assets', 'asset_tag')->ignore($asset?->id)],
            'type'          => 'nullable|string|max:100',
            'with_bag'      => 'required|boolean',
            'with_mouse'    => 'required|boolean',
            'assigned_to'   => 'nullable|exists:employees,id',
            'status'        => 'required|in:issued,returned',
            'issue_date'    => 'nullable|date',
            'return_date'   => 'nullable|date|after_or_equal:issue_date',
            'notes'         => 'nullable|string|max:1000',
        ]);

        return $validated;
    }
}
