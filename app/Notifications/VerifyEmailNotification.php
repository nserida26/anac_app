<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;

class VerifyEmailNotification extends Notification
{
    use Queueable;

    /** @var bool */
    protected $inscription;

    /**
     * @param  bool  $inscription  Vrai si le titulaire vient de créer lui-même son compte ;
     *                             sinon le texte ne suppose pas qu'il s'est inscrit.
     */
    public function __construct(bool $inscription = false)
    {
        $this->inscription = $inscription;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject(__('register.verify_email_subject'))
            ->greeting(__('register.verify_email_greeting', ['name' => $notifiable->name ?? $notifiable->email]))
            ->line(__($this->inscription ? 'register.verify_email_intro' : 'register.verify_email_intro_compte'))
            ->action(__('register.verify_email_button'), $verificationUrl)
            ->line(__('register.verify_email_expire'))
            ->line(__($this->inscription ? 'register.verify_email_ignore' : 'register.verify_email_ignore_compte'))
            ->salutation(__('register.verify_email_salutation'));
    }

    /**
     * Get the verification URL for the given notifiable.
     */
    protected function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes((int) config('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray($notifiable): array
    {
        return [];
    }
}
