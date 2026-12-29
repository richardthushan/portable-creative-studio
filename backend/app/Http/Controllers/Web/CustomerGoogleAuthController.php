<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class CustomerGoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->with('google_error', 'Google sign-in is not configured yet.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->with('google_error', 'Google sign-in is not configured yet.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->with('google_error', 'Google sign-in could not be verified. Please try again.');
        }

        $profile = $googleUser->getRaw();
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $name = trim((string) $googleUser->getName());
        $emailVerified = filter_var(
            $profile['email_verified'] ?? $profile['verified_email'] ?? false,
            FILTER_VALIDATE_BOOLEAN,
        );

        if (! $emailVerified || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
            return redirect()->route('login')->with('google_error', 'Google did not return a verified email and name.');
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user && $user->role !== 'user') {
            return redirect()->route('login')->with('google_error', 'This email is not registered as a customer account.');
        }

        if (! $user) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Str::random(64),
                    'role' => 'user',
                    'email_verified_at' => now(),
                ],
            );
        } elseif (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if ($user->role !== 'user') {
            return redirect()->route('login')->with('google_error', 'This email is not registered as a customer account.');
        }

        if (! filled($user->address) || ! filled($user->phone)) {
            $request->session()->put('pending_google_profile_user_id', $user->getKey());

            return redirect()->route('customer.profile.complete');
        }

        return $this->loginCustomer($request, $user);
    }

    public function showProfileCompletion(Request $request): RedirectResponse|\Illuminate\View\View
    {
        $pendingUserId = $request->session()->get('pending_google_profile_user_id');
        $user = $pendingUserId ? User::find($pendingUserId) : null;

        if (! $user || $user->role !== 'user') {
            $request->session()->forget('pending_google_profile_user_id');

            return redirect()->route('login')->with('google_error', 'Please continue with Google to complete your customer profile.');
        }

        if (filled($user->address) && filled($user->phone)) {
            return $this->loginCustomer($request, $user);
        }

        return view('customer.complete-profile', compact('user'));
    }

    public function completeProfile(Request $request): RedirectResponse
    {
        $pendingUserId = $request->session()->get('pending_google_profile_user_id');
        $user = $pendingUserId ? User::find($pendingUserId) : null;

        if (! $user || $user->role !== 'user') {
            $request->session()->forget('pending_google_profile_user_id');

            return redirect()->route('login')->with('google_error', 'Please continue with Google to complete your customer profile.');
        }

        $data = $request->validate([
            'address' => ['required', 'string', 'max:2000'],
            'phone' => ['required', 'string', 'max:40'],
        ]);

        $user->forceFill($data)->save();

        return $this->loginCustomer($request, $user);
    }

    private function loginCustomer(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'user' && filled($user->address) && filled($user->phone), 403);

        $request->session()->forget('pending_google_profile_user_id');
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('customer.dashboard');
    }
}
