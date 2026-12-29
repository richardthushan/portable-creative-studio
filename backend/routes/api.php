<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\PortfolioController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\SiteSettingController;

use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\AdminEnquiryController;
use App\Http\Controllers\Api\AdminServiceController;
use App\Http\Controllers\Api\AdminPortfolioController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\AdminCustomerRequestController;
use App\Http\Controllers\Api\AdminOrderController;


/*
|--------------------------------------------------------------------------
| Admin Login
|--------------------------------------------------------------------------
*/

Route::post('/admin/login', [
    AdminAuthController::class,
    'login'
]);

// Customer authentication is separate from admin token authentication.
Route::post('/auth/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/auth/login', [CustomerAuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/auth/forgot-password', [CustomerAuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('/auth/reset-password', [CustomerAuthController::class, 'resetPassword'])->middleware('throttle:5,1');
Route::post('/auth/google', [CustomerAuthController::class, 'google'])->middleware('throttle:10,1');
Route::middleware(['auth:sanctum'])->post('/auth/logout', [CustomerAuthController::class, 'logout']);


/*
|--------------------------------------------------------------------------
| Protected Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'admin'])->group(function () {

    Route::get('/admin/customer-bookings/pending-confirmation', [AdminOrderController::class, 'bookings']);
    Route::post('/admin/customer-bookings/{booking}/confirm', [AdminOrderController::class, 'confirmBooking'])->whereNumber('booking');
    Route::get('/admin/customer-orders', [AdminOrderController::class, 'orders']);
    Route::patch('/admin/customer-orders/{order}', [AdminOrderController::class, 'update'])->whereNumber('order');

    Route::get('/admin/customer-support/tickets', [AdminCustomerRequestController::class, 'tickets']);
    Route::patch('/admin/customer-support/tickets/{ticket}', [AdminCustomerRequestController::class, 'updateTicket'])->whereNumber('ticket');
    Route::get('/admin/customer-ai-projects', [AdminCustomerRequestController::class, 'projects']);
    Route::patch('/admin/customer-ai-projects/{project}', [AdminCustomerRequestController::class, 'updateProject'])->whereNumber('project');

    // Logout
    Route::post('/admin/logout', [
        AdminAuthController::class,
        'logout'
    ]);


    // Enquiries
    Route::get('/admin/enquiries', [
        AdminEnquiryController::class,
        'index'
    ]);

    Route::patch('/admin/enquiries/{id}/status', [
        AdminEnquiryController::class,
        'updateStatus'
    ]);


    // Services
    Route::get('/admin/services', [
        AdminServiceController::class,
        'index'
    ]);

    Route::post('/admin/services', [
        AdminServiceController::class,
        'store'
    ]);

    Route::put('/admin/services/{id}', [
        AdminServiceController::class,
        'update'
    ]);

    Route::patch('/admin/services/{id}/toggle-status', [
        AdminServiceController::class,
        'toggleStatus'
    ]);


    // Portfolio
    Route::get('/admin/portfolio', [
        AdminPortfolioController::class,
        'index'
    ]);

    Route::get('/admin/portfolio-categories', [
        AdminPortfolioController::class,
        'categories'
    ]);

    Route::post('/admin/portfolio', [
        AdminPortfolioController::class,
        'store'
    ]);

    Route::put('/admin/portfolio/{id}', [
        AdminPortfolioController::class,
        'update'
    ]);

    Route::patch('/admin/portfolio/{id}/toggle-publish', [
        AdminPortfolioController::class,
        'togglePublish'
    ]);
});


/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Services
Route::get('/services', [
    ServiceController::class,
    'index'
]);

Route::get('/services/{slug}', [
    ServiceController::class,
    'show'
]);


// Portfolio
Route::get('/portfolio', [
    PortfolioController::class,
    'index'
]);

Route::get('/portfolio/{slug}', [
    PortfolioController::class,
    'show'
]);


// Public Settings
Route::get('/settings/public', [
    SiteSettingController::class,
    'index'
]);


// Contact Form
Route::post('/contact', [
    ContactController::class,
    'store'
]);
