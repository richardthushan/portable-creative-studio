@extends('layouts.app')

@section('title', 'Login | Portable Creative Studio')

@section('content')
<section class="auth-page" data-auth-page data-next="{{ $next }}" data-service="{{ $selectedService ?? '' }}" data-mode="{{ $mode }}">
    <div class="container auth-layout">
        <div class="auth-introduction"><p class="eyebrow">PCS ACCOUNT ACCESS</p><h1>Good ideas<br><span class="gradient-text">start here.</span></h1><p>Sign in or create an account to access your Portable Creative Studio workspace.</p><ul><li>Online booking requests</li><li>Customer creative services</li><li>Secure studio workspace access</li></ul></div>
        <section class="auth-card" aria-labelledby="auth-title">
            <p class="eyebrow" data-auth-eyebrow>WELCOME BACK</p>
            <h2 id="auth-title" data-auth-title>Login</h2>
            @if ($next === 'booking')
                <p class="auth-note">Login is required to request a booking. The studio confirms availability after reviewing your request.</p>
            @elseif ($next === 'ai-services')
                <p class="auth-note">Login is required to enter AI Services. AI processing is not connected yet; the workspace will explain current availability after sign-in.</p>
            @endif
            @if (session('google_error'))<div class="form-error" role="alert">{{ session('google_error') }}</div>@endif
            @if (session('admin_logged_out'))<div class="form-success" role="status">{{ session('admin_logged_out') }}</div>@endif
            @if ($errors->any())<div class="form-error" role="alert">{{ $errors->first() }}</div>@endif
            <div class="auth-feedback" data-auth-feedback role="status" hidden></div>
            <form class="form-stack" method="post" action="{{ route('login.store') }}" data-auth-form data-login-url="{{ url('/api/auth/login') }}" data-register-url="{{ url('/api/auth/register') }}" data-forgot-url="{{ url('/api/auth/forgot-password') }}" data-reset-url="{{ url('/api/auth/reset-password') }}" data-session-url="{{ route('customer.session') }}" data-csrf="{{ csrf_token() }}">
                @csrf
                <label class="field" data-auth-field="name" hidden>Full name<input name="name" autocomplete="name" maxlength="255"></label>
                <label class="field" data-auth-field="email">Email address<input name="email" type="email" autocomplete="email" value="{{ $mode === 'reset' ? request('email') : '' }}" required></label>
                <label class="field" data-auth-field="phone" hidden>Phone number<input name="phone" type="tel" autocomplete="tel" maxlength="40"></label>
                <label class="field" data-auth-field="address" hidden>Address<textarea name="address" autocomplete="street-address" rows="2" maxlength="2000"></textarea></label>
                <label class="field" data-auth-field="password">Password<input name="password" type="password" autocomplete="current-password" required></label>
                <label class="field" data-auth-field="password_confirmation" hidden>Confirm password<input name="password_confirmation" type="password" autocomplete="new-password"></label>
                <input name="token" type="hidden" value="{{ $mode === 'reset' ? request('token') : '' }}">
                <button class="button" type="submit" data-auth-submit>Login <span aria-hidden="true">&rarr;</span></button>
            </form>
            <div class="auth-secondary-actions">
                <button class="text-button" type="button" data-auth-mode="forgot">Forgot password?</button>
                <button class="text-button" type="button" data-auth-mode="register">Create an account</button>
                <button class="text-button" type="button" data-auth-mode="login" hidden>Back to login</button>
            </div>
            @if(config('services.google.client_id') && config('services.google.client_secret'))
                <button class="google-button" type="button" data-google-login data-url="{{ route('customer.google.redirect') }}">Continue with Google</button>
            @else
                <button class="google-button" type="button" disabled aria-disabled="true">Google Sign-In unavailable</button>
                <p class="auth-note">Google OAuth is not configured. Use email and password to sign in or create an account.</p>
            @endif
            <p class="auth-admin-note">Customers and PCS administrators use this secure sign-in form.</p>
        </section>
    </div>
</section>
@endsection
