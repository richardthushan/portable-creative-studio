<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class CustomerAuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'address' => ['required', 'string', 'max:2000'],
            'phone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = User::create($data + ['role' => 'user']);

        return $this->authenticated($user, 'Account created successfully.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (!$user || $user->role !== 'user' || !Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'The provided credentials are incorrect.'], 422);
        }

        return $this->authenticated($user, 'Login successful.');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        // Avoid leaking accounts and don't treat Laravel's default log mailer as delivery.
        if (config('mail.default') === 'log' || config('mail.default') === 'array') {
            return response()->json(['message' => 'Password reset email is unavailable until a delivery mail service is configured.'], 503);
        }

        $status = Password::sendResetLink($request->only('email'));
        if ($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER) {
            return response()->json(['message' => 'If an account matches that email, a password reset link has been sent.']);
        }

        return response()->json(['message' => 'Unable to send a password reset link right now. Please try again later.'], 503);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => 'Password reset successfully.'])
            : response()->json(['message' => 'This reset link is invalid or expired. Please request a new one.'], 422);
    }

    public function google()
    {
        return response()->json(['message' => 'Google sign-in is not configured. Add a verified Google OAuth token verifier and client configuration before enabling it.'], 503);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logged out successfully.']);
    }

    private function authenticated(User $user, string $message)
    {
        $user->tokens()->where('name', 'customer-token')->delete();
        $token = $user->createToken('customer-token')->plainTextToken;

        return response()->json([
            'message' => $message,
            'data' => [
                'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'address' => $user->address, 'phone' => $user->phone],
                'token' => $token,
            ],
        ]);
    }
}
