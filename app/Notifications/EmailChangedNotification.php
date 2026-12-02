<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $newEmail)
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
            ->subject('Aviso de cambio de correo - Protección Animal Carrizal')
            ->view('emails.branded-notification', [
                'title' => 'Aviso de seguridad',
                'greeting' => 'Hola,',
                'paragraphs' => [
                    'Se solicitó cambiar el correo electrónico de tu cuenta de Protección Animal Carrizal.',
                    'Si no realizaste este cambio, contacta inmediatamente al soporte de la plataforma.',
                ],
                'details' => ['Nuevo correo registrado' => $this->newEmail],
                'actionText' => null,
                'actionUrl' => null,
                'recipient' => $notifiable,
            ]);
    }
}
