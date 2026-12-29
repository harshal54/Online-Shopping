@extends('layouts.app')

@section('meta_title', 'Verify Email OTP — ShoeStore')

@section('content')
<div class="mx-auto max-w-md px-4 py-12 sm:px-6">
    <div class="rounded-2xl border border-gray-200 bg-white p-8 shadow-xs">
        <!-- Icon & Heading -->
        <div class="text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-primary">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </div>
            <h1 class="mt-4 text-2xl font-extrabold text-gray-900">Verify Your Email</h1>
            <p class="mt-1.5 text-sm text-gray-500">
                Enter the 4-digit OTP sent to
                <span class="font-bold text-gray-900">{{ $email }}</span>
            </p>
        </div>

        <!-- AJAX Resend Status Alert -->
        <div id="otp-ajax-alert" class="mt-4 hidden rounded-xl border px-4 py-3 text-xs font-semibold"></div>

        <!-- 4-Digit OTP Verification Form -->
        <form action="{{ route('register.otp.verify') }}" method="POST" id="verify-otp-form" class="mt-6 space-y-6">
            @csrf

            <!-- Combined 4-digit OTP value submitted to server -->
            <input type="hidden" name="otp" id="combined-otp-input" value="{{ old('otp') }}">

            <div>
                <label class="block text-center text-xs font-bold uppercase tracking-wider text-gray-600 mb-3">
                    Enter 4-Digit Verification Code
                </label>

                <div class="flex items-center justify-center gap-3 sm:gap-4" id="otp-boxes-container">
                    @for ($i = 0; $i < 4; $i++)
                        <input
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="1"
                            data-otp-digit="{{ $i }}"
                            value="{{ old('otp') ? substr((string) old('otp'), $i, 1) : '' }}"
                            aria-label="OTP Digit {{ $i + 1 }}"
                            class="h-14 w-14 rounded-xl border {{ $errors->has('otp') ? 'border-red-500 bg-red-50/20' : 'border-gray-300 bg-gray-50' }} text-center text-2xl font-extrabold text-gray-900 focus:border-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/20 transition"
                            {{ $i === 0 ? 'autofocus' : '' }}
                        >
                    @endfor
                </div>

                @error('otp')
                    <p class="mt-2.5 text-center text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                id="verify-otp-submit-btn"
                class="w-full rounded-xl bg-primary px-5 py-3.5 text-sm font-bold text-white shadow-xs hover:bg-red-700 transition"
            >
                Verify OTP &amp; Create Account
            </button>
        </form>

        <!-- 30-Second Resend OTP Timer & Form -->
        <div class="mt-6 border-t border-gray-100 pt-5 text-center">
            <p class="text-xs text-gray-500">Didn't receive the 4-digit code?</p>

            <form action="{{ route('register.otp.resend') }}" method="POST" id="resend-otp-form" class="mt-2.5">
                @csrf
                <button
                    type="submit"
                    id="resend-otp-btn"
                    {{ $remainingSeconds > 0 ? 'disabled' : '' }}
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg px-4 py-2 text-xs font-extrabold transition {{ $remainingSeconds > 0 ? 'cursor-not-allowed bg-gray-100 text-gray-400' : 'bg-red-50 text-primary hover:bg-red-100' }}"
                >
                    <span id="resend-otp-text">
                        @if ($remainingSeconds > 0)
                            Resend OTP in <span id="otp-timer-seconds">{{ $remainingSeconds }}</span>s
                        @else
                            Resend 4-Digit OTP
                        @endif
                    </span>
                </button>
            </form>

            <div class="mt-4">
                <a href="{{ route('register') }}" class="text-xs font-semibold text-gray-500 hover:text-primary">
                    &larr; Change email address or registration details
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const digitInputs = Array.from(document.querySelectorAll('[data-otp-digit]'));
    const combinedInput = document.getElementById('combined-otp-input');
    const verifyForm = document.getElementById('verify-otp-form');
    const resendForm = document.getElementById('resend-otp-form');
    const resendBtn = document.getElementById('resend-otp-btn');
    const resendText = document.getElementById('resend-otp-text');
    const ajaxAlert = document.getElementById('otp-ajax-alert');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Sync the 4 single-digit inputs into the hidden combined-otp-input
    function syncCombinedOtp() {
        if (!combinedInput) return;
        combinedInput.value = digitInputs.map(function (input) {
            return input.value.replace(/\D/g, '');
        }).join('');
    }

    digitInputs.forEach(function (input, index) {
        input.addEventListener('input', function (event) {
            const cleaned = event.target.value.replace(/\D/g, '');
            event.target.value = cleaned.slice(-1);
            syncCombinedOtp();

            if (event.target.value !== '' && index < digitInputs.length - 1) {
                digitInputs[index + 1].focus();
                digitInputs[index + 1].select();
            }
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Backspace' && input.value === '' && index > 0) {
                digitInputs[index - 1].focus();
                digitInputs[index - 1].value = '';
                syncCombinedOtp();
            }
        });

        // Support pasting a 4-digit OTP across all 4 boxes
        input.addEventListener('paste', function (event) {
            event.preventDefault();
            const pasted = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 4);
            if (!pasted) return;

            for (let i = 0; i < digitInputs.length; i++) {
                digitInputs[i].value = pasted[i] || '';
            }
            syncCombinedOtp();

            const focusIdx = Math.min(pasted.length, digitInputs.length - 1);
            digitInputs[focusIdx].focus();
        });
    });

    if (verifyForm) {
        verifyForm.addEventListener('submit', function () {
            syncCombinedOtp();
        });
    }

    // 30-Second Resend OTP Countdown Timer
    let remainingSeconds = {{ (int) $remainingSeconds }};
    let countdownInterval = null;

    function updateResendButtonUI() {
        if (!resendBtn || !resendText) return;

        if (remainingSeconds > 0) {
            resendBtn.disabled = true;
            resendBtn.className = 'inline-flex items-center justify-center gap-1.5 rounded-lg px-4 py-2 text-xs font-extrabold transition cursor-not-allowed bg-gray-100 text-gray-400';
            resendText.innerHTML = 'Resend OTP in <span id="otp-timer-seconds">' + remainingSeconds + '</span>s';
        } else {
            resendBtn.disabled = false;
            resendBtn.className = 'inline-flex items-center justify-center gap-1.5 rounded-lg px-4 py-2 text-xs font-extrabold transition bg-red-50 text-primary hover:bg-red-100';
            resendText.textContent = 'Resend 4-Digit OTP';
            if (countdownInterval) {
                clearInterval(countdownInterval);
                countdownInterval = null;
            }
        }
    }

    function startCountdown(seconds) {
        remainingSeconds = seconds;
        if (countdownInterval) {
            clearInterval(countdownInterval);
        }
        updateResendButtonUI();

        if (remainingSeconds > 0) {
            countdownInterval = setInterval(function () {
                remainingSeconds = Math.max(0, remainingSeconds - 1);
                updateResendButtonUI();
            }, 1000);
        }
    }

    if (remainingSeconds > 0) {
        startCountdown(remainingSeconds);
    }

    function showAjaxBanner(message, isSuccess) {
        if (!ajaxAlert) return;
        ajaxAlert.textContent = message;
        ajaxAlert.className = isSuccess
            ? 'mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800'
            : 'mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700';
    }

    // AJAX Resend OTP with 30s Timer Reset (gracefully falls back to standard form submit)
    if (resendForm) {
        resendForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (remainingSeconds > 0) return;

            resendBtn.disabled = true;
            resendText.textContent = 'Sending OTP...';

            fetch(resendForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { status: response.status, data: data };
                });
            })
            .then(function (result) {
                if (result.data && result.data.success) {
                    showAjaxBanner(result.data.message || 'A new 4-digit OTP has been sent to your email.', true);
                    startCountdown(result.data.remaining_seconds || 30);
                } else {
                    showAjaxBanner((result.data && result.data.message) || 'Please wait before requesting a new OTP.', false);
                    if (result.data && result.data.remaining_seconds) {
                        startCountdown(result.data.remaining_seconds);
                    } else {
                        updateResendButtonUI();
                    }
                }
            })
            .catch(function () {
                resendForm.submit();
            });
        });
    }
});
</script>
@endpush

