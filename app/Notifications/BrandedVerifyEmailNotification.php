<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;

class BrandedVerifyEmailNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())]
        );

        return (new MailMessage)
            ->subject('Confirma tu correo - Protección Animal Carrizal')
            ->view('emails.branded-notification', [
                'title' => 'Confirma tu correo electrónico',
                'greeting' => 'Hola '.($notifiable->nombre ?? '¡bienvenido/a!'),
                'paragraphs' => [
                    'Gracias por registrarte en la plataforma de la Dirección de Protección Animal de la Alcaldía de Carrizal.',
                    'Confirma tu correo electrónico para activar tu cuenta. Por seguridad, el enlace tiene un tiempo de vigencia limitado.',
                ],
                'details' => [],
                'actionText' => 'Verificar mi correo',
                'actionUrl' => $url,
                'recipient' => $notifiable,
            ]);
    }
}
