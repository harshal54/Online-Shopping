@extends('emails.layout', [
    'subject' => 'Order Confirmed: #' . $order->order_number . ' — ShoeStore',
    'badgeText' => 'Order Confirmed',
    'badgeBg' => '#10b981',
    'accentColor' => '#ef233c',
])

@section('content')
    @php
        $paymentMethodLabel = $order->payment?->payment_method === 'cod'
            ? 'Cash on Delivery (COD)'
            : 'Razorpay Online Payment';
    @endphp

    <!-- Greeting & Order Number Banner -->
    <div style="text-align: center; margin-bottom: 28px;">
        <h1 style="margin: 0 0 8px 0; font-size: 23px; font-weight: 800; color: #0f172a;">
            Thank You for Your Order, {{ $order->shipping_name }}!
        </h1>
        <p style="margin: 0 0 16px 0; font-size: 14px; color: #475569; line-height: 1.6;">
            We've received your order and our team is preparing your footwear for dispatch.
        </p>
        <div style="display: inline-block; background-color: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 18px; font-size: 13px; color: #334155;">
            Order Number: <strong style="color: #ef233c; font-weight: 900;">#{{ $order->order_number }}</strong>
            <span style="color: #cbd5e1; margin: 0 8px;">|</span>
            <span>{{ ($order->placed_at ?? $order->created_at)?->format('d M Y, h:i A') }}</span>
        </div>
    </div>

    <!-- Order Progress Steps -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 28px; background-color: #f8fafc; border-radius: 12px; padding: 16px 12px; border: 1px solid #e2e8f0;">
        <tr>
            <td align="center" width="25%" style="font-size: 11px; font-weight: 800; color: #10b981;">
                <div style="width: 24px; height: 24px; line-height: 24px; border-radius: 50%; background-color: #10b981; color: #ffffff; margin: 0 auto 6px auto;">✓</div>
                Confirmed
            </td>
            <td align="center" width="25%" style="font-size: 11px; font-weight: 700; color: #64748b;">
                <div style="width: 24px; height: 24px; line-height: 24px; border-radius: 50%; background-color: #e2e8f0; color: #475569; margin: 0 auto 6px auto;">2</div>
                Processing
            </td>
            <td align="center" width="25%" style="font-size: 11px; font-weight: 700; color: #64748b;">
                <div style="width: 24px; height: 24px; line-height: 24px; border-radius: 50%; background-color: #e2e8f0; color: #475569; margin: 0 auto 6px auto;">3</div>
                Shipped
            </td>
            <td align="center" width="25%" style="font-size: 11px; font-weight: 700; color: #64748b;">
                <div style="width: 24px; height: 24px; line-height: 24px; border-radius: 50%; background-color: #e2e8f0; color: #475569; margin: 0 auto 6px auto;">4</div>
                Delivered
            </td>
        </tr>
    </table>

    <!-- Ordered Items Table -->
    <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #64748b; margin-bottom: 10px;">
        Ordered Footwear ({{ $order->items->sum('quantity') }} {{ $order->items->sum('quantity') === 1 ? 'Item' : 'Items' }})
    </div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 24px;">
        <thead>
            <tr style="background-color: #0f172a; color: #ffffff;">
                <th align="left" style="padding: 12px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px;">Item</th>
                <th align="center" style="padding: 12px 10px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px;">Size</th>
                <th align="center" style="padding: 12px 10px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px;">Qty</th>
                <th align="right" style="padding: 12px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 14px; font-size: 13px; color: #0f172a;">
                        <div style="font-weight: 800; color: #0f172a;">{{ $item->product_name }}</div>
                        <div style="font-size: 11px; color: #64748b; margin-top: 2px;">₹{{ number_format((float) $item->price, 2) }} each</div>
                    </td>
                    <td align="center" style="padding: 14px 10px;">
                        <span style="display: inline-block; background-color: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 6px; padding: 3px 8px; font-size: 12px; font-weight: 800; color: #0f172a;">
                            {{ $item->size }}
                        </span>
                    </td>
                    <td align="center" style="padding: 14px 10px; font-size: 13px; font-weight: 700; color: #334155;">
                        × {{ $item->quantity }}
                    </td>
                    <td align="right" style="padding: 14px; font-size: 13px; font-weight: 800; color: #0f172a;">
                        ₹{{ number_format((float) $item->subtotal, 2) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Totals Box -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; margin-bottom: 24px;">
        <tr>
            <td style="padding: 4px 0; font-size: 13px; color: #475569;">Items Subtotal</td>
            <td align="right" style="padding: 4px 0; font-size: 13px; font-weight: 700; color: #0f172a;">₹{{ number_format((float) $order->subtotal, 2) }}</td>
        </tr>
        <tr>
            <td style="padding: 4px 0; font-size: 13px; color: #475569;">Delivery Charges</td>
            <td align="right" style="padding: 4px 0; font-size: 13px; font-weight: 700; color: {{ (float) $order->shipping_amount > 0 ? '#0f172a' : '#10b981' }};">
                {{ (float) $order->shipping_amount > 0 ? '₹' . number_format((float) $order->shipping_amount, 2) : 'FREE' }}
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding: 8px 0;"><div style="border-top: 1px dashed #cbd5e1;"></div></td>
        </tr>
        <tr>
            <td style="font-size: 16px; font-weight: 900; color: #0f172a;">Grand Total</td>
            <td align="right" style="font-size: 18px; font-weight: 900; color: #ef233c;">₹{{ number_format((float) $order->total_amount, 2) }}</td>
        </tr>
    </table>

    <!-- Shipping & Payment Details -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 28px;">
        <tr>
            <td width="50%" valign="top" style="padding-right: 8px;">
                <div style="background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px;">
                    <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #64748b; margin-bottom: 6px;">
                        Delivery Address
                    </div>
                    <div style="font-size: 13px; font-weight: 800; color: #0f172a;">{{ $order->shipping_name }}</div>
                    <div style="font-size: 12px; color: #475569; line-height: 1.5; margin-top: 4px;">
                        {{ $order->shipping_address }}<br>
                        {{ $order->shipping_city }}, {{ $order->shipping_state }} - {{ $order->shipping_pincode }}<br>
                        Phone: <strong>{{ $order->shipping_phone }}</strong>
                    </div>
                </div>
            </td>
            <td width="50%" valign="top" style="padding-left: 8px;">
                <div style="background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px;">
                    <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #64748b; margin-bottom: 6px;">
                        Payment Summary
                    </div>
                    <div style="font-size: 13px; font-weight: 800; color: #0f172a;">{{ $paymentMethodLabel }}</div>
                    <div style="font-size: 12px; color: #475569; line-height: 1.5; margin-top: 6px;">
                        Payment Status:
                        <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 800; text-transform: uppercase; background-color: {{ $order->payment_status === 'paid' ? '#dcfce7' : '#fef3c7' }}; color: {{ $order->payment_status === 'paid' ? '#166534' : '#92400e' }};">
                            {{ ucfirst($order->payment_status) }}
                        </span>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <!-- CTA Button -->
    <div style="text-align: center;">
        <a href="{{ route('orders.show', $order->order_number) }}"
           style="display: inline-block; background-color: #ef233c; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 800; padding: 14px 32px; border-radius: 12px; box-shadow: 0 4px 12px rgba(239, 35, 60, 0.25);">
            Track Your Order →
        </a>
    </div>
@endsection

