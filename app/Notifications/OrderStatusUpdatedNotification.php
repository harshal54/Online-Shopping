<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Order $order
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
        $this->order->loadMissing(['user', 'items', 'payment']);

        $statusLabel = ucfirst($this->order->order_status);

        return (new MailMessage)
            ->subject("Order #{$this->order->order_number} Status Update: {$statusLabel} — ShoeStore")
            ->greeting("Hello {$this->order->shipping_name},")
            ->line("The status of your ShoeStore order **#{$this->order->order_number}** has been updated to **{$statusLabel}**.")
            ->line('**Payment Status:** '.ucfirst($this->order->payment_status))
            ->action('View Order Status', route('orders.show', $this->order->order_number))
            ->line('Thank you for choosing ShoeStore!')
            ->view('emails.order-status-updated', [
                'order' => $this->order,
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'order_status' => $this->order->order_status,
            'payment_status' => $this->order->payment_status,
        ];
    }
}
