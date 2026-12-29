<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ContactEnquiry;
use App\Models\CustomerBooking;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerBookingController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $services = config('creative_services');
        unset($services['ai-services']);

        $data = $request->validate([
            'service' => ['required', 'string', Rule::in(array_keys($services))],
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
            'details' => ['required', 'string', 'max:1800'],
        ]);

        $user = $request->user();
        $serviceName = $services[$data['service']]['title'];
        $message = "Online booking request\nService: {$serviceName}\nPreferred date: {$data['preferred_date']}\n\n{$data['details']}";

        DB::transaction(function () use ($data, $user, $serviceName, $message, $request): void {
            $user->customerBookings()->create([
                'service_slug' => $data['service'],
                'service_name' => $serviceName,
                'preferred_date' => $data['preferred_date'],
                'details' => $data['details'],
                'status' => 'new',
            ]);

            ContactEnquiry::create([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'service_id' => null,
                'message' => $message,
                'status' => 'new',
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('booking.create')
            ->with('booking_submitted', 'Your request was sent to the studio. We will contact you to confirm availability. This request does not reserve a date.');
    }
}
