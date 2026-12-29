<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\AuthController;
use App\Models\User;
use App\Notifications\RegistrationOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PhaseOneSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads_with_tailwind_cdn_layout(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('https://cdn.tailwindcss.com', false);
        $response->assertSee('Step Into', false);
    }

    public function test_customer_registration_sends_4_digit_otp_and_creates_account_only_after_otp_verification(): void
    {
        Notification::fake();

        $response = $this->post(route('register.submit'), [
            'name' => 'Rahul Sharma',
            'email' => 'rahul@example.com',
            'phone' => '9876543210',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('register.otp'));
        $this->assertGuest();

        // User should NOT exist in database before OTP is verified
        $this->assertDatabaseMissing('users', [
            'email' => 'rahul@example.com',
        ]);

        $pending = session(AuthController::PENDING_REGISTRATION_SESSION_KEY);
        $this->assertIsArray($pending);
        $this->assertMatchesRegularExpression('/^\d{4}$/', (string) $pending['otp_code']);

        Notification::assertSentOnDemand(
            RegistrationOtpNotification::class,
            fn ($notification) => $notification->otpCode === $pending['otp_code']
        );

        // Wrong 4-digit OTP is rejected
        $wrongOtp = $pending['otp_code'] === '0000' ? '9999' : '0000';
        $this->post(route('register.otp.verify'), ['otp' => $wrongOtp])
            ->assertSessionHasErrors('otp');
        $this->assertDatabaseMissing('users', ['email' => 'rahul@example.com']);

        // Valid 4-digit OTP creates the account and logs the customer in
        $verifyResponse = $this->post(route('register.otp.verify'), [
            'otp' => $pending['otp_code'],
        ]);

        $verifyResponse->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'rahul@example.com',
            'phone' => '9876543210',
            'role' => User::ROLE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    public function test_registration_otp_resend_enforces_30_second_cooldown(): void
    {
        Notification::fake();

        $this->post(route('register.submit'), [
            'name' => 'Kiran Rao',
            'email' => 'kiran@example.com',
            'phone' => '9876501234',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('register.otp'));

        // Immediate resend (< 30s) is blocked with 429 Too Many Requests
        $this->postJson(route('register.otp.resend'))
            ->assertStatus(429)
            ->assertJson(['success' => false]);

        // Travel forward 31 seconds past the 30-second cooldown
        $this->travel(31)->seconds();

        $this->postJson(route('register.otp.resend'))
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'remaining_seconds' => 30,
            ]);
    }

    public function test_customer_can_login_and_cannot_access_admin_dashboard(): void
    {
        $customer = User::factory()->customer()->create([
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $loginResponse = $this->post(route('login.submit'), [
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer);

        $adminResponse = $this->actingAs($customer)->get(route('admin.dashboard'));
        $adminResponse->assertStatus(403);
    }

    public function test_customer_cannot_login_via_admin_login_endpoint(): void
    {
        User::factory()->customer()->create([
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $response = $this->post(route('admin.login.submit'), [
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_login_and_access_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $loginResponse = $this->post(route('admin.login.submit'), [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $dashboardResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Total Products');
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'inactive@example.com',
            'password' => 'password',
        ]);

        $response = $this->post(route('login.submit'), [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
