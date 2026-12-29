@extends('layouts.app')

@section('title', 'Online Booking Request | Portable Creative Studio')

@section('content')
<section class="page-shell booking-page">
    <div class="container booking-layout">
        <div class="booking-intro"><p class="eyebrow">CUSTOMER / ONLINE BOOKING</p><h1 class="page-title">Tell us about<br><span class="gradient-text">your project.</span></h1><p class="page-intro">Send a booking request for the service you need. A studio member will contact you to confirm availability and details.</p><div class="booking-disclosure"><strong>Request only</strong><span>Submitting this form does not reserve a date or confirm a booking.</span></div></div>
        <section class="booking-card card" aria-labelledby="booking-title">
            <h2 id="booking-title">Booking request</h2>
            @if (session('booking_submitted'))<div class="form-success" role="status">{{ session('booking_submitted') }}</div>@endif
            @if ($errors->any())<div class="form-error" role="alert">Please check the highlighted information and try again.</div>@endif
            <form class="form-stack" method="post" action="{{ route('booking.store') }}">
                @csrf
                <label class="field">Service<select name="service" required><option value="">Choose a service</option>@foreach ($services as $slug => $service)<option value="{{ $slug }}" @selected(old('service', $selectedService) === $slug)>{{ $service['title'] }}</option>@endforeach</select>@error('service')<span class="field-error">{{ $message }}</span>@enderror</label>
                <label class="field">Preferred date<input name="preferred_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('preferred_date') }}" required>@error('preferred_date')<span class="field-error">{{ $message }}</span>@enderror</label>
                <label class="field">Project details<textarea name="details" rows="4" maxlength="1800" placeholder="A few details about your project will help us prepare." required>{{ old('details') }}</textarea>@error('details')<span class="field-error">{{ $message }}</span>@enderror</label>
                <div class="booking-user"><span>Requesting as</span><strong>{{ auth()->user()->name }}</strong><span>{{ auth()->user()->email }}</span></div>
                <button class="button" type="submit">Send booking request <span aria-hidden="true">&rarr;</span></button>
            </form>
        </section>
    </div>
</section>
@endsection
