<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $customer = $request->user();
        $bookingCount = $customer->customerBookings()->count();
        $bookings = $customer->customerBookings()->latest()->take(5)->get();
        $notifications = $customer->notifications()->latest()->take(5)->get();

        return view('customer.dashboard', compact('customer', 'bookingCount', 'bookings', 'notifications'));
    }

    public function bookings(Request $request): View
    {
        $bookings = $request->user()->customerBookings()->latest()->paginate(15);

        return view('customer.bookings', compact('bookings'));
    }

    public function uploads(Request $request): View
    {
        $files = $request->user()->customerFiles()->latest()->paginate(15);

        return view('customer.uploads', compact('files'));
    }

    public function payments(): View
    {
        return view('customer.payments');
    }

    public function notifications(Request $request): View
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);

        return view('customer.notifications', compact('notifications'));
    }

    public function profile(Request $request): View
    {
        return view('customer.profile', ['customer' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $customer = $request->user();
        $normalizedEmail = mb_strtolower(trim((string) $request->input('email')));
        $request->merge(['email' => $normalizedEmail]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer->id)],
            'address' => ['required', 'string', 'max:2000'],
            'phone' => ['required', 'string', 'max:40'],
            'current_password' => ['nullable', 'string'],
        ]);

        if (mb_strtolower($data['email']) !== mb_strtolower($customer->email)
            && ! Hash::check((string) ($data['current_password'] ?? ''), $customer->password)) {
            return back()->withErrors(['current_password' => 'Enter your current password to change your email address.'])->withInput($request->except('current_password'));
        }

        $emailInUse = $customer->newQuery()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->where('id', '<>', $customer->getKey())
            ->exists();
        if ($emailInUse) {
            return back()->withErrors(['email' => 'That email address is already in use.'])->withInput($request->except('current_password'));
        }

        unset($data['current_password']);
        $customer->forceFill($data)->save();

        return redirect()->route('customer.profile')->with('profile_saved', 'Your profile was updated.');
    }

}
