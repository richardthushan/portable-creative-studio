<?php

namespace Tests\Feature;

use App\Models\CustomerAiProject;
use App\Models\CustomerOrder;
use App\Models\CustomerSupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdminWebDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sign_in_through_the_unified_login_and_sign_out(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('PCS administrators use this secure sign-in form.');

        $admin = User::factory()->create(['role' => 'admin', 'password' => 'AdminPass123!']);
        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'AdminPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSee('Dashboard')->assertSee('Studio activity at a glance');
        $this->post(route('admin.logout'))->assertRedirect(route('login'));
        Auth::forgetGuards();
        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_customer_and_invalid_credentials_cannot_enter_admin_web_workspace(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'password' => 'CustomerPass123!']);
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'CustomerPass123!',
        ])->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($customer);
        $this->get('/admin')->assertForbidden();
        Auth::logout();
        $this->assertGuest();

        $admin = User::factory()->create(['role' => 'admin', 'password' => 'AdminPass123!']);
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_authenticated_users_are_redirected_to_their_own_dashboard_from_both_login_paths(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $this->actingAs($customer)->get('/login')->assertRedirect(route('customer.dashboard'));
        $this->get('/admin/login')->assertRedirect(route('customer.dashboard'));

        Auth::logout();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/login')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/login')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk();
    }

    public function test_landing_page_has_one_login_link_and_no_separate_admin_login_link(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '>Login</a>'));
        $this->assertStringNotContainsString('Admin Login', $html);
    }

    public function test_dashboard_statistics_and_recent_records_are_database_backed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Real Customer']);
        $secondCustomer = User::factory()->create(['role' => 'user']);

        $pending = $customer->customerBookings()->create([
            'service_slug' => 'photography', 'service_name' => 'Photography',
            'preferred_date' => now()->addDays(12)->toDateString(), 'details' => 'Pending photo shoot booking.', 'status' => 'new',
        ]);
        $confirmed = $secondCustomer->customerBookings()->create([
            'service_slug' => 'graphic-design', 'service_name' => 'Graphic Designing',
            'preferred_date' => now()->addDays(16)->toDateString(), 'details' => 'Confirmed design booking.', 'status' => 'confirmed',
        ]);
        CustomerOrder::create([
            'customer_booking_id' => $confirmed->id, 'user_id' => $secondCustomer->id,
            'reference' => 'PCS-ADMIN-TEST', 'status' => 'in_progress', 'progress' => 25,
        ]);
        $customer->aiProjects()->create(['service_slug' => 'ai-services', 'instructions' => 'Submitted project instructions.', 'status' => 'submitted']);
        $customer->aiProjects()->create(['service_slug' => 'ai-services', 'instructions' => 'Completed project instructions.', 'status' => 'completed']);
        $customer->supportTickets()->create(['subject' => 'Open customer ticket', 'category' => 'account', 'message' => 'Please help with my account.', 'status' => 'open']);
        $customer->supportTickets()->create(['subject' => 'Resolved customer ticket', 'category' => 'account', 'message' => 'This issue was resolved.', 'status' => 'resolved']);

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('<small>Customers</small><strong>2</strong>', false)
            ->assertSee('<small>Pending bookings</small><strong>1</strong>', false)
            ->assertSee('<small>Active orders</small><strong>1</strong>', false)
            ->assertSee('Real Customer')
            ->assertSee('Photography')
            ->assertSee('PCS-ADMIN-TEST')
            ->assertSee('Open customer ticket')
            ->assertDontSee('Resolved customer ticket')
            ->assertSee('Submitted project instructions.')
            ->assertDontSee('Completed project instructions.');
    }

    public function test_admin_web_dashboard_does_not_change_existing_admin_api_token_login(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'AdminPass123!']);

        $response = $this->postJson('/api/admin/login', [
            'email' => $admin->email,
            'password' => 'AdminPass123!',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $admin->id, 'name' => 'admin-token']);
    }
}
