<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $expiresIn = (int) config('auth.passwords.users.expire', 60);

        return (new MailMessage())
            ->subject('Redefina sua senha — SOS Trabalho')
            ->greeting('Olá!')
            ->line('Recebemos uma solicitação para redefinir a senha da sua conta SOS Trabalho.')
            ->action('Criar nova senha', $url)
            ->line("Por segurança, este link expira em {$expiresIn} minutos e pode ser usado uma única vez.")
            ->line('Se você não solicitou a alteração, ignore esta mensagem. Sua senha continuará a mesma.');
    }
}
