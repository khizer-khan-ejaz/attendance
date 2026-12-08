<?php
namespace App\Services;

use App\Models\{AssetRequest, AssetRequestMessage, AttendanceCorrection, GeneralRequest, Leave, OdRequest, WfhRequest};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Everything the admin header bell shows, newest first:
 * chat messages, new asset (system) requests, general requests, and
 * leave / WFH / OD / correction requests awaiting approval.
 *
 * Chat messages are unread until the request is opened (asset_request_messages.read_at);
 * every other item is unread until the admin clicks it (admin_notification_reads).
 */
class AdminNotificationFeed {
    public const DAYS = 30;   // how far back the bell looks
    public const LIMIT = 30;  // items listed in the dropdown

    /** @return Collection<int, array{key:string,type:string,id:int,title:string,body:string,time:string,ts:int,unread:bool,icon:string}> */
    public function items(int $userId): Collection {
        $since = now()->subDays(self::DAYS);
        $read = DB::table('admin_notification_reads')->where('user_id', $userId)
            ->get(['type', 'ref_id'])->map(fn ($r) => $r->type . '-' . $r->ref_id)->flip();

        $items = collect();

        // Employee chat messages on asset requests (unread ones only).
        foreach (AssetRequestMessage::unreadByAdmin()->with('user')->latest('id')->take(self::LIMIT)->get() as $m) {
            $items->push($this->item('chat', $m->id, 'fa-comment-dots', 'New message from ' . ($m->user->name ?? 'Employee'),
                Str::limit($m->message, 80), $m->created_at, true));
        }

        $requests = [
            // type      => [query, icon, title, body]
            'asset'      => [AssetRequest::where('status', 'pending'), 'fa-laptop', 'System request',
                             fn ($r) => ucfirst($r->type) . ($r->title ? ' — ' . $r->title : '')],
            'general'    => [GeneralRequest::where('status', 'pending'), 'fa-clipboard-list', 'General request',
                             fn ($r) => GeneralRequest::categories()[$r->category] ?? ucfirst((string) $r->category)],
            'leave'      => [Leave::whereIn('status', ['pending', 'manager_approved']), 'fa-plane-departure', 'Leave request',
                             fn ($r) => $r->from_date->format('d M') . ' – ' . $r->to_date->format('d M')],
            'wfh'        => [WfhRequest::whereIn('status', ['pending', 'manager_approved']), 'fa-house-laptop', 'WFH request',
                             fn ($r) => $r->from_date?->format('d M') . ($r->to_date ? ' – ' . $r->to_date->format('d M') : '')],
            'od'         => [OdRequest::whereIn('status', ['pending', 'manager_approved']), 'fa-briefcase', 'On-Duty request',
                             fn ($r) => $r->from_date?->format('d M') . ($r->to_date ? ' – ' . $r->to_date->format('d M') : '')],
            'correction' => [AttendanceCorrection::whereIn('status', ['pending', 'manager_approved']), 'fa-clock-rotate-left', 'Attendance correction',
                             fn ($r) => \Carbon\Carbon::parse($r->attendance_date)->format('d M Y')],
        ];

        foreach ($requests as $type => [$query, $icon, $label, $body]) {
            foreach ($query->where('created_at', '>=', $since)->with('employee.user')->latest()->take(self::LIMIT)->get() as $r) {
                $items->push($this->item($type, $r->id, $icon, $label . ' · ' . ($r->employee->user->name ?? 'Employee'),
                    (string) $body($r), $r->created_at, !isset($read[$type . '-' . $r->id])));
            }
        }

        return $items->sortByDesc('ts')->values();
    }

    /** Where clicking a notification goes — the exact record. */
    public function url(string $type, int $id): ?string {
        return match ($type) {
            'chat'    => ($m = AssetRequestMessage::find($id)) ? route('admin.asset-requests.show', $m->asset_request_id) : null,
            'asset'   => route('admin.asset-requests.show', $id),
            'general' => route('admin.general-requests.show', $id),
            'leave', 'wfh', 'od', 'correction'
                      => route('admin.approvals', ['type' => $type, 'status' => 'all']) . '#open=' . $type . '-' . $id,
            default   => null,
        };
    }

    private function item(string $type, int $id, string $icon, string $title, string $body, $at, bool $unread): array {
        return [
            'key'    => $type . '-' . $id,
            'type'   => $type,
            'id'     => $id,
            'icon'   => $icon,
            'title'  => $title,
            'body'   => $body,
            'time'   => $at?->diffForHumans() ?? '',
            'ts'     => $at?->timestamp ?? 0,
            'unread' => $unread,
        ];
    }
}
