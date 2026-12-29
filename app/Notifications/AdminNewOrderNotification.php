<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminNewOrderNotification extends Notification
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
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }

        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification for Admin.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $this->order->loadMissing(['user', 'items', 'payment']);

        $customerName = $this->order->user?->name ?: $this->order->shipping_name;
        $customerEmail = $this->order->user?->email ?: 'N/A';
        $paymentMethod = $this->order->payment?->payment_method === 'cod'
            ? 'Cash on Delivery (COD)'
            : 'Razorpay Online';

        $shippingLocation = implode(', ', array_filter([
            $this->order->shipping_address,
            $this->order->shipping_city,
            $this->order->shipping_state,
            $this->order->shipping_pincode,
        ]));

        $mail = (new MailMessage)
            ->subject("New Order #{$this->order->order_number} from {$customerName} — ShoeStore Admin")
            ->greeting('Hello Admin,')
            ->line("A new order **#{$this->order->order_number}** has just been placed on **ShoeStore**.")
            ->line("**Customer:** {$customerName} ({$customerEmail} • {$this->order->shipping_phone})")
            ->line("**Shipping Address:** {$shippingLocation}")
            ->line('**Ordered Items:**');

        foreach ($this->order->items as $item) {
            $unitPrice = number_format((float) $item->price, 2);
            $lineSubtotal = number_format((float) $item->subtotal, 2);
            $mail->line("• **{$item->product_name}** — Size: **{$item->size}** × Qty: **{$item->quantity}** (₹{$unitPrice} each = **₹{$lineSubtotal}**)");
        }

        return $mail
            ->line('**Items Subtotal:** ₹'.number_format((float) $this->order->subtotal, 2))
            ->line('**Delivery Charges:** ₹'.number_format((float) $this->order->shipping_amount, 2))
            ->line('**Grand Total:** ₹'.number_format((float) $this->order->total_amount, 2))
            ->line("**Payment Method:** {$paymentMethod} (Status: ".ucfirst((string) $this->order->payment_status).')')
            ->action('View Order in Admin Panel', route('admin.orders.show', $this->order))
            ->line('Thank you for managing ShoeStore!')
            ->view('emails.admin-new-order', [
                'order' => $this->order,
            ]);
    }

    /**
     * Get the database / array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->order->loadMissing(['user', 'items', 'payment']);

        $customerName = $this->order->user?->name ?: $this->order->shipping_name;
        $paymentMethod = $this->order->payment?->payment_method === 'cod' ? 'COD' : 'Razorpay';
        $itemsSummary = $this->formatItemsSummary();
        $formattedTotal = '₹'.number_format((float) $this->order->total_amount, 0);

        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'customer_id' => $this->order->user_id,
            'customer_name' => $customerName,
            'customer_email' => $this->order->user?->email,
            'customer_phone' => $this->order->shipping_phone,
            'payment_method' => $this->order->payment?->payment_method ?? 'cod',
            'payment_status' => $this->order->payment_status,
            'order_status' => $this->order->order_status,
            'shipping_amount' => (float) $this->order->shipping_amount,
            'total_amount' => (float) $this->order->total_amount,
            'items_summary' => $itemsSummary,
            'items' => $this->order->items->map(fn ($item): array => [
                'product_name' => $item->product_name,
                'size' => $item->size,
                'quantity' => (int) $item->quantity,
                'subtotal' => (float) $item->subtotal,
            ])->all(),
            'message' => "{$customerName} ordered {$itemsSummary} ({$formattedTotal} • {$paymentMethod})",
            'url' => route('admin.orders.show', $this->order),
        ];
    }

    /**
     * Format a human-readable summary of the items ordered by the customer.
     */
    private function formatItemsSummary(): string
    {
        $parts = $this->order->items->map(function ($item): string {
            return "{$item->product_name} (Size {$item->size} × {$item->quantity})";
        })->all();

        return implode(', ', $parts);
    }
}
