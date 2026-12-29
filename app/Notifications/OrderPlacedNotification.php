<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification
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

        $paymentMethod = $this->order->payment?->payment_method === 'cod'
            ? 'Cash on Delivery (COD)'
            : 'Razorpay Online Payment';

        return (new MailMessage)
            ->subject("Order Confirmed: #{$this->order->order_number} — ShoeStore")
            ->greeting("Hello {$this->order->shipping_name},")
            ->line("Thank you for shopping at ShoeStore! Your order **#{$this->order->order_number}** has been received.")
            ->line('**Order Total:** ₹'.number_format((float) $this->order->total_amount, 2))
            ->line("**Payment Method:** {$paymentMethod}")
            ->line("**Delivery Address:** {$this->order->shipping_address}, {$this->order->shipping_city}, {$this->order->shipping_state} - {$this->order->shipping_pincode}")
            ->action('Track Your Order', route('orders.show', $this->order->order_number))
            ->line('We will notify you as soon as your shoes or slippers are shipped!')
            ->view('emails.order-placed', [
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
            'total_amount' => (float) $this->order->total_amount,
            'order_status' => $this->order->order_status,
        ];
    }
}
