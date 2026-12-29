<?php

namespace Tests\Feature;

use App\Models\CustomerBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_has_one_login_entry_point(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '>Login</a>'));
        $this->assertStringNotContainsString('Admin Login', $html);
    }

    public function test_register_route_uses_customer_registration_and_login_defaults_to_dashboard(): void
    {
        $this->get('/register')->assertOk()->assertSee('data-mode="register"', false);

        $customer = User::factory()->create(['role' => 'user']);
        $this->actingAs($customer)->get('/login')->assertRedirect(route('customer.dashboard'));
        $this->get('/customer/dashboard')->assertRedirect(route('customer.dashboard'));
    }

    public function test_dashboard_displays_only_the_authenticated_customer_booking_records(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $customer->customerBookings()->create([
            'service_slug' => 'photography',
            'service_name' => 'Photography',
            'preferred_date' => now()->addDays(10)->toDateString(),
            'details' => 'Customer private booking details',
            'status' => 'new',
        ]);
        $other->customerBookings()->create([
            'service_slug' => 'videography',
            'service_name' => 'Videography',
            'preferred_date' => now()->addDays(12)->toDateString(),
            'details' => 'Other customer private booking details',
            'status' => 'new',
        ]);

        $this->actingAs($customer)->get('/dashboard')
            ->assertOk()
            ->assertSee('Photography')
            ->assertDontSee('Other customer private booking details')
            ->assertSee('Total Bookings')
            ->assertSee('Pending Payments');

        $this->get('/dashboard/bookings')
            ->assertOk()
            ->assertSee('Photography')
            ->assertDontSee('Other customer private booking details');
    }

    public function test_booking_request_creates_customer_owned_record_and_preserves_admin_enquiry(): void
    {
        $customer = User::factory()->create([
            'role' => 'user',
            'phone' => '+94750000000',
        ]);

        $this->actingAs($customer)->post('/booking', [
            'service' => 'photography',
            'preferred_date' => now()->addDays(14)->toDateString(),
            'details' => 'Wedding photography request details',
        ])->assertRedirect(route('booking.create'));

        $this->assertDatabaseHas('customer_bookings', [
            'user_id' => $customer->id,
            'service_slug' => 'photography',
            'service_name' => 'Photography',
            'details' => 'Wedding photography request details',
            'status' => 'new',
        ]);
        $this->assertDatabaseHas('contact_enquiries', [
            'email' => $customer->email,
            'status' => 'new',
        ]);
    }

    public function test_customer_uploads_are_private_and_downloads_are_owner_scoped(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)->post('/dashboard/uploads', [
            'file' => UploadedFile::fake()->create('portfolio-reference.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('customer.uploads'));

        $file = $customer->customerFiles()->firstOrFail();
        Storage::disk('local')->assertExists($file->path);
        $this->get(route('customer.uploads.download', $file->id))->assertOk();

        $this->actingAs($other)->get(route('customer.uploads.download', $file->id))->assertNotFound();
        $this->assertDatabaseHas('customer_files', ['id' => $file->id, 'user_id' => $customer->id]);
    }

    public function test_upload_rejects_disallowed_file_types(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)->post('/dashboard/uploads', [
            'file' => UploadedFile::fake()->create('script.exe', 12, 'application/octet-stream'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('customer_files', 0);
    }

    public function test_profile_changes_are_customer_scoped_and_email_changes_require_the_current_password(): void
    {
        $customer = User::factory()->create([
            'role' => 'user',
            'address' => 'Old address',
            'phone' => '0711111111',
            'password' => 'CurrentPass123!',
        ]);
        $other = User::factory()->create(['role' => 'user', 'name' => 'Unchanged Other']);
        $profile = [
            'name' => 'Updated Customer',
            'email' => 'updated.customer@example.test',
            'address' => 'New address',
            'phone' => '+94752223333',
        ];

        $this->actingAs($customer)->put('/dashboard/profile', $profile)
            ->assertSessionHasErrors('current_password');

        $this->put('/dashboard/profile', $profile + ['current_password' => 'CurrentPass123!'])
            ->assertRedirect(route('customer.profile'));

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Updated Customer',
            'email' => 'updated.customer@example.test',
            'address' => 'New address',
            'phone' => '+94752223333',
            'role' => 'user',
        ]);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => 'Unchanged Other']);
    }

    public function test_notifications_page_only_shows_notifications_for_the_signed_in_customer(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $customer->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'customer.test',
            'data' => ['title' => 'My update', 'message' => 'Visible customer notification'],
        ]);
        $other->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'customer.test',
            'data' => ['title' => 'Other update', 'message' => 'Private notification for another customer'],
        ]);

        $this->actingAs($customer)->get('/dashboard/notifications')
            ->assertOk()
            ->assertSee('Visible customer notification')
            ->assertDontSee('Private notification for another customer');
    }

    public function test_unimplemented_order_and_payment_data_are_not_fabricated(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)->get('/dashboard/orders')->assertOk()->assertSee('NO CONFIRMED ORDERS');
        $this->get('/dashboard/ai-projects')->assertOk()->assertSee('PORTA')->assertSee('Photo Studio')->assertSee('Poster Studio')->assertSee('No AI edit has been run.');
        $this->get('/dashboard/payments')->assertOk()->assertSee('not connected yet');
        $this->get('/dashboard/support')->assertOk()->assertSee('+94755866297')->assertSee('New support request');
    }
}
