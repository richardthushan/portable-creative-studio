<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CustomerSupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerSupportController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = $request->user()->supportTickets()->latest()->paginate(10);

        return view('customer.support', ['tickets' => $tickets, 'categories' => CustomerSupportTicket::CATEGORIES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'in:'.implode(',', array_keys(CustomerSupportTicket::CATEGORIES))],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        $ticket = $request->user()->supportTickets()->create($data + ['status' => 'open']);

        return redirect()->route('customer.support.show', $ticket)->with('ticket_submitted', 'Your support request was submitted.');
    }

    public function show(Request $request, int $ticket): View
    {
        $ticket = $request->user()->supportTickets()->with('replies.author')->findOrFail($ticket);

        return view('customer.support-ticket', compact('ticket'));
    }
}
