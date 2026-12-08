<?php
namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\{Asset, AssetRequest};
use Illuminate\Http\Request;

/** Employee: assets assigned to me, plus raising and tracking asset requests. */
class AssetController extends Controller {

    public function index() {
        $employee = auth()->user()->employee;

        return view('employee.assets', [
            'employee' => $employee,
            'assets'   => // Issued first, then returned (kept as history).
                            Asset::where('assigned_to', $employee->id)
                            ->orderByRaw("status = 'issued' DESC")->orderBy('name')->get(),
            'requests' => AssetRequest::where('employee_id', $employee->id)
                            ->with('asset')->withCount('messages')
                            ->latest()->get(),
        ]);
    }

    public function store(Request $request) {
        $data = $request->validate([
            'type'        => 'required|in:new,repair,return,other',
            'title'       => 'required|string|max:150',
            'asset_id'    => 'nullable|exists:assets,id',
            'description' => 'nullable|string|max:1000',
        ]);

        $employee = auth()->user()->employee;

        AssetRequest::create([
            'employee_id' => $employee->id,
            'asset_id'    => $data['asset_id'] ?? null,
            'type'        => $data['type'],
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'status'      => 'pending',
        ]);

        return back()->with('success', 'Request submitted.');
    }

    public function show(AssetRequest $assetRequest) {
        $this->authorizeOwner($assetRequest);
        $assetRequest->load('asset', 'messages.user');

        return view('employee.asset_request', [
            'req' => $assetRequest,
        ]);
    }

    public function message(Request $request, AssetRequest $assetRequest) {
        $this->authorizeOwner($assetRequest);
        if ($assetRequest->status === 'closed') {
            return back()->with('error', 'This request is closed — chat is disabled.');
        }
        $data = $request->validate(['message' => 'required|string|max:1000']);

        $assetRequest->messages()->create([
            'user_id' => auth()->id(),
            'message' => $data['message'],
        ]);

        return back();
    }

    public function cancel(AssetRequest $assetRequest) {
        $this->authorizeOwner($assetRequest);
        // Only a still-pending request can be cancelled; once the admin has acted
        // on it (WIP/approved/etc.) the employee can no longer cancel.
        if ($assetRequest->status !== 'pending') {
            return back()->with('error', 'This request is already being processed and can no longer be cancelled.');
        }
        $assetRequest->update(['status' => 'cancelled']);
        return back()->with('success', 'Request cancelled.');
    }

    private function authorizeOwner(AssetRequest $assetRequest): void {
        abort_unless($assetRequest->employee_id === auth()->user()->employee->id, 403);
    }
}
