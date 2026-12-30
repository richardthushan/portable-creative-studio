<?php

use App\Http\Controllers\Web\CustomerBookingController;
use App\Http\Controllers\Web\CustomerDashboardController;
use App\Http\Controllers\Web\CustomerFileController;
use App\Http\Controllers\Web\CustomerSupportController;
use App\Http\Controllers\Web\CustomerAiProjectController;
use App\Http\Controllers\Web\CustomerOrderController;
use App\Http\Controllers\Web\CustomerGoogleAuthController;
use App\Http\Controllers\Web\AdminAuthController;
use App\Http\Controllers\Web\AdminDashboardController;
use App\Http\Controllers\Web\AdminManagementController;
use App\Http\Controllers\Web\AdminPortaConfigurationController;
use App\Http\Controllers\Web\AdminPortfolioController;
use App\Http\Controllers\Web\UnifiedLoginController;
use App\Http\Middleware\CustomerOnly;
use App\Http\Middleware\AdminWebOnly;
use App\Models\PortfolioItem;
use App\Models\PortfolioMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $services = config('creative_services');
    unset($services['ai-services']);

    return view('public.home', compact('services'));
})->name('home');

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.store');
Route::post('/login', [UnifiedLoginController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::middleware(AdminWebOnly::class)->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/customers', [AdminManagementController::class, 'customers'])->name('customers.index');
    Route::get('/customers/{customer}', [AdminManagementController::class, 'customer'])->whereNumber('customer')->name('customers.show');
    Route::get('/bookings', [AdminManagementController::class, 'bookings'])->name('bookings.index');
    Route::patch('/bookings/{booking}', [AdminManagementController::class, 'updateBooking'])->whereNumber('booking')->name('bookings.update');
    Route::post('/bookings/{booking}/confirm', [AdminManagementController::class, 'confirmBooking'])->whereNumber('booking')->name('bookings.confirm');
    Route::get('/orders', [AdminManagementController::class, 'orders'])->name('orders.index');
    Route::get('/orders/{order}', [AdminManagementController::class, 'order'])->whereNumber('order')->name('orders.show');
    Route::patch('/orders/{order}', [AdminManagementController::class, 'updateOrder'])->whereNumber('order')->name('orders.update');
    Route::get('/ai-projects', [AdminManagementController::class, 'projects'])->name('projects.index');
    Route::get('/ai-projects/{project}', [AdminManagementController::class, 'project'])->whereNumber('project')->name('projects.show');
    Route::patch('/ai-projects/{project}', [AdminManagementController::class, 'updateProject'])->whereNumber('project')->name('projects.update');
    Route::get('/ai-projects/{project}/files/{file}', [AdminManagementController::class, 'downloadProjectFile'])->whereNumber('project')->whereNumber('file')->name('projects.files.download');
    Route::get('/ai-projects/{project}/result', [AdminManagementController::class, 'downloadProjectResult'])->whereNumber('project')->name('projects.result.download');
    Route::get('/support', [AdminManagementController::class, 'tickets'])->name('support.index');
    Route::get('/support/{ticket}', [AdminManagementController::class, 'ticket'])->whereNumber('ticket')->name('support.show');
    Route::patch('/support/{ticket}', [AdminManagementController::class, 'updateTicket'])->whereNumber('ticket')->name('support.update');
    Route::get('/customer-files', [AdminManagementController::class, 'files'])->name('files.index');
    Route::get('/customer-files/{file}/download', [AdminManagementController::class, 'downloadFile'])->whereNumber('file')->name('files.download');
    Route::get('/portfolio', [AdminPortfolioController::class, 'index'])->name('portfolio.index');
    Route::get('/portfolio/create', [AdminPortfolioController::class, 'create'])->name('portfolio.create');
    Route::post('/portfolio', [AdminPortfolioController::class, 'store'])->name('portfolio.store');
    Route::get('/portfolio/{item}/edit', [AdminPortfolioController::class, 'edit'])->whereNumber('item')->name('portfolio.edit');
    Route::put('/portfolio/{item}', [AdminPortfolioController::class, 'update'])->whereNumber('item')->name('portfolio.update');
    Route::delete('/portfolio/{item}', [AdminPortfolioController::class, 'destroy'])->whereNumber('item')->name('portfolio.destroy');
    Route::patch('/portfolio/{item}/publish', [AdminPortfolioController::class, 'togglePublish'])->whereNumber('item')->name('portfolio.publish');
    Route::delete('/portfolio/{item}/media/{media}', [AdminPortfolioController::class, 'destroyMedia'])->whereNumber('item')->whereNumber('media')->name('portfolio.media.destroy');
    Route::post('/portfolio/{item}/media', [AdminPortfolioController::class, 'uploadMedia'])->whereNumber('item')->name('portfolio.media.store');
    Route::put('/portfolio/{item}/media/{media}', [AdminPortfolioController::class, 'updateMedia'])->whereNumber('item')->whereNumber('media')->name('portfolio.media.update');
    Route::patch('/portfolio/{item}/media/{media}/publish', [AdminPortfolioController::class, 'toggleMediaPublish'])->whereNumber('item')->whereNumber('media')->name('portfolio.media.publish');
    Route::patch('/portfolio/{item}/media/{media}/cover', [AdminPortfolioController::class, 'setCover'])->whereNumber('item')->whereNumber('media')->name('portfolio.media.cover');
    Route::get('/portfolio/media/{media}/preview', [AdminPortfolioController::class, 'previewMedia'])->whereNumber('media')->name('portfolio.media.preview');
    Route::get('/notifications', [AdminManagementController::class, 'notifications'])->name('notifications.index');
    Route::get('/settings', [AdminManagementController::class, 'settings'])->name('settings.index');
    Route::put('/settings', [AdminManagementController::class, 'updateSettings'])->name('settings.update');
    Route::post('/porta/openai/verify', [AdminPortaConfigurationController::class, 'verifyOpenAi'])->middleware('throttle:5,1')->name('porta.openai.verify');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
});

