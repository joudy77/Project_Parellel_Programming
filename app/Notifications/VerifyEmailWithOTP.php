<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyEmailWithOTP extends Notification
{
    use Queueable;
    protected $otp;
    /**
     * Create a new notification instance.
     */
    public function __construct($otp)
    {
        //
            $this->otp = $otp;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $locale = app()->getLocale();

        if ($locale === 'ar') {
            return (new MailMessage)
                ->subject('رمز التحقق من البريد الإلكتروني')
                ->greeting('مرحباً!')
                ->line('رمز التحقق الخاص بك هو:')
                ->line($this->otp)
                ->line('هذا الرمز صالح لمدة 10 دقائق.')
                ->salutation('شكراً لاستخدامك تطبيقنا!');
        }

        return (new MailMessage)
            ->subject('Email Verification Code')
            ->greeting('Hello!')
            ->line('Your verification code is:')
            ->line($this->otp)
            ->line('This code is valid for 10 minutes.')
            ->salutation('Thank you for using our application!');
    
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
