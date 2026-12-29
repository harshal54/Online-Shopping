<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $otpCode,
    ) {}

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
        return (new MailMessage)
            ->subject("{$this->otpCode} is your ShoeStore verification OTP")
            ->greeting("Hello {$this->recipientName},")
            ->line('Thank you for registering at **ShoeStore**! Please use the following 4-digit One-Time Password (OTP) to verify your email address and complete your account creation:')
            ->line("# **{$this->otpCode}**")
            ->line('This OTP is valid for 10 minutes. Do not share this code with anyone.')
            ->line('If you did not request this registration, you can safely ignore this email.')
            ->view('emails.otp-verification', [
                'recipientName' => $this->recipientName,
                'otpCode' => $this->otpCode,
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'name' => $this->recipientName,
            'otp' => $this->otpCode,
        ];
    }
}
