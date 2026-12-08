<?php
namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * The label → value rows that describe a leave / WFH / OD / correction request —
 * the same fields as the request popup on the Approvals page. Used in emails.
 */
class RequestDetails {

    public const TITLES = ['leave' => 'Leave', 'wfh' => 'WFH', 'od' => 'On-Duty', 'correction' => 'Correction'];

    /** @return array<string, string> */
    public static function build(string $type, Model $m): array {
        $d   = fn ($v) => $v ? Carbon::parse($v)->format('d M Y') : '—';
        $t   = fn ($v) => $v ? Carbon::parse($v)->format('h:i A') : '—';
        $emp = $m->employee;

        $rows = ['Employee' => trim(($emp?->user?->name ?? '') . ($emp ? ' (' . $emp->employee_id . ')' : '')) ?: '—'];

        $rows += match ($type) {
            'leave' => [
                'Leave Type' => $m->leaveType->name ?? ucfirst((string) $m->leave_type),
                'From'       => $d($m->from_date),
                'To'         => $d($m->to_date),
                'Total Days' => (string) $m->total_days,
                'Reason'     => $m->reason ?: '—',
            ],
            'wfh', 'od' => [
                'Type'     => ucwords(str_replace('_', ' ', (string) $m->type)),
                'From'     => $d($m->from_date),
                'To'       => $d($m->to_date),
                'Location' => $m->location ?: '—',
                'Reason'   => $m->reason ?: '—',
            ],
            default => [
                'Correction Type'     => ucwords(str_replace('_', ' ', (string) $m->correction_type)),
                'Attendance Date'     => $d($m->attendance_date),
                'Requested Check In'  => $t($m->requested_check_in),
                'Requested Check Out' => $t($m->requested_check_out),
                'Reason'              => $m->reason ?: '—',
                'Remarks'             => $m->remarks ?: '—',
            ],
        };

        $rows['Status']    = method_exists($m, 'statusLabel') ? $m->statusLabel() : ucwords(str_replace('_', ' ', (string) $m->status));
        $rows['Submitted'] = $m->created_at ? $m->created_at->format('d M Y, h:i A') : '—';

        return $rows;
    }

    /** Extra data for NotificationService::notify(): the popup title + rows. */
    public static function mailData(string $type, Model $m): array {
        return [
            'details_title' => (self::TITLES[$type] ?? ucfirst($type)) . ' · ' . ($m->employee?->user?->name ?? ''),
            'details'       => self::build($type, $m),
            // Work type from the employee's geo-radius check: on = office, off = client side.
            'location'      => $m->employee ? ($m->employee->geo_radius_check ? 'Office' : 'Client Side') : '',
        ];
    }
}