Route::get('/services/{service}', function (string $service) {
    $services = config('creative_services');
    $serviceKey = $service === 'printing' ? 'printing-albums' : $service;
    abort_unless(isset($services[$serviceKey]) && $serviceKey !== 'ai-services', 404);

    $projects = collect();
    $categorySlugs = $services[$serviceKey]['portfolio_category_slugs'];
    if ($categorySlugs && Schema::hasTable('portfolio_items') && Schema::hasTable('portfolio_categories')) {
        $projects = PortfolioItem::with(['category', 'media' => fn ($query) => $query->where('is_published', true)])
            ->where('is_published', true)
            ->where(fn ($query) => $query->whereNotNull('image_path')->orWhereHas('media', fn ($media) => $media->where('is_published', true)))
            ->whereHas('category', fn ($query) => $query->whereIn('slug', $categorySlugs))
            ->orderBy('display_order')
            ->get()
            ->values();
    }

    return view('public.service', [
        'serviceSlug' => $serviceKey,
        'service' => $services[$serviceKey],
        'projects' => $projects,
    ]);
})->name('services.show');

Route::get('/services/{service}/portfolio/{item}', function (string $service, PortfolioItem $item) {
    $services = config('creative_services');
    $serviceKey = $service === 'printing' ? 'printing-albums' : $service;
    abort_unless(isset($services[$serviceKey]) && $serviceKey !== 'ai-services', 404);
    abort_unless($item->is_published && ($item->image_path || $item->publishedMedia()->exists()) && $item->category && in_array($item->category->slug, $services[$serviceKey]['portfolio_category_slugs'], true), 404);
    $item->load(['category', 'media' => fn ($query) => $query->where('is_published', true)]);

    return view('public.portfolio-project', ['service' => $services[$serviceKey], 'serviceSlug' => $serviceKey, 'item' => $item]);
})->whereNumber('item')->name('services.portfolio.show');

Route::get('/portfolio/media/{media}', function (PortfolioMedia $media) {
    abort_unless($media->is_published && $media->item()->where('is_published', true)->exists(), 404);
    abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($media->path), 404);

    return \Illuminate\Support\Facades\Storage::disk('local')->response($media->path, null, [
        'Content-Type' => $media->mime_type,
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control' => 'no-store',
    ]);
})->whereNumber('media')->name('portfolio.media.public');

