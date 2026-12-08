<?php
namespace App\Notifications;

use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkflowNotification extends Notification {
    use Queueable;

    public function __construct(protected string $key, protected array $data = []) {}

    public function via($notifiable): array {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage {
        $rendered = app(NotificationService::class)->renderEmail($this->key, $this->data);

        return (new MailMessage)
            ->subject($rendered['subject'])
            ->greeting('Dear ' . ($notifiable->name ?? ''))
            ->line(strip_tags($rendered['body']))
            ->action('Open Skyper Attendance', method_exists($notifiable, 'homeRoute') ? route($notifiable->homeRoute()) : url('/'))
            ->line('Thank you for using Skyper Attendance.');
    }

    public function toArray($notifiable): array {
        return array_merge(['key' => $this->key], $this->data);
    }
}
