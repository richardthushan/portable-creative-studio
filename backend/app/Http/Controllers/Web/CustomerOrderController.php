<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->customerOrders()->with('booking')->latest()->paginate(15);

        return view('customer.orders', compact('orders'));
    }

    public function show(Request $request, int $order): View
    {
        $order = $request->user()->customerOrders()->with(['booking', 'updates'])->findOrFail($order);

        return view('customer.order', compact('order'));
    }
}
