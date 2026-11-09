<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class PasswordChangedNotification extends Notification
{
    use Queueable;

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
