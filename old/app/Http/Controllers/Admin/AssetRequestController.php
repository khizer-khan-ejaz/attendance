<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AssetRequest, AssetRequestMessage};
use Illuminate\Http\Request;

/** Admin: review employee asset requests, change status and reply in the chat. */
class AssetRequestController extends Controller {

    public function index(Request $request) {
        $status = $request->status ?: 'pending';
        $type   = $request->type;

        // Counts per status (respecting the type filter) for the filter pills.
        $base   = AssetRequest::query()->when($type, fn ($q) => $q->where('type', $type));
        $counts = (clone $base)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status')->all();
        $counts['all'] = array_sum($counts);

        $query = AssetRequest::with('employee.user', 'asset')
            ->withCount(['messages', 'messages as unread_count' => fn ($q) => $q->unreadByAdmin()])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status));

        return view('admin.assets.requests', [
            'requests' => $query->latest()->paginate(20)->withQueryString(),
            'status'   => $status,
            'type'     => $type,
            'counts'   => $counts,
        ]);
    }

    public function show(AssetRequest $assetRequest) {
        // Opening the request marks the employee's chat messages as read.
        AssetRequestMessage::where('asset_request_id', $assetRequest->id)->unreadByAdmin()->update(['read_at' => now()]);

        $assetRequest->load('employee.user', 'asset', 'messages.user', 'statusLogs.user');
        return view('admin.assets.request_show', ['req' => $assetRequest]);
    }

    public function updateStatus(Request $request, AssetRequest $assetRequest) {
        $data = $request->validate([
            'status'  => 'required|in:pending,rejected,cancelled,wip,approved,resolved,closed',
            'remarks' => 'nullable|string|max:1000',
        ]);

        // A closed request is final — no further status changes.
        if ($assetRequest->status === 'closed') {
            return back()->with('error', 'This request is closed and cannot be updated.');
        }

        $assetRequest->update(['status' => $data['status']]);

        // Keep an audit trail for the right-side update history (chat is left for conversation only).
        $assetRequest->statusLogs()->create([
            'user_id' => auth()->id(),
            'status'  => $data['status'],
            'remarks' => $data['remarks'] ?? null,
        ]);

        return back()->with('success', 'Request status updated.');
    }

    /**
     * Polled by the admin layout every 30s: unread employee chat messages, newest first,
     * so the sidebar badge and the "new message" toast stay current without a reload.
     */
    public function unread() {
        $q = AssetRequestMessage::unreadByAdmin();

        return response()->json([
            'count'  => (clone $q)->count(),
            'latest' => (clone $q)->with('user')->latest('id')->take(5)->get()->map(fn ($m) => [
                'id'      => $m->id,
                'from'    => $m->user->name ?? 'Employee',
                'message' => \Illuminate\Support\Str::limit($m->message, 80),
                'url'     => route('admin.asset-requests.show', $m->asset_request_id),
            ]),
        ]);
    }

    /** Live chat feed: messages after ?after=id, as JSON. Marks the employee's messages read. */
    public function messages(Request $request, AssetRequest $assetRequest) {
        AssetRequestMessage::where('asset_request_id', $assetRequest->id)->unreadByAdmin()->update(['read_at' => now()]);

        return response()->json(
            $assetRequest->messages()->with('user')
                ->where('id', '>', (int) $request->query('after', 0))
                ->orderBy('id')->get()
                ->map(fn ($m) => $this->messageJson($m))
        );
    }

    public function message(Request $request, AssetRequest $assetRequest) {
        if ($assetRequest->status === 'closed') {
            $error = 'This request is closed — chat is disabled.';
            return $request->expectsJson() ? response()->json(['error' => $error], 422) : back()->with('error', $error);
        }
        $data = $request->validate(['message' => 'required|string|max:1000']);
        $m = $assetRequest->messages()->create([
            'user_id' => auth()->id(),
            'message' => $data['message'],
        ]);
        return $request->expectsJson() ? response()->json($this->messageJson($m->load('user'))) : back();
    }

    private function messageJson(AssetRequestMessage $m): array {
        return [
            'id'      => $m->id,
            'mine'    => $m->user_id === auth()->id(),
            'name'    => $m->user->name ?? 'User',
            'time'    => $m->created_at->format('d M, h:i A'),
            'message' => $m->message,
        ];
    }
}
