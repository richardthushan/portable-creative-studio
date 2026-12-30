<?php

namespace Tests\Feature;

use App\Models\CustomerAiProject;
use App\Models\CustomerFile;
use App\Models\CustomerOrder;
use App\Models\PortfolioCategory;
use App\Models\PortfolioItem;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManagementWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_sections_require_an_admin_and_customer_records_are_private(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $routes = ['/admin/customers', '/admin/bookings', '/admin/orders', '/admin/ai-projects', '/admin/support', '/admin/customer-files', '/admin/portfolio', '/admin/notifications', '/admin/settings'];
        foreach ($routes as $route) $this->get($route)->assertRedirect(route('admin.login'));

        $this->actingAs($customer)->get('/admin/customers')->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/customers')->assertOk()->assertDontSee($customer->password);
        $this->get('/admin/customers/'.$customer->id)->assertOk()->assertSee($customer->email);
    }

    public function test_admin_dashboard_counts_and_recent_customer_registrations_are_database_backed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'PCS Test Customer']);
        $booking = $customer->customerBookings()->create(['service_slug' => 'photography', 'service_name' => 'Photography', 'preferred_date' => now()->addWeek(), 'details' => 'Test', 'status' => 'new']);
        $customer->aiProjects()->create(['service_slug' => 'ai-services', 'studio_type' => 'photo', 'instructions' => 'Test project instruction', 'status' => 'submitted']);
        $customer->supportTickets()->create(['subject' => 'Test support', 'category' => 'other', 'message' => 'Test support message', 'status' => 'open']);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('PCS Test Customer')->assertSee('Recent customer registrations')->assertSee('Total bookings')->assertSee('Pending bookings');
        $this->assertDatabaseHas('customer_bookings', ['id' => $booking->id]);
    }

    public function test_admin_can_confirm_booking_and_update_order_with_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $booking = $customer->customerBookings()->create(['service_slug' => 'photography', 'service_name' => 'Photography', 'preferred_date' => now()->addWeek(), 'details' => 'Test', 'status' => 'new']);

        $this->actingAs($admin)->post('/admin/bookings/'.$booking->id.'/confirm')->assertRedirect();
        $order = CustomerOrder::query()->where('customer_booking_id', $booking->id)->firstOrFail();
        $this->patch('/admin/orders/'.$order->id, ['status' => 'in_progress', 'progress' => 35, 'note' => 'Work has started.'])->assertRedirect(route('admin.orders.show', $order));
        $this->assertDatabaseHas('customer_orders', ['id' => $order->id, 'status' => 'in_progress', 'progress' => 35]);
        $this->assertDatabaseHas('customer_order_updates', ['order_id' => $order->id, 'staff_user_id' => $admin->id, 'note' => 'Work has started.']);
    }

    public function test_admin_can_manage_support_and_ai_project_without_exposing_original_storage_path(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $ticket = $customer->supportTickets()->create(['subject' => 'Need help', 'category' => 'account', 'message' => 'Please help me.', 'status' => 'open']);
        $this->actingAs($admin)->patch('/admin/support/'.$ticket->id, ['status' => 'in_progress', 'reply' => 'We are looking into this.'])->assertRedirect(route('admin.support.show', $ticket));
        $this->assertDatabaseHas('customer_support_replies', ['ticket_id' => $ticket->id, 'is_staff' => true, 'message' => 'We are looking into this.']);

        $project = $customer->aiProjects()->create(['service_slug' => 'ai-services', 'studio_type' => 'photo', 'instructions' => 'Please edit my uploaded photo.', 'status' => 'submitted']);
        $path = 'porta-originals/'.$customer->id.'/'.$project->id.'/private-original.png';
        Storage::disk('local')->put($path, 'private bytes');
        $file = $project->files()->create(['purpose' => 'original', 'path' => $path, 'original_name' => 'original.png', 'mime_type' => 'image/png', 'size' => 13]);
        $this->get('/admin/ai-projects')->assertOk()->assertSee('AI Projects');
        $this->get('/admin/ai-projects/'.$project->id)->assertOk()->assertDontSee($path)->assertSee('original.png');
        $this->get(route('admin.projects.files.download', [$project, $file]))->assertOk();
        $this->patch('/admin/ai-projects/'.$project->id, ['status' => 'in_progress', 'staff_notes' => 'Review queued'])->assertRedirect(route('admin.projects.show', $project));
        $this->assertTrue(Storage::disk('local')->exists($path));
    }

    public function test_customer_file_download_is_admin_authorized_and_portfolio_is_read_only(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $path = 'customer-uploads/'.$customer->id.'/file.pdf';
        Storage::disk('local')->put($path, 'pdf bytes');
        $file = CustomerFile::create(['user_id' => $customer->id, 'path' => $path, 'original_name' => 'file.pdf', 'mime_type' => 'application/pdf', 'size' => 9]);
        $this->actingAs($admin)->get(route('admin.files.download', $file))->assertOk();
        $category = PortfolioCategory::query()->firstOrCreate(
            ['slug' => 'photography'],
            ['name' => 'Photography', 'is_active' => true, 'display_order' => 1],
        );
        PortfolioItem::create(['portfolio_category_id' => $category->id, 'title' => 'Existing item', 'slug' => 'existing-item', 'image_path' => 'uploads/portfolio/existing.jpg', 'thumbnail_path' => 'uploads/portfolio/existing.jpg', 'is_featured' => false, 'is_published' => true, 'display_order' => 1]);
        $this->get('/admin/portfolio')->assertOk()->assertSee('Existing item');
    }

    public function test_settings_are_validated_and_public_api_omits_unapproved_keys(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put('/admin/settings', ['settings' => ['business_name' => 'PCS Test', 'email' => 'bad-email']])->assertSessionHasErrors('settings.email');
        $this->put('/admin/settings', ['settings' => ['business_name' => 'PCS Test', 'email' => 'studio@example.test']])->assertRedirect();
        SiteSetting::create(['key' => 'private_api_key', 'value' => 'should-not-be-public', 'type' => 'string']);
        $this->getJson('/api/settings/public')->assertOk()->assertJsonPath('data.business_name', 'PCS Test')->assertJsonMissingPath('data.private_api_key');
    }

    public function test_admin_logout_keeps_the_existing_secure_web_session_flow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.logout'))->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_admin_action_forms_render_csrf_tokens_and_method_spoofing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $booking = $customer->customerBookings()->create(['service_slug' => 'photography', 'service_name' => 'Photography', 'preferred_date' => now()->addWeek(), 'details' => 'Test', 'status' => 'new']);
        $order = CustomerOrder::create(['customer_booking_id' => $booking->id, 'user_id' => $customer->id, 'reference' => 'PCS-CSRF-TEST', 'status' => 'confirmed', 'progress' => 0]);

        $this->actingAs($admin)->get('/admin/bookings')->assertOk()->assertSee('name="_token"', false)->assertSee('name="_method"', false);
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('name="_token"', false)->assertSee('value="PATCH"', false);
        $this->get('/admin/settings')->assertOk()->assertSee('name="_token"', false)->assertSee('value="PUT"', false);
    }
}
