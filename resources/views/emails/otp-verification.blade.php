@extends('emails.layout', [
    'subject' => $otpCode . ' is your ShoeStore verification OTP',
    'badgeText' => 'Email Verification',
    'badgeBg' => '#ef233c',
    'accentColor' => '#ef233c',
])

@section('content')
    <div style="text-align: center;">
        <h1 style="margin: 0 0 10px 0; font-size: 22px; font-weight: 800; color: #0f172a;">
            Verify Your Email Address
        </h1>
        <p style="margin: 0 0 24px 0; font-size: 15px; line-height: 1.6; color: #475569;">
            Hello <strong style="color: #0f172a;">{{ $recipientName }}</strong>, welcome to <strong>ShoeStore</strong>! Enter the 4-digit verification code below to activate your account:
        </p>

        <!-- OTP Code Showcase Box -->
        <div style="margin: 0 auto 26px auto; max-width: 320px; background: linear-gradient(180deg, #fff1f2 0%, #ffe4e6 100%); border: 2px dashed #ef233c; border-radius: 16px; padding: 22px 16px;">
            <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; color: #be123c; margin-bottom: 8px;">
                Your 4-Digit Verification Code
            </div>
            <div style="font-size: 40px; font-weight: 900; letter-spacing: 14px; color: #ef233c; font-family: 'Courier New', Courier, monospace; padding-left: 14px;">
                {{ $otpCode }}
            </div>
        </div>

        <!-- Validity & Security Notice -->
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 20px; text-align: left; margin-bottom: 16px;">
            <tr>
                <td style="font-size: 13px; color: #475569; line-height: 1.6;">
                    <strong style="color: #0f172a;">⏱ Valid for 10 minutes:</strong> For your security, this One-Time Password expires in 10 minutes. Never share this code with anyone.
                </td>
            </tr>
        </table>

        <p style="margin: 18px 0 0 0; font-size: 12px; color: #94a3b8;">
            If you did not request a ShoeStore account, you can safely ignore this email.
        </p>
    </div>
@endsection

