@extends('emails.layout', [
    'subject' => 'Order #' . $order->order_number . ' Status Update: ' . ucfirst($order->order_status) . ' — ShoeStore',
    'badgeText' => 'Order ' . ucfirst($order->order_status),
    'badgeBg' => match($order->order_status) {
        'delivered' => '#10b981',
        'shipped' => '#2563eb',
        'cancelled' => '#dc2626',
        default => '#f59e0b',
    },
    'accentColor' => '#ef233c',
])

@section('content')
    @php
        $statusLabel = ucfirst($order->order_status);
        $statusMessage = match($order->order_status) {
            'confirmed' => 'Your order has been confirmed and is being queued for packing.',
            'processing' => 'Our warehouse team is carefully inspecting and packing your footwear.',
            'shipped' => 'Great news! Your order is on the way to your delivery address.',
            'delivered' => 'Your order has been delivered! We hope you love your new footwear.',
            'cancelled' => 'Your order has been cancelled. If you paid online, any applicable refund will be processed shortly.',
            default => 'The status of your order has been updated.',
        };
    @endphp

    <div style="text-align: center; margin-bottom: 26px;">
        <h1 style="margin: 0 0 10px 0; font-size: 22px; font-weight: 800; color: #0f172a;">
            Order #{{ $order->order_number }} is Now {{ $statusLabel }}
        </h1>
        <p style="margin: 0; font-size: 14px; color: #475569; line-height: 1.6;">
            Hello <strong style="color: #0f172a;">{{ $order->shipping_name }}</strong>, {{ $statusMessage }}
        </p>
    </div>

    <!-- Status Summary Box -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; margin-bottom: 24px;">
        <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748b;">Order Number</td>
            <td align="right" style="padding: 6px 0; font-size: 14px; font-weight: 800; color: #0f172a;">#{{ $order->order_number }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748b;">Current Order Status</td>
            <td align="right" style="padding: 6px 0;">
                <span style="display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 11px; font-weight: 800; text-transform: uppercase; background-color: #0f172a; color: #ffffff;">
                    {{ $statusLabel }}
                </span>
            </td>
        </tr>
        <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748b;">Payment Status</td>
            <td align="right" style="padding: 6px 0; font-size: 13px; font-weight: 800; color: {{ $order->payment_status === 'paid' ? '#047857' : '#b45309' }};">
                {{ ucfirst($order->payment_status) }}
            </td>
        </tr>
        <tr>
            <td style="padding: 6px 0; font-size: 13px; color: #64748b;">Order Total</td>
            <td align="right" style="padding: 6px 0; font-size: 16px; font-weight: 900; color: #ef233c;">₹{{ number_format((float) $order->total_amount, 2) }}</td>
        </tr>
    </table>

    <div style="text-align: center;">
        <a href="{{ route('orders.show', $order->order_number) }}"
           style="display: inline-block; background-color: #ef233c; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 800; padding: 14px 32px; border-radius: 12px;">
            View Full Order Details →
        </a>
    </div>
@endsection

