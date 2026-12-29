<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\VerifyRegistrationOtpRequest;
use App\Models\User;
use App\Notifications\RegistrationOtpNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public const PENDING_REGISTRATION_SESSION_KEY = 'pending_registration';

    public const OTP_RESEND_COOLDOWN_SECONDS = 30;

    public const OTP_EXPIRY_MINUTES = 10;

    /**
     * Display the customer login view.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming customer authentication request.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate(requireAdmin: false);

        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'))
                ->with('success', 'Welcome back, '.$user->name.'!');
        }

        return redirect()->intended(route('home'))
            ->with('success', 'Welcome back, '.$user->name.'!');
    }

    /**
     * Display the admin login view.
     */
    public function showAdminLogin(): View
    {
        return view('auth.admin-login');
    }

    /**
     * Handle an incoming administrator authentication request.
     */
    public function adminLogin(LoginRequest $request): RedirectResponse
    {
        $request->authenticate(requireAdmin: true);

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Welcome to ShoeStore Admin Panel!');
    }

    /**
     * Display the customer registration view.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Validate customer registration details, send a 4-digit OTP to the email, and redirect to OTP verification.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $otpCode = $this->generateFourDigitOtp();
        $nowTimestamp = now()->timestamp;

        $request->session()->put(self::PENDING_REGISTRATION_SESSION_KEY, [
            'name' => (string) $validated['name'],
            'email' => (string) $validated['email'],
            'phone' => (string) $validated['phone'],
            'password_hash' => Hash::make((string) $validated['password']),
            'otp_code' => $otpCode,
            'expires_at' => $nowTimestamp + (self::OTP_EXPIRY_MINUTES * 60),
            'resend_available_at' => $nowTimestamp + self::OTP_RESEND_COOLDOWN_SECONDS,
        ]);

        $this->dispatchOtpEmail((string) $validated['email'], (string) $validated['name'], $otpCode);

        return redirect()->route('register.otp')
            ->with('success', "We have sent a 4-digit OTP to {$validated['email']}. Please enter it below to complete your registration.");
    }

    /**
     * Display the 4-digit OTP verification view with a 30-second resend countdown timer.
     */
    public function showVerifyOtp(Request $request): View|RedirectResponse
    {
        /** @var array<string, mixed>|null $pending */
        $pending = $request->session()->get(self::PENDING_REGISTRATION_SESSION_KEY);

        if (! is_array($pending) || empty($pending['email'])) {
            return redirect()->route('register')
                ->with('error', 'Please fill out the registration form first.');
        }

        $remainingSeconds = max(0, (int) ($pending['resend_available_at'] ?? 0) - now()->timestamp);

        return view('auth.verify-otp', [
            'email' => (string) $pending['email'],
            'name' => (string) ($pending['name'] ?? ''),
            'remainingSeconds' => $remainingSeconds,
            'cooldownSeconds' => self::OTP_RESEND_COOLDOWN_SECONDS,
        ]);
    }

    /**
     * Verify the 4-digit OTP and create the customer account upon match.
     */
    public function verifyOtp(VerifyRegistrationOtpRequest $request): RedirectResponse
    {
        /** @var array<string, mixed>|null $pending */
        $pending = $request->session()->get(self::PENDING_REGISTRATION_SESSION_KEY);

        if (! is_array($pending) || empty($pending['email']) || empty($pending['otp_code'])) {
            return redirect()->route('register')
                ->with('error', 'Your registration session expired. Please register again.');
        }

        if (now()->timestamp > (int) ($pending['expires_at'] ?? 0)) {
            return back()
                ->withErrors(['otp' => 'Your 4-digit OTP has expired. Please click Resend OTP to receive a new code.']);
        }

        $submittedOtp = trim((string) $request->validated('otp'));

        if (! hash_equals((string) $pending['otp_code'], $submittedOtp)) {
            return back()
                ->withErrors(['otp' => 'Invalid 4-digit OTP code. Please check your email and try again.']);
        }

        if (User::query()->where('email', (string) $pending['email'])->exists()) {
            $request->session()->forget(self::PENDING_REGISTRATION_SESSION_KEY);

            return redirect()->route('login')
                ->with('error', 'An account with this email already exists. Please sign in.');
        }

        $user = User::create([
            'name' => (string) $pending['name'],
            'email' => (string) $pending['email'],
            'phone' => (string) $pending['phone'],
            'password' => (string) $pending['password_hash'],
            'role' => User::ROLE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);

        $request->session()->forget(self::PENDING_REGISTRATION_SESSION_KEY);

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('home')
            ->with('success', 'Your email has been verified and your account has been created successfully!');
    }

    /**
     * Resend a fresh 4-digit OTP to the customer's email after enforcing the 30-second cooldown.
     */
    public function resendOtp(Request $request): RedirectResponse|JsonResponse
    {
        /** @var array<string, mixed>|null $pending */
        $pending = $request->session()->get(self::PENDING_REGISTRATION_SESSION_KEY);

        if (! is_array($pending) || empty($pending['email'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Registration session expired. Please register again.',
                ], 422);
            }

            return redirect()->route('register')
                ->with('error', 'Your registration session expired. Please register again.');
        }

        $nowTimestamp = now()->timestamp;
        $remaining = (int) ($pending['resend_available_at'] ?? 0) - $nowTimestamp;

        if ($remaining > 0) {
            $message = "Please wait {$remaining} seconds before requesting a new OTP.";

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'remaining_seconds' => $remaining,
                    'message' => $message,
                ], 429);
            }

            return back()->with('error', $message);
        }

        $newOtp = $this->generateFourDigitOtp();
        $pending['otp_code'] = $newOtp;
        $pending['expires_at'] = $nowTimestamp + (self::OTP_EXPIRY_MINUTES * 60);
        $pending['resend_available_at'] = $nowTimestamp + self::OTP_RESEND_COOLDOWN_SECONDS;

        $request->session()->put(self::PENDING_REGISTRATION_SESSION_KEY, $pending);

        $this->dispatchOtpEmail((string) $pending['email'], (string) ($pending['name'] ?? 'Customer'), $newOtp);

        $successMessage = "A new 4-digit OTP has been sent to {$pending['email']}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'remaining_seconds' => self::OTP_RESEND_COOLDOWN_SECONDS,
                'message' => $successMessage,
            ]);
        }

        return redirect()->route('register.otp')
            ->with('success', $successMessage);
    }

    /**
     * Destroy an authenticated session.
     */
    public function logout(Request $request): RedirectResponse
    {
        $wasAdmin = $request->user()?->isAdmin() ?? false;

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($wasAdmin) {
            return redirect()->route('admin.login')
                ->with('success', 'You have been signed out of the Admin Panel.');
        }

        return redirect()->route('home')
            ->with('success', 'You have been logged out successfully.');
    }

    /**
     * Generate a cryptographically random 4-digit numeric OTP (0000 - 9999).
     */
    private function generateFourDigitOtp(): string
    {
        return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Send the 4-digit OTP notification to the recipient's email address.
     */
    private function dispatchOtpEmail(string $email, string $name, string $otpCode): void
    {
        try {
            Notification::route('mail', $email)
                ->notify(new RegistrationOtpNotification($name, $otpCode));
        } catch (Throwable) {
            // Prevent mail transport exceptions from breaking local development
        }
    }
}
