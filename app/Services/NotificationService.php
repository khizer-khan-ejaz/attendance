<?php
namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\IntegrationSetting;
use App\Models\SmsTemplate;
use App\Models\User;
use App\Services\Gateways\LogSmsGateway;
use App\Services\Gateways\LogWhatsAppGateway;
use App\Services\Gateways\SmsGatewayInterface;
use App\Services\Gateways\TwilioSmsGateway;
use App\Services\Gateways\WhatsAppGatewayInterface;
use App\Services\Gateways\MetaWhatsAppGateway;
use App\Notifications\WorkflowNotification;
use Illuminate\Support\Str;

/**
 * Module 14 - Notification Engine.
 * Fans a single logical event out across Email, in-app (database), SMS and WhatsApp,
 * honouring whichever channels are enabled in integration_settings.
 */
class NotificationService {

    public function notify(User $user, string $key, array $data = []): void {
        // Email + in-app (always attempted; mail silently no-ops if MAIL_MAILER=log and that's fine for dev)
        $user->notify(new WorkflowNotification($key, $data));

        $phone = $user->phone ?? $user->employee?->phone;
        if (!$phone) {
            return;
        }

        if ($this->channelEnabled('sms_gateway')) {
            $this->smsGateway()->send($phone, $this->renderSms($key, $data));
        }
        if ($this->channelEnabled('whatsapp')) {
            $this->whatsAppGateway()->send($phone, $this->renderSms($key, $data));
        }
    }

    protected function channelEnabled(string $key): bool {
        return (bool) (IntegrationSetting::get($key)?->is_enabled ?? false);
    }

    public function renderSms(string $key, array $data): string {
        $template = SmsTemplate::where('key', $key)->where('is_active', true)->first();
        $message = $template->message ?? $this->defaultMessage($key);
        return $this->interpolate($message, $data);
    }

    public function renderEmail(string $key, array $data): array {
        $template = EmailTemplate::where('key', $key)->where('is_active', true)->first();
        if (isset($data['type'])) $data['type'] = $this->typeLabel((string) $data['type']);
        $default = $key === 'approval_pending' ? '{type} Approval Request for {employee} ({location})' : Str::headline($key);
        return [
            'subject' => $this->interpolate($template->subject ?? $default, $data),
            'body'    => $this->interpolate($template->body_html ?? '<p>' . $this->defaultMessage($key) . '</p>', $data),
        ];
    }

    /** Request type as shown in mail text: leave → Leave, wfh → WFH, od → On Duty. */
    protected function typeLabel(string $type): string {
        return ['wfh' => 'WFH', 'od' => 'On Duty', 'on duty' => 'On Duty', 'correction' => 'Attendance Correction'][strtolower($type)]
            ?? ucwords($type);
    }

    protected function interpolate(string $text, array $data): string {
        foreach ($data as $k => $v) {
            $text = str_replace('{' . $k . '}', (string) $v, $text);
        }
        return $text;
    }

    protected function defaultMessage(string $key): string {
        return match ($key) {
            'leave_approved'       => 'Your leave request from {from_date} to {to_date} has been approved.',
            'leave_rejected'       => 'Your leave request from {from_date} to {to_date} has been rejected.',
            'leave_manager_approved'      => 'Your leave request has been approved by your manager and is awaiting HR approval.',
            'wfh_approved'         => 'Your WFH request has been approved.',
            'wfh_rejected'         => 'Your WFH request has been rejected.',
            'wfh_manager_approved'        => 'Your WFH request has been approved by your manager and is awaiting HR approval.',
            'od_approved'          => 'Your On-Duty request has been approved.',
            'od_rejected'          => 'Your On-Duty request has been rejected.',
            'od_manager_approved'         => 'Your On-Duty request has been approved by your manager and is awaiting HR approval.',
            'correction_approved'  => 'Your attendance correction has been approved and payroll synced.',
            'correction_rejected'  => 'Your attendance correction request has been rejected.',
            'correction_manager_approved' => 'Your attendance correction has been approved by your manager and is awaiting HR approval.',
            'late_check_in'        => 'You checked in late today at {time}.',
            'missed_punch'         => 'You missed your punch on {date}. Please raise a correction request.',
            'attendance_locked'    => 'Attendance for {month} has been locked for payroll.',
            'approval_pending'     => 'A new {type} request from {employee} is awaiting your approval.',
            default                => 'You have a new notification.',
        };
    }

    protected function smsGateway(): SmsGatewayInterface {
        $config = IntegrationSetting::get('sms_gateway')?->config ?? [];
        if (!empty($config['sid']) && !empty($config['token']) && !empty($config['from'])) {
            return new TwilioSmsGateway($config['sid'], $config['token'], $config['from']);
        }
        return new LogSmsGateway();
    }

    protected function whatsAppGateway(): WhatsAppGatewayInterface {
        $config = IntegrationSetting::get('whatsapp')?->config ?? [];
        if (!empty($config['token']) && !empty($config['phone_id'])) {
            return new MetaWhatsAppGateway($config['token'], $config['phone_id']);
        }
        return new LogWhatsAppGateway();
    }
}