Route::get('/login', function (Request $request) {
    $next = $request->query('next');
    if (!in_array($next, ['booking', 'ai-services', 'dashboard'], true)) {
        $intendedPath = parse_url((string) $request->session()->get('url.intended'), PHP_URL_PATH);
        $next = match ($intendedPath) {
            '/booking' => 'booking',
            '/ai-services' => 'ai-services',
            default => 'dashboard',
        };
    }

    $services = config('creative_services');
    $intendedUrl = (string) $request->session()->get('url.intended');
    $intendedQuery = [];
    parse_str((string) parse_url($intendedUrl, PHP_URL_QUERY), $intendedQuery);
    $selectedService = $request->query('service', $intendedQuery['service'] ?? null);
    abort_if($selectedService && !isset($services[$selectedService]), 404);

    if (Auth::guard('web')->check()) {
        if (Auth::guard('web')->user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return match ($next) {
            'booking' => redirect()->route('booking.create', array_filter(['service' => $selectedService])),
            'ai-services' => redirect()->route('ai-services'),
            default => redirect()->route('customer.dashboard'),
        };
    }

    return view('customer.auth', [
        'mode' => 'login',
        'next' => $next,
        'selectedService' => $selectedService,
    ]);
})->name('login');

Route::get('/register', function () {
    if (Auth::guard('web')->check()) {
        return Auth::guard('web')->user()->role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('customer.dashboard');
    }

    return view('customer.auth', [
        'mode' => 'register',
        'next' => 'dashboard',
        'selectedService' => null,
    ]);
})->name('register');

Route::get('/auth/google', [CustomerGoogleAuthController::class, 'redirect'])->name('customer.google.redirect');
Route::get('/auth/google/callback', [CustomerGoogleAuthController::class, 'callback'])->name('customer.google.callback');
Route::get('/customer/complete-profile', [CustomerGoogleAuthController::class, 'showProfileCompletion'])->name('customer.profile.complete');
Route::post('/customer/complete-profile', [CustomerGoogleAuthController::class, 'completeProfile'])->name('customer.profile.complete.store');

Route::get('/reset-password', function (Request $request) {
    return view('customer.auth', [
        'mode' => 'reset',
        'next' => 'home',
        'selectedService' => null,
    ]);
})->name('customer.password-reset');

// Bridge a verified Sanctum bearer login to Laravel's web session for protected pages.
Route::post('/customer/session', function (Request $request) {
    $user = $request->user();
    abort_unless($user && $user->role === 'user', 403);

    $accessToken = $user->currentAccessToken();
    if ($accessToken && method_exists($accessToken, 'getKey')) {
        $request->session()->put('customer_token_id', $accessToken->getKey());
    }

    Auth::guard('web')->login($user);
    $request->session()->regenerate();

    return response()->json(['message' => 'Customer session started.']);
})->middleware('auth:sanctum')->name('customer.session');

Route::middleware(['auth', CustomerOnly::class])->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('customer.dashboard');
    Route::get('/customer/dashboard', fn () => redirect()->route('customer.dashboard'))->name('customer.dashboard.legacy');
    Route::get('/dashboard/bookings', [CustomerDashboardController::class, 'bookings'])->name('customer.bookings');
    Route::get('/dashboard/ai-projects', [CustomerAiProjectController::class, 'index'])->name('customer.ai-projects');
    Route::post('/dashboard/ai-projects', [CustomerAiProjectController::class, 'store'])->name('customer.ai-projects.store');
    Route::post('/dashboard/ai-projects/{project}/messages', [CustomerAiProjectController::class, 'storeMessage'])->whereNumber('project')->name('customer.ai-projects.messages.store');
    Route::put('/dashboard/ai-projects/{project}/messages/{message}', [CustomerAiProjectController::class, 'updateMessage'])->whereNumber('project')->whereNumber('message')->name('customer.ai-projects.messages.update');
    Route::get('/dashboard/ai-projects/{project}/files/{file}/preview', [CustomerAiProjectController::class, 'previewFile'])->whereNumber('project')->whereNumber('file')->name('customer.ai-projects.files.preview');
    Route::get('/dashboard/ai-projects/{project}/files/{file}', [CustomerAiProjectController::class, 'downloadFile'])->whereNumber('project')->whereNumber('file')->name('customer.ai-projects.files.download');
    Route::get('/dashboard/ai-projects/{project}/result', [CustomerAiProjectController::class, 'downloadResult'])->whereNumber('project')->name('customer.ai-projects.result');
    Route::get('/dashboard/orders', [CustomerOrderController::class, 'index'])->name('customer.orders');
    Route::get('/dashboard/orders/{order}', [CustomerOrderController::class, 'show'])->whereNumber('order')->name('customer.orders.show');
    Route::get('/dashboard/uploads', [CustomerDashboardController::class, 'uploads'])->name('customer.uploads');
    Route::post('/dashboard/uploads', [CustomerFileController::class, 'store'])->name('customer.uploads.store');
    Route::get('/dashboard/uploads/{file}/download', [CustomerFileController::class, 'download'])->whereNumber('file')->name('customer.uploads.download');
    Route::get('/dashboard/payments', [CustomerDashboardController::class, 'payments'])->name('customer.payments');
    Route::get('/dashboard/notifications', [CustomerDashboardController::class, 'notifications'])->name('customer.notifications');
    Route::get('/dashboard/profile', [CustomerDashboardController::class, 'profile'])->name('customer.profile');
    Route::put('/dashboard/profile', [CustomerDashboardController::class, 'updateProfile'])->name('customer.profile.update');
    Route::get('/dashboard/support', [CustomerSupportController::class, 'index'])->name('customer.support');
    Route::post('/dashboard/support', [CustomerSupportController::class, 'store'])->name('customer.support.store');
    Route::get('/dashboard/support/{ticket}', [CustomerSupportController::class, 'show'])->whereNumber('ticket')->name('customer.support.show');

    Route::get('/booking', function (Request $request) {
        $services = config('creative_services');
        unset($services['ai-services']);
        $selectedService = $request->query('service');
        abort_if($selectedService && !isset($services[$selectedService]), 404);

        return view('customer.booking', compact('services', 'selectedService'));
    })->name('booking.create');

    Route::post('/booking', [CustomerBookingController::class, 'store'])->name('booking.store');

    Route::get('/ai-services', function () {
        return view('customer.ai-services');
    })->name('ai-services');

    Route::post('/customer/logout', function (Request $request) {
        $user = $request->user();
        $tokenId = $request->session()->pull('customer_token_id');
        if ($user && $tokenId) {
            $user->tokens()->whereKey($tokenId)->delete();
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('customer.logout');
});
