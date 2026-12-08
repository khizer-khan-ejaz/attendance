<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneralRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin: review employee general requests and update their status with remarks. */
class GeneralRequestController extends Controller {

    public function index(Request $request) {
        $status   = $request->status ?: 'pending';
        $category = $request->category;

        // Status counts (respecting the type filter) for the filter pills.
        $counts = GeneralRequest::query()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status')->all();
        $counts['all'] = array_sum($counts);

        $query = GeneralRequest::with('employee.user')
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status));

        return view('admin.general_requests.index', [
            'requests'   => $query->latest()->paginate(20)->withQueryString(),
            'status'     => $status,
            'category'   => $category,
            'counts'     => $counts,
            'categories' => GeneralRequest::categories(),
        ]);
    }

    public function show(GeneralRequest $generalRequest) {
        $generalRequest->load('employee.user', 'statusLogs.user');
        return view('admin.general_requests.show', ['req' => $generalRequest]);
    }

    public function updateStatus(Request $request, GeneralRequest $generalRequest) {
        $data = $request->validate([
            'status'  => ['required', Rule::in(array_keys(GeneralRequest::statusLabels()))],
            'remarks' => 'nullable|string|max:1000',
        ]);

        // A fulfilled request is final — no further status changes.
        if ($generalRequest->status === 'fulfilled') {
            return back()->with('error', 'This request is fulfilled and cannot be updated.');
        }

        $generalRequest->update(['status' => $data['status']]);
        $generalRequest->statusLogs()->create([
            'user_id' => auth()->id(),
            'status'  => $data['status'],
            'remarks' => $data['remarks'] ?? null,
        ]);

        return back()->with('success', 'Request status updated.');
    }
}
