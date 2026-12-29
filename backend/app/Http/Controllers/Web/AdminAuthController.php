<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    public function showLogin(): RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return Auth::guard('web')->user()->role === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('customer.dashboard');
        }

        return redirect()->route('login');
    }

    public function login(Request $request): RedirectResponse
    {
        return redirect()->route('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('admin_logged_out', 'You have been signed out.');
    }
}
