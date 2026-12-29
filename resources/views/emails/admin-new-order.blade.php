@extends('emails.layout', [
    'subject' => 'New Order #' . $order->order_number . ' — ShoeStore Admin',
    'headerSubtitle' => 'Admin Order Notification Center',
    'badgeText' => 'New Customer Order Alert',
    'badgeBg' => '#2563eb',
    'accentColor' => '#2563eb',
])

@section('content')
    @php
        $customerName = $order->user?->name ?: $order->shipping_name;
        $customerEmail = $order->user?->email ?: 'N/A';
        $isCod = ($order->payment?->payment_method ?? 'cod') === 'cod';
        $paymentMethodLabel = $isCod ? 'Cash on Delivery (COD)' : 'Razorpay Online';
        $totalQty = $order->items->sum('quantity');
    @endphp

    <!-- Title & Quick Summary -->
    <div style="text-align: center; margin-bottom: 24px;">
        <h1 style="margin: 0 0 6px 0; font-size: 22px; font-weight: 900; color: #0f172a;">
            New Order #{{ $order->order_number }} Received!
        </h1>
        <p style="margin: 0; font-size: 14px; color: #475569;">
            Customer <strong style="color: #0f172a;">{{ $customerName }}</strong> just placed an order for <strong>{{ $totalQty }} {{ $totalQty === 1 ? 'item' : 'items' }}</strong>.
        </p>
    </div>

    <!-- Admin KPI Strip -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border: 1px solid #bfdbfe; border-radius: 14px; padding: 16px; margin-bottom: 24px;">
        <tr>
            <td align="center" width="33%" style="border-right: 1px solid #bfdbfe; padding: 4px 8px;">
                <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #1e40af;">Grand Total</div>
                <div style="font-size: 18px; font-weight: 900; color: #0f172a; margin-top: 3px;">₹{{ number_format((float) $order->total_amount, 2) }}</div>
            </td>
            <td align="center" width="34%" style="border-right: 1px solid #bfdbfe; padding: 4px 8px;">
                <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #1e40af;">Payment Method</div>
                <div style="font-size: 13px; font-weight: 900; color: {{ $isCod ? '#b45309' : '#047857' }}; margin-top: 5px;">
                    {{ $isCod ? 'CASH ON DELIVERY' : 'RAZORPAY ONLINE' }}
                </div>
            </td>
            <td align="center" width="33%" style="padding: 4px 8px;">
                <div style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #1e40af;">Delivery Charge</div>
                <div style="font-size: 15px; font-weight: 800; color: #0f172a; margin-top: 4px;">
                    {{ (float) $order->shipping_amount > 0 ? '₹' . number_format((float) $order->shipping_amount, 2) : 'FREE' }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Customer & Shipping Card -->
    <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; margin-bottom: 24px;">
        <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #2563eb; margin-bottom: 10px;">
            Customer &amp; Shipping Information
        </div>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size: 13px; color: #334155;">
            <tr>
                <td style="padding: 4px 0; width: 140px; color: #64748b; font-weight: 600;">Customer Name:</td>
                <td style="padding: 4px 0; font-weight: 800; color: #0f172a;">{{ $customerName }}</td>
            </tr>
            <tr>
                <td style="padding: 4px 0; color: #64748b; font-weight: 600;">Email Address:</td>
                <td style="padding: 4px 0; font-weight: 700; color: #0f172a;">{{ $customerEmail }}</td>
            </tr>
            <tr>
                <td style="padding: 4px 0; color: #64748b; font-weight: 600;">Phone Number:</td>
                <td style="padding: 4px 0; font-weight: 800; color: #0f172a;">{{ $order->shipping_phone }}</td>
            </tr>
            <tr>
                <td valign="top" style="padding: 4px 0; color: #64748b; font-weight: 600;">Shipping Address:</td>
                <td style="padding: 4px 0; font-weight: 700; color: #0f172a; line-height: 1.5;">
                    {{ $order->shipping_address }}, {{ $order->shipping_city }}, {{ $order->shipping_state }} - {{ $order->shipping_pincode }}
                </td>
            </tr>
        </table>
    </div>

    <!-- Ordered Items Breakdown Table -->
    <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #64748b; margin-bottom: 10px;">
        Ordered Items Breakdown
    </div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 24px;">
        <thead>
            <tr style="background-color: #0f172a; color: #ffffff;">
                <th align="left" style="padding: 12px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase;">Product</th>
                <th align="center" style="padding: 12px 10px; font-size: 11px; font-weight: 700; text-transform: uppercase;">Size</th>
                <th align="center" style="padding: 12px 10px; font-size: 11px; font-weight: 700; text-transform: uppercase;">Qty</th>
                <th align="right" style="padding: 12px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr style="border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 13px 14px; font-size: 13px;">
                        <div style="font-weight: 800; color: #0f172a;">{{ $item->product_name }}</div>
                        <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Unit Price: ₹{{ number_format((float) $item->price, 2) }}</div>
                    </td>
                    <td align="center" style="padding: 13px 10px;">
                        <span style="display: inline-block; background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; padding: 3px 9px; font-size: 12px; font-weight: 800; color: #1d4ed8;">
                            {{ $item->size }}
                        </span>
                    </td>
                    <td align="center" style="padding: 13px 10px; font-size: 13px; font-weight: 800; color: #0f172a;">
                        × {{ $item->quantity }}
                    </td>
                    <td align="right" style="padding: 13px 14px; font-size: 13px; font-weight: 800; color: #0f172a;">
                        ₹{{ number_format((float) $item->subtotal, 2) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Financial Summary -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 20px; margin-bottom: 28px;">
        <tr>
            <td style="padding: 4px 0; font-size: 13px; color: #475569;">Items Subtotal</td>
            <td align="right" style="padding: 4px 0; font-size: 13px; font-weight: 700; color: #0f172a;">₹{{ number_format((float) $order->subtotal, 2) }}</td>
        </tr>
        <tr>
            <td style="padding: 4px 0; font-size: 13px; color: #475569;">Delivery Charges</td>
            <td align="right" style="padding: 4px 0; font-size: 13px; font-weight: 700; color: #0f172a;">₹{{ number_format((float) $order->shipping_amount, 2) }}</td>
        </tr>
        <tr>
            <td colspan="2" style="padding: 8px 0;"><div style="border-top: 1px dashed #cbd5e1;"></div></td>
        </tr>
        <tr>
            <td style="font-size: 15px; font-weight: 900; color: #0f172a;">Order Grand Total ({{ $paymentMethodLabel }})</td>
            <td align="right" style="font-size: 18px; font-weight: 900; color: #2563eb;">₹{{ number_format((float) $order->total_amount, 2) }}</td>
        </tr>
    </table>

    <!-- Admin Action CTA -->
    <div style="text-align: center;">
        <a href="{{ route('admin.orders.show', $order) }}"
           style="display: inline-block; background-color: #2563eb; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 800; padding: 14px 32px; border-radius: 12px; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);">
            View &amp; Manage Order in Admin Panel →
        </a>
    </div>
@endsection

