<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\AdminCustomerRequestController;
use App\Http\Controllers\Api\AdminOrderController;
use App\Models\CustomerAiProject;
use App\Models\CustomerBooking;
use App\Models\CustomerFile;
use App\Models\CustomerOrder;
use App\Models\CustomerSupportTicket;
use App\Models\PortfolioItem;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminManagementController extends Controller
{
    private const SETTINGS = [
        'business_name' => ['label' => 'Business name', 'max' => 160],
        'tagline' => ['label' => 'Tagline', 'max' => 255],
        'phone' => ['label' => 'Phone', 'max' => 40],
        'whatsapp_number' => ['label' => 'WhatsApp number', 'max' => 40],
        'email' => ['label' => 'Public email', 'max' => 160],
        'address' => ['label' => 'Address', 'max' => 500],
        'facebook_url' => ['label' => 'Facebook URL', 'max' => 500],
        'instagram_url' => ['label' => 'Instagram URL', 'max' => 500],
        'tiktok_url' => ['label' => 'TikTok URL', 'max' => 500],
        'youtube_url' => ['label' => 'YouTube URL', 'max' => 500],
        'ai_trial_text' => ['label' => 'AI trial text', 'max' => 160],
        'ai_monthly_price' => ['label' => 'AI monthly price', 'max' => 40],
        'currency' => ['label' => 'Currency', 'max' => 8],
        'album_page_price' => ['label' => 'Album page price', 'max' => 40],
    ];

    public function customers(Request $request): View
    {
        $query = User::query()->where('role', 'user')->withCount(['customerBookings', 'customerOrders', 'aiProjects', 'supportTickets']);
        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
        }

        return view('admin.manage.index', ['type' => 'customers', 'title' => 'Customers', 'records' => $query->latest()->paginate(20)->withQueryString()]);
    }

    public function customer(int $customer): View
    {
        $customer = User::query()->where('role', 'user')->with([
            'customerBookings' => fn ($q) => $q->latest()->limit(10),
            'customerOrders' => fn ($q) => $q->with('booking')->latest()->limit(10),
            'aiProjects' => fn ($q) => $q->latest()->limit(10),
            'supportTickets' => fn ($q) => $q->latest()->limit(10),
        ])->findOrFail($customer);

        return view('admin.manage.show', ['type' => 'customer', 'record' => $customer]);
    }

    public function bookings(Request $request): View
    {
        $query = CustomerBooking::with('customer:id,name,email', 'order');
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('service_name', 'like', '%'.$search.'%')->orWhereHas('customer', fn ($u) => $u->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')));
        }

        return view('admin.manage.index', ['type' => 'bookings', 'title' => 'Bookings', 'records' => $query->latest()->paginate(20)->withQueryString(), 'statuses' => ['new', 'pending', 'confirmed', 'cancelled', 'rejected']]);
    }

    public function updateBooking(Request $request, int $booking): RedirectResponse
    {
        $record = CustomerBooking::findOrFail($booking);
        $data = $request->validate(['status' => ['required', Rule::in(['new', 'pending', 'confirmed', 'cancelled', 'rejected'])]]);
        if ($data['status'] === 'confirmed') {
            return $this->confirmBooking($request, $booking);
        }
        $record->update($data);

        return back()->with('status', 'Booking status updated.');
    }

    public function confirmBooking(Request $request, int $booking): RedirectResponse
    {
        app(AdminOrderController::class)->confirmBooking($booking);

        return back()->with('status', 'Booking confirmed and linked to its order.');
    }

    public function orders(Request $request): View
    {
        $query = CustomerOrder::with('booking', 'customer:id,name,email');
        if ($status = $request->query('status')) $query->where('status', $status);
        if ($search = trim((string) $request->query('q'))) $query->where(fn ($q) => $q->where('reference', 'like', '%'.$search.'%')->orWhereHas('customer', fn ($u) => $u->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')));

        return view('admin.manage.index', ['type' => 'orders', 'title' => 'Orders', 'records' => $query->latest()->paginate(20)->withQueryString(), 'statuses' => CustomerOrder::STATUSES]);
    }

    public function order(int $order): View
    {
        return view('admin.manage.show', ['type' => 'order', 'record' => CustomerOrder::with('booking', 'customer:id,name,email', 'updates.staff:id,name')->findOrFail($order)]);
    }

    public function updateOrder(Request $request, int $order): RedirectResponse
    {
        $record = CustomerOrder::findOrFail($order);
        $data = $request->validate([
            'status' => ['required', Rule::in(CustomerOrder::STATUSES)],
            'progress' => ['required', 'integer', 'between:0,100'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:today'],
            'customer_notes' => ['nullable', 'string', 'max:5000'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);
        app(AdminOrderController::class)->update($request, $order);

        return redirect()->route('admin.orders.show', $record)->with('status', 'Order updated.');
    }

    public function projects(Request $request): View
    {
        $query = CustomerAiProject::with('customer:id,name,email', 'files')->withCount('messages');
        if ($status = $request->query('status')) $query->where('status', $status);
        if ($search = trim((string) $request->query('q'))) $query->where(fn ($q) => $q->where('instructions', 'like', '%'.$search.'%')->orWhereHas('customer', fn ($u) => $u->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')));

        return view('admin.manage.index', ['type' => 'projects', 'title' => 'AI Projects', 'records' => $query->latest()->paginate(20)->withQueryString(), 'statuses' => ['submitted', 'in_progress', 'completed', 'rejected']]);
    }

    public function project(int $project): View
    {
        return view('admin.manage.show', ['type' => 'project', 'record' => CustomerAiProject::with('customer:id,name,email', 'files.revisions', 'messages.author:id,name,role')->findOrFail($project)]);
    }

    public function updateProject(Request $request, int $project): RedirectResponse
    {
        $record = CustomerAiProject::findOrFail($project);
        app(AdminCustomerRequestController::class)->updateProject($request, $project);

        return redirect()->route('admin.projects.show', $record)->with('status', 'AI project updated. No AI edit was run.');
    }

    public function downloadProjectFile(int $project, int $file): StreamedResponse
    {
        $record = CustomerAiProject::findOrFail($project)->files()->findOrFail($file);
        abort_unless(Storage::disk('local')->exists($record->path), 404);

        return Storage::disk('local')->download($record->path, $record->original_name);
    }

    public function downloadProjectResult(int $project): StreamedResponse
    {
        $record = CustomerAiProject::findOrFail($project);
        abort_unless($record->status === 'completed' && $record->result_path && $record->result_name, 404);
        abort_unless(Storage::disk('local')->exists($record->result_path), 404);

        return Storage::disk('local')->download($record->result_path, $record->result_name);
    }

    public function tickets(Request $request): View
    {
        $query = CustomerSupportTicket::with('customer:id,name,email')->withCount('replies');
        if ($status = $request->query('status')) $query->where('status', $status);
        if ($search = trim((string) $request->query('q'))) $query->where(fn ($q) => $q->where('subject', 'like', '%'.$search.'%')->orWhereHas('customer', fn ($u) => $u->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')));

        return view('admin.manage.index', ['type' => 'support', 'title' => 'Support Tickets', 'records' => $query->latest()->paginate(20)->withQueryString(), 'statuses' => ['open', 'in_progress', 'resolved', 'closed']]);
    }

    public function ticket(int $ticket): View
    {
        return view('admin.manage.show', ['type' => 'ticket', 'record' => CustomerSupportTicket::with('customer:id,name,email', 'replies.author:id,name,role')->findOrFail($ticket)]);
    }

    public function updateTicket(Request $request, int $ticket): RedirectResponse
    {
        $record = CustomerSupportTicket::findOrFail($ticket);
        app(AdminCustomerRequestController::class)->updateTicket($request, $ticket);

        return redirect()->route('admin.support.show', $record)->with('status', 'Support ticket updated.');
    }

    public function files(Request $request): View
    {
        $query = CustomerFile::with('customer:id,name,email');
        if ($search = trim((string) $request->query('q'))) $query->where(fn ($q) => $q->where('original_name', 'like', '%'.$search.'%')->orWhereHas('customer', fn ($u) => $u->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')));

        return view('admin.manage.index', ['type' => 'files', 'title' => 'Customer Files', 'records' => $query->latest()->paginate(25)->withQueryString()]);
    }

    public function downloadFile(int $file): StreamedResponse
    {
        $record = CustomerFile::findOrFail($file);
        abort_unless(Storage::disk('local')->exists($record->path), 404);

        return Storage::disk('local')->download($record->path, $record->original_name);
    }

    public function portfolio(Request $request): View
    {
        $query = PortfolioItem::with('category');
        if ($request->query('status') === 'published') $query->where('is_published', true);
        if ($request->query('status') === 'draft') $query->where('is_published', false);
        if ($search = trim((string) $request->query('q'))) $query->where(fn ($q) => $q->where('title', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%'));

        return view('admin.manage.index', ['type' => 'portfolio', 'title' => 'Portfolio / Our Work', 'records' => $query->orderBy('display_order')->latest()->paginate(25)->withQueryString()]);
    }

    public function notifications(Request $request): View
    {
        return view('admin.manage.index', ['type' => 'notifications', 'title' => 'Notifications', 'records' => $request->user()->notifications()->latest()->paginate(25)]);
    }

    public function settings(): View
    {
        $stored = SiteSetting::query()->whereIn('key', array_keys(self::SETTINGS))->pluck('value', 'key');

        return view('admin.settings.index', ['settings' => self::SETTINGS, 'values' => $stored]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (self::SETTINGS as $key => $setting) {
            $rules['settings.'.$key] = ['nullable', 'string', 'max:'.$setting['max']];
            if (str_ends_with($key, '_url')) $rules['settings.'.$key][] = 'url';
            if ($key === 'email') $rules['settings.'.$key][] = 'email';
            if (in_array($key, ['ai_monthly_price', 'album_page_price'], true)) $rules['settings.'.$key][] = 'numeric';
        }
        $data = $request->validate($rules);
        foreach ($data['settings'] ?? [] as $key => $value) {
            if (! array_key_exists($key, self::SETTINGS)) continue;
            SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'string']);
        }

        return back()->with('status', 'Public site settings saved.');
    }

}
