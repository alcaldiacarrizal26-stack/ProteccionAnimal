<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BrandedEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $subject,
        public string $title,
        public string $greeting,
        public array $paragraphs = [],
        public array $details = [],
        public ?string $actionText = null,
        public ?string $actionUrl = null,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject)
            ->view('emails.branded-notification', [
                'title' => $this->title,
                'greeting' => $this->greeting,
                'paragraphs' => $this->paragraphs,
                'details' => $this->details,
                'actionText' => $this->actionText,
                'actionUrl' => $this->actionUrl,
                'recipient' => $notifiable,
            ]);
    }
}
