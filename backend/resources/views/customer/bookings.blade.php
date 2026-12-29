@extends('layouts.customer')

@section('title', 'My Bookings | Portable Creative Studio')

@section('customer-content')
<header class="customer-page-heading"><p class="eyebrow">CUSTOMER ACTIVITY</p><h1>My Bookings</h1><p>Booking requests sent from your customer account.</p></header>
<section class="customer-panel customer-wide-panel">
    <p class="customer-disclaimer">Requests are not confirmed bookings and do not reserve a date. PCS will contact you about availability.</p>
    @if($bookings->isNotEmpty())
        <div class="customer-table-wrap"><table class="customer-table"><thead><tr><th>Service</th><th>Preferred date</th><th>Status</th><th>Request details</th></tr></thead><tbody>
        @foreach($bookings as $booking)<tr><td>{{ $booking->service_name }}</td><td>{{ $booking->preferred_date->format('M j, Y') }}</td><td><span class="customer-status">{{ str($booking->status)->replace('_', ' ')->title() }}</span></td><td>{{ $booking->details }}</td></tr>@endforeach
        </tbody></table></div>
        {{ $bookings->links() }}
    @else
        <div class="customer-empty"><p>You have not sent a booking request yet.</p><a class="button" href="{{ route('home') }}#services">Explore services <span aria-hidden="true">&rarr;</span></a></div>
    @endif
</section>
@endsection
