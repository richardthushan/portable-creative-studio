<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class CustomerAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_registration_saves_all_requested_fields_with_a_hashed_password(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'PCS Customer',
            'email' => 'customer@example.test',
            'address' => '12 Studio Road',
            'phone' => '+94750000000',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertOk();
        $user = User::where('email', 'customer@example.test')->firstOrFail();

        $this->assertSame('PCS Customer', $user->name);
        $this->assertSame('12 Studio Road', $user->address);
        $this->assertSame('+94750000000', $user->phone);
        $this->assertSame('user', $user->role);
        $this->assertTrue(Hash::check('StrongPass123!', $user->password));
        $this->assertNotSame('StrongPass123!', $user->password);
    }

    public function test_customer_login_establishes_a_web_session_for_dashboard_and_logout_revokes_access(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'address' => '12 Studio Road',
            'phone' => '+94750000000',
            'password' => 'StrongPass123!',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'StrongPass123!',
        ])->assertOk();

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $this->postJson('/customer/session', [], ['Authorization' => 'Bearer '.$token])
            ->assertOk();
        $this->get('/dashboard')->assertOk();

        $this->post('/customer/logout')->assertRedirect(route('home'));
        Auth::forgetGuards();
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_google_callback_requires_a_verified_email_and_profile_completion_before_dashboard_access(): void
    {
        $this->configureGoogle();
        $this->mockGoogleUser(GoogleUser::fake([
            'id' => 'google-customer-1',
            'name' => 'Google Customer',
            'email' => 'google.customer@example.test',
            'email_verified' => true,
        ]));

        $callback = $this->get('/auth/google/callback')
            ->assertRedirect(route('customer.profile.complete'));

        $user = User::where('email', 'google.customer@example.test')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertNull($user->address);
        $this->assertNull($user->phone);
        $this->assertNull(auth()->user());
        $this->assertSame($user->id, session('pending_google_profile_user_id'));

        $this->post('/customer/complete-profile', [
            'address' => '24 Google Lane',
            'phone' => '+94751112222',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'address' => '24 Google Lane',
            'phone' => '+94751112222',
            'role' => 'user',
        ]);
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk();
    }

    public function test_google_sign_in_reuses_verified_email_case_insensitively_without_duplicate_customer(): void
    {
        $user = User::factory()->create([
            'name' => 'Existing Customer',
            'email' => 'existing.customer@example.test',
            'role' => 'user',
            'address' => '12 Existing Road',
            'phone' => '+94750000000',
        ]);

        $this->configureGoogle();
        $this->mockGoogleUser(GoogleUser::fake([
            'id' => 'google-customer-2',
            'name' => 'Google Name',
            'email' => 'EXISTING.CUSTOMER@example.test',
            'email_verified' => true,
        ]));

        $this->get('/auth/google/callback')->assertRedirect(route('customer.dashboard'));

        $this->assertSame(1, User::whereRaw('LOWER(email) = ?', ['existing.customer@example.test'])->count());
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_sign_in_never_authenticates_an_admin_as_a_customer(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'role' => 'admin',
            'address' => 'Admin Road',
            'phone' => '+94759999999',
        ]);

        $this->configureGoogle();
        $this->mockGoogleUser(GoogleUser::fake([
            'id' => 'google-admin-1',
            'name' => 'Administrator',
            'email' => 'admin@example.test',
            'email_verified' => true,
        ]));

        $this->get('/auth/google/callback')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
        $this->assertSame(1, User::count());
    }

    public function test_google_callback_rejects_an_unverified_email_without_creating_an_account(): void
    {
        $this->configureGoogle();
        $this->mockGoogleUser(GoogleUser::fake([
            'id' => 'google-unverified-1',
            'name' => 'Unverified Person',
            'email' => 'unverified@example.test',
            'email_verified' => false,
        ]));

        $this->get('/auth/google/callback')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.test']);
    }

    public function test_customer_token_cannot_access_admin_api_routes(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $token = $customer->createToken('customer-token')->plainTextToken;

        $this->getJson('/api/admin/enquiries', ['Authorization' => 'Bearer '.$token])
            ->assertForbidden();
    }

    public function test_google_sign_in_reports_missing_oauth_configuration_without_claiming_success(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get('/auth/google')
            ->assertRedirect(route('login'))
            ->assertSessionHas('google_error');
    }

    public function test_google_redirect_uses_the_configured_client_and_callback_uri(): void
    {
        $this->configureGoogle();

        $response = $this->get('/auth/google')->assertRedirect();
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        $this->assertSame('test-client-id', $query['client_id'] ?? null);
        $this->assertSame('http://localhost/auth/google/callback', $query['redirect_uri'] ?? null);
        $this->assertSame('code', $query['response_type'] ?? null);
    }

    public function test_dashboard_requires_a_customer_session_and_rejects_admin_sessions(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/dashboard')->assertForbidden();

        $customer = User::factory()->create(['role' => 'user']);
        $this->actingAs($customer)->get('/dashboard')->assertOk();
    }

    private function configureGoogle(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    private function mockGoogleUser(GoogleUser $user): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }
}
