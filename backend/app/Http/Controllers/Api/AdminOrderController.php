<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerBooking;
use App\Models\CustomerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminOrderController extends Controller
{
    public function bookings()
    {
        $bookings = CustomerBooking::with('customer:id,name,email', 'order')
            ->whereDoesntHave('order')
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->latest()
            ->paginate(25);

        return response()->json(['data' => $bookings]);
    }

    public function confirmBooking(int $booking)
    {
        $booking = CustomerBooking::with('customer:id,name,email')->findOrFail($booking);

        $order = DB::transaction(function () use ($booking) {
            $lockedBooking = CustomerBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $order = CustomerOrder::firstOrCreate(
                ['customer_booking_id' => $lockedBooking->id],
                [
                    'user_id' => $lockedBooking->user_id,
                    'reference' => $this->newReference(),
                    'status' => 'confirmed',
                    'progress' => 0,
                ],
            );

            $lockedBooking->status = 'confirmed';
            $lockedBooking->save();

            return $order;
        });

        return response()->json([
            'message' => 'Booking confirmed and linked to an order.',
            'data' => $order->load('booking', 'customer:id,name,email'),
        ], 200);
    }

    public function orders()
    {
        return response()->json(['data' => CustomerOrder::with('booking', 'customer:id,name,email', 'updates.staff:id,name')->latest()->paginate(25)]);
    }

    public function update(Request $request, int $order)
    {
        $order = CustomerOrder::findOrFail($order);
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(CustomerOrder::STATUSES)],
            'progress' => ['sometimes', 'required', 'integer', 'between:0,100'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:today'],
            'customer_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'note' => ['sometimes', 'required', 'string', 'min:1', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $order, $data): void {
            foreach (['status', 'progress', 'expected_completion_date', 'customer_notes'] as $field) {
                if (array_key_exists($field, $data)) {
                    $order->{$field} = $data[$field];
                }
            }
            $order->save();

            if (array_key_exists('note', $data)) {
                $order->updates()->create([
                    'staff_user_id' => $request->user()->id,
                    'note' => $data['note'],
                ]);
            }
        });

        return response()->json([
            'message' => 'Order updated.',
            'data' => $order->fresh()->load('booking', 'customer:id,name,email', 'updates.staff:id,name'),
        ]);
    }

    private function newReference(): string
    {
        do {
            $reference = 'PCS-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (CustomerOrder::where('reference', $reference)->exists());

        return $reference;
    }
}
