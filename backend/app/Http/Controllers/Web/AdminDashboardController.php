<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CustomerAiProject;
use App\Models\CustomerBooking;
use App\Models\CustomerOrder;
use App\Models\CustomerSupportTicket;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $statistics = [
            'customers' => User::query()->where('role', 'user')->count(),
            'bookings' => CustomerBooking::query()->count(),
            'pending_bookings' => CustomerBooking::query()->whereIn('status', ['new', 'pending'])->count(),
            'orders' => CustomerOrder::query()->count(),
            'pending_orders' => CustomerOrder::query()->where('status', 'confirmed')->count(),
            'active_orders' => CustomerOrder::query()->whereIn('status', ['confirmed', 'in_progress', 'waiting_for_customer'])->count(),
            'projects' => CustomerAiProject::query()->count(),
            'pending_projects' => CustomerAiProject::query()->whereIn('status', ['submitted', 'in_progress'])->count(),
            'active_ai_requests' => CustomerAiProject::query()->whereIn('status', ['submitted', 'in_progress'])->count(),
            'open_support_tickets' => CustomerSupportTicket::query()->whereIn('status', ['open', 'in_progress'])->count(),
        ];

        $recentBookings = CustomerBooking::with('customer:id,name,email')->latest()->take(5)->get();
        $pendingBookings = CustomerBooking::with('customer:id,name,email')
            ->whereIn('status', ['new', 'pending'])
            ->latest()
            ->take(5)
            ->get();
        $recentOrders = CustomerOrder::with(['booking:id,service_name', 'customer:id,name,email'])->latest()->take(5)->get();
        $activeAiProjects = CustomerAiProject::with('customer:id,name,email')
            ->whereIn('status', ['submitted', 'in_progress'])
            ->latest()
            ->take(5)
            ->get();
        $openSupportTickets = CustomerSupportTicket::with('customer:id,name,email')
            ->whereIn('status', ['open', 'in_progress'])
            ->latest()
            ->take(5)
            ->get();
        $recentCustomers = User::query()->where('role', 'user')->latest()->take(5)->get(['id', 'name', 'email', 'created_at']);

        return view('admin.dashboard', compact(
            'statistics',
            'recentBookings',
            'pendingBookings',
            'recentOrders',
            'activeAiProjects',
            'openSupportTickets',
            'recentCustomers',
        ));
    }
}
