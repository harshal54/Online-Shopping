<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? config('app.name', 'ShoeStore') }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #0f172a; -webkit-font-smoothing: antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f1f5f9; padding: 32px 12px;">
        <tr>
            <td align="center">
                <!-- Main Container -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 640px; background-color: #ffffff; border-radius: 18px; overflow: hidden; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); border: 1px solid #e2e8f0;">
                    <!-- Top Accent Bar -->
                    <tr>
                        <td style="height: 6px; background: linear-gradient(90deg, {{ $accentColor ?? '#ef233c' }} 0%, #fb7185 50%, {{ $accentColor ?? '#ef233c' }} 100%); font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>

                    <!-- Brand Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 28px 36px; text-align: center;">
                            <a href="{{ url('/') }}" style="text-decoration: none; display: inline-block;">
                                <span style="font-size: 28px; font-weight: 900; letter-spacing: -0.5px; color: #ffffff;">Shoe</span><span style="font-size: 28px; font-weight: 900; letter-spacing: -0.5px; color: #ef233c;">Store</span>
                            </a>
                            <div style="margin-top: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; color: #94a3b8;">
                                {{ $headerSubtitle ?? 'Premium Footwear & Slippers' }}
                            </div>

                            @if(!empty($badgeText))
                                <div style="margin-top: 16px;">
                                    <span style="display: inline-block; padding: 6px 16px; border-radius: 9999px; background-color: {{ $badgeBg ?? '#ef233c' }}; color: #ffffff; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1.2px;">
                                        {{ $badgeText }}
                                    </span>
                                </div>
                            @endif
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 36px 36px 28px 36px;">
                            @yield('content')
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 26px 36px; text-align: center;">
                            <div style="margin-bottom: 12px;">
                                <a href="{{ route('home') }}" style="color: #475569; text-decoration: none; font-size: 12px; font-weight: 700; margin: 0 10px;">Home</a>
                                <span style="color: #cbd5e1;">•</span>
                                <a href="{{ route('products.index') }}" style="color: #475569; text-decoration: none; font-size: 12px; font-weight: 700; margin: 0 10px;">Shop Shoes & Slippers</a>
                                <span style="color: #cbd5e1;">•</span>
                                <a href="{{ route('orders.index') }}" style="color: #475569; text-decoration: none; font-size: 12px; font-weight: 700; margin: 0 10px;">My Orders</a>
                            </div>
                            <p style="margin: 0; font-size: 12px; color: #64748b; line-height: 1.6;">
                                © {{ date('Y') }} <strong>{{ config('app.name', 'ShoeStore') }}</strong>. Crafted for everyday comfort &amp; style.
                            </p>
                            <p style="margin: 6px 0 0 0; font-size: 11px; color: #94a3b8;">
                                Need assistance? Reply directly to this email or contact our support team.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

