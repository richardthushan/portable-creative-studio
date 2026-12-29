@extends('layouts.customer')

@section('title', 'Profile Settings | Portable Creative Studio')

@section('customer-content')
<header class="customer-page-heading"><p class="eyebrow">CUSTOMER ACCOUNT</p><h1>Profile Settings</h1><p>Manage the details saved on your PCS customer account.</p></header>
<section class="customer-panel customer-wide-panel customer-profile-panel">
    @if(session('profile_saved'))<div class="form-success" role="status">{{ session('profile_saved') }}</div>@endif
    @if($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif
    <form class="form-stack" method="post" action="{{ route('customer.profile.update') }}">
        @csrf
        @method('PUT')
        <label class="field">Full name<input name="name" autocomplete="name" maxlength="255" value="{{ old('name', $customer->name) }}" required></label>
        <label class="field">Email address<input name="email" type="email" autocomplete="email" maxlength="255" value="{{ old('email', $customer->email) }}" required></label>
        <label class="field">Address<textarea name="address" autocomplete="street-address" rows="3" maxlength="2000" required>{{ old('address', $customer->address) }}</textarea></label>
        <label class="field">Phone number<input name="phone" type="tel" autocomplete="tel" maxlength="40" value="{{ old('phone', $customer->phone) }}" required></label>
        <label class="field">Current password <span class="field-hint">Required only if you change your email address.</span><input name="current_password" type="password" autocomplete="current-password"></label>
        <button class="button" type="submit">Save profile <span aria-hidden="true">&rarr;</span></button>
    </form>
</section>
@endsection
