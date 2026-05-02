<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;

class CustomerResetPasswordNotification extends ResetPassword
{
    use Queueable;

    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);

        return (new MailMessage)
            ->subject('Reinitialisation du mot de passe client')
            ->greeting('Bonjour,')
            ->line('Vous recevez cet email car une demande de reinitialisation du mot de passe a ete effectuee pour votre compte client.')
            ->action('Reinitialiser le mot de passe', $url)
            ->line('Si vous n\'etes pas a l\'origine de cette demande, aucune action supplementaire n\'est necessaire.');
    }

    protected function resetUrl($notifiable): string
    {
        $baseUrl = rtrim((string) config('app.customer_reset_password_url', config('app.url').'/reset-password/customer'), '/');

        return $baseUrl.'?token='.$this->token.'&email='.urlencode($notifiable->getEmailForPasswordReset());
    }
}
