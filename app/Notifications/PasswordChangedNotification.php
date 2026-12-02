<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Cambio de contraseña - Protección Animal Carrizal')
            ->view('emails.branded-notification', [
                'title' => 'Tu contraseña fue actualizada',
                'greeting' => 'Hola, '.($notifiable->nombre ?? ''),
                'paragraphs' => [
                    'La contraseña de tu cuenta se cambió correctamente.',
                    'Si no realizaste este cambio, contacta inmediatamente a la Dirección de Protección Animal.',
                ],
                'details' => [],
                'actionText' => null,
                'actionUrl' => null,
                'recipient' => $notifiable,
            ]);
    }
}
