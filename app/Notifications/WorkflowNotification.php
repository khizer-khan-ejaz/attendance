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
        // Template placeholders only take scalar values; the details table is passed separately.
        $scalars  = array_filter($this->data, 'is_scalar');
        $rendered = app(NotificationService::class)->renderEmail($this->key, $scalars);

        return (new MailMessage)
            ->subject($rendered['subject'])
            ->view('emails.workflow', [
                'name'         => $notifiable->name ?? '',
                'body'         => $rendered['body'],
                'details'      => $this->data['details'] ?? [],
                'detailsTitle' => $this->data['details_title'] ?? null,
                'url'          => method_exists($notifiable, 'homeRoute') ? route($notifiable->homeRoute()) : url('/'),
            ]);
    }

    public function toArray($notifiable): array {
        return array_merge(['key' => $this->key], $this->data);
    }
}
