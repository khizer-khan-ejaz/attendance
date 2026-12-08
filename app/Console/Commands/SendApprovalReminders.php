<?php
namespace App\Console\Commands;

use App\Models\{AttendanceCorrection, Leave, OdRequest, WfhRequest};
use App\Services\NotificationService;
use Illuminate\Console\Command;

/** Module 16 - Escalation Reminders: nudge approvers about requests pending too long. */
class SendApprovalReminders extends Command {
    protected $signature = 'approvals:send-reminders';
    protected $description = 'Send reminder notifications for approval requests pending beyond 24 hours';

    protected const MODELS = [
        'leave' => Leave::class, 'wfh' => WfhRequest::class,
        'od' => OdRequest::class, 'correction' => AttendanceCorrection::class,
    ];

    public function handle(NotificationService $notifications) {
        $count = 0;
        foreach (self::MODELS as $type => $modelClass) {
            $stale = $modelClass::whereNotIn('status', ['approved', 'rejected', 'cancelled'])
                ->where('updated_at', '<=', now()->subDay())
                ->with('employee.manager.user', 'employee.user')
                ->get();

            foreach ($stale as $item) {
                $approver = $item->employee->manager?->user;
                if ($approver) {
                    $notifications->notify($approver, 'approval_pending', ['type' => $type, 'employee' => $item->employee->user->name] + \App\Support\RequestDetails::mailData($type, $item));
                    $count++;
                }
            }
        }
        $this->info("Sent {$count} approval reminder notifications.");
    }
}
