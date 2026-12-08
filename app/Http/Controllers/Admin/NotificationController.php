<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssetRequestMessage;
use App\Services\AdminNotificationFeed;
use Illuminate\Support\Facades\DB;

/** Admin header bell: list (polled), open one item, mark all read. */
class NotificationController extends Controller {

    public function __construct(protected AdminNotificationFeed $feed) {}

    public function index() {
        $items = $this->feed->items(auth()->id());

        return response()->json([
            'unread' => $items->where('unread', true)->count(),
            'chat'   => $items->where('type', 'chat')->count(),
            'items'  => $items->take(AdminNotificationFeed::LIMIT)->map(fn ($i) => $i + [
                'url' => route('admin.notifications.open', [$i['type'], $i['id']]),
            ])->values(),
        ]);
    }

    /** Mark the clicked notification read and go straight to that record. */
    public function open(string $type, int $id) {
        $url = $this->feed->url($type, $id);
        abort_unless($url, 404);

        if ($type !== 'chat') {   // chat is marked read when the request page opens
            DB::table('admin_notification_reads')->insertOrIgnore([
                'user_id' => auth()->id(), 'type' => $type, 'ref_id' => $id, 'read_at' => now(),
            ]);
        }
        return redirect($url);
    }

    public function readAll() {
        $rows = $this->feed->items(auth()->id())->where('unread', true)->where('type', '!=', 'chat')
            ->map(fn ($i) => ['user_id' => auth()->id(), 'type' => $i['type'], 'ref_id' => $i['id'], 'read_at' => now()])
            ->values()->all();
        if ($rows) DB::table('admin_notification_reads')->insertOrIgnore($rows);
        AssetRequestMessage::unreadByAdmin()->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
