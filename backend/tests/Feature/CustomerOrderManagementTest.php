<?php

namespace Tests\Feature;

use App\Models\CustomerBooking;
use App\Models\CustomerOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_confirmation_creates_one_order_linked_to_the_customer_booking(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $booking = $this->createBooking($customer);

        $response = $this->actingAs($admin)->postJson('/api/admin/customer-bookings/'.$booking->id.'/confirm')->assertOk();
        $order = CustomerOrder::firstOrFail();

        $this->assertSame($booking->id, $order->customer_booking_id);
        $this->assertSame($customer->id, $order->user_id);
        $this->assertSame('confirmed', $order->status);
        $this->assertStringStartsWith('PCS-', $order->reference);
        $this->assertSame($order->id, $response->json('data.id'));
        $this->assertDatabaseHas('customer_bookings', ['id' => $booking->id, 'status' => 'confirmed']);
    }

    public function test_confirming_booking_more_than_once_does_not_duplicate_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $booking = $this->createBooking($customer);

        $this->actingAs($admin)->postJson('/api/admin/customer-bookings/'.$booking->id.'/confirm')->assertOk();
        $firstReference = CustomerOrder::firstOrFail()->reference;
        $this->postJson('/api/admin/customer-bookings/'.$booking->id.'/confirm')->assertOk();

        $this->assertDatabaseCount('customer_orders', 1);
        $this->assertSame($firstReference, CustomerOrder::firstOrFail()->reference);
    }

    public function test_only_admin_can_confirm_bookings_or_update_orders(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $booking = $this->createBooking($customer);
        $order = $this->createOrder($booking);

        $this->actingAs($customer)->postJson('/api/admin/customer-bookings/'.$booking->id.'/confirm')->assertForbidden();
        $this->patchJson('/api/admin/customer-orders/'.$order->id, ['status' => 'completed'])->assertForbidden();
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_admin_can_update_order_status_progress_expected_date_and_customer_notes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $booking = $this->createBooking($customer);
        $order = $this->createOrder($booking);
        $expectedDate = now()->addDays(30)->toDateString();

        $this->actingAs($admin)->patchJson('/api/admin/customer-orders/'.$order->id, [
            'status' => 'in_progress',
            'progress' => 45,
            'expected_completion_date' => $expectedDate.' 00:00:00',
            'customer_notes' => 'The first draft is underway.',
            'note' => 'Initial editing is complete.',
        ])->assertOk();

        $this->assertDatabaseHas('customer_orders', [
            'id' => $order->id,
            'status' => 'in_progress',
            'progress' => 45,
            'expected_completion_date' => $expectedDate.' 00:00:00',
            'customer_notes' => 'The first draft is underway.',
        ]);
        $this->assertDatabaseHas('customer_order_updates', [
            'order_id' => $order->id,
            'staff_user_id' => $admin->id,
            'note' => 'Initial editing is complete.',
        ]);
    }

    public function test_customers_can_view_only_owned_orders_and_cannot_change_staff_status(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $order = $this->createOrder($this->createBooking($customer));
        $otherOrder = $this->createOrder($this->createBooking($other));

        $this->actingAs($customer)->get('/dashboard/orders')
            ->assertOk()->assertSee($order->reference)->assertDontSee($otherOrder->reference);
        $this->get(route('customer.orders.show', $order))->assertOk()->assertSee($order->reference);
        $this->get(route('customer.orders.show', $otherOrder))->assertNotFound();
        $this->patch('/dashboard/orders/'.$order->id, ['status' => 'completed'])->assertMethodNotAllowed();
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_new_booking_request_still_creates_booking_and_enquiry_without_order(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'phone' => '+94750000000']);

        $this->actingAs($customer)->post('/booking', [
            'service' => 'photography',
            'preferred_date' => now()->addDays(14)->toDateString(),
            'details' => 'Wedding photography request details',
        ])->assertRedirect(route('booking.create'));

        $booking = $customer->customerBookings()->firstOrFail();
        $this->assertDatabaseHas('contact_enquiries', ['email' => $customer->email, 'status' => 'new']);
        $this->assertDatabaseCount('customer_orders', 0);
        $this->actingAs($customer)->get('/dashboard/bookings')->assertOk()->assertSee('Photography');
    }

    private function createBooking(User $customer): CustomerBooking
    {
        return $customer->customerBookings()->create([
            'service_slug' => 'photography',
            'service_name' => 'Photography',
            'preferred_date' => now()->addDays(12)->toDateString(),
            'details' => 'Confirmed event booking details.',
            'status' => 'new',
        ]);
    }

    private function createOrder(CustomerBooking $booking): CustomerOrder
    {
        return CustomerOrder::create([
            'customer_booking_id' => $booking->id,
            'user_id' => $booking->user_id,
            'reference' => 'PCS-TEST-'.$booking->id,
            'status' => 'confirmed',
            'progress' => 0,
        ]);
    }
}
