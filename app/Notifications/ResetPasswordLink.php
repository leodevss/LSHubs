<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordLink extends Notification
{
    use Queueable;

    public function __construct(private readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Redefinir sua senha -- LSHubs')
            ->line('Recebemos um pedido pra redefinir sua senha.')
            ->action('Redefinir senha', $this->url)
            ->line('Esse link expira em 60 minutos.')
            ->line('Se você não pediu isso, pode ignorar esse e-mail -- sua senha continua a mesma.');
    }
}
