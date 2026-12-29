@extends('layouts.app')

@section('title', 'Complete Your Profile | Portable Creative Studio')

@section('content')
<section class="auth-page">
    <div class="container auth-layout">
        <div class="auth-introduction">
            <p class="eyebrow">GOOGLE ACCOUNT</p>
            <h1>One last<br><span class="gradient-text">step.</span></h1>
            <p>Google verified your name and email. Add your address and phone number to finish setting up your PCS customer account.</p>
        </div>
        <section class="auth-card" aria-labelledby="profile-completion-title">
            <p class="eyebrow">COMPLETE CUSTOMER PROFILE</p>
            <h2 id="profile-completion-title">Your details</h2>
            <p class="auth-note">{{ $user->name }} · {{ $user->email }}</p>
            @if ($errors->any())<div class="form-error" role="alert">Please check your address and phone number.</div>@endif
            <form class="form-stack" method="post" action="{{ route('customer.profile.complete.store') }}">
                @csrf
                <label class="field">Address<textarea name="address" autocomplete="street-address" rows="3" maxlength="2000" required>{{ old('address', $user->address) }}</textarea>@error('address')<span class="field-error">{{ $message }}</span>@enderror</label>
                <label class="field">Phone Number<input name="phone" type="tel" autocomplete="tel" maxlength="40" value="{{ old('phone', $user->phone) }}" required>@error('phone')<span class="field-error">{{ $message }}</span>@enderror</label>
                <button class="button" type="submit">Save and continue <span aria-hidden="true">&rarr;</span></button>
            </form>
        </section>
    </div>
</section>
@endsection
