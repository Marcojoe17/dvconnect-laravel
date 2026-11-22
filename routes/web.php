<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RentalApplicationController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [InquiryController::class, 'store'])->name('inquiries.store');

Route::view('/terms', 'pages.terms')->name('terms');
Route::view('/privacy', 'pages.terms')->name('privacy');

Route::get('/units', [RoomController::class, 'index'])->name('units.index');
Route::get('/units/{room}', [RoomController::class, 'show'])->name('units.show');
Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/apply', fn () => redirect()->route('units.index'))->name('applications.create');

// Every portal action requires a signed-in user; record queries are scoped to its owner.
Route::middleware('auth')->prefix('tenant')->name('tenant.')->group(function () {
    Route::get('/', [\App\Http\Controllers\TenantController::class, 'dashboard'])->name('dashboard');
    Route::get('/my-room', [\App\Http\Controllers\TenantController::class, 'room'])->name('room');
    Route::get('/announcements', [\App\Http\Controllers\TenantController::class, 'announcements'])->name('announcements');
    Route::get('/notifications', [\App\Http\Controllers\TenantController::class, 'notifications'])->name('notifications');
    Route::patch('/notifications/{notification}/read', [\App\Http\Controllers\TenantController::class, 'readNotification'])->whereNumber('notification')->name('notifications.read');
    Route::get('/profile', [\App\Http\Controllers\TenantController::class, 'profile'])->name('profile');
    Route::patch('/profile', [\App\Http\Controllers\TenantController::class, 'updateProfile'])->name('profile.update');
    Route::put('/password', [\App\Http\Controllers\TenantController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.update');

    Route::get('/payments', [\App\Http\Controllers\TenantPaymentController::class, 'index'])->name('payments.index');
    Route::get('/payment-history', [\App\Http\Controllers\TenantPaymentController::class, 'history'])->name('payments.history');
    Route::get('/payments/submitted/{payment}', [\App\Http\Controllers\TenantPaymentController::class, 'submitted'])->whereNumber('payment')->name('payments.submitted');
    Route::get('/payments/{payment}/proof', [\App\Http\Controllers\TenantPaymentController::class, 'proof'])->whereNumber('payment')->name('payments.proof');
    Route::get('/bills/{bill}', [\App\Http\Controllers\TenantPaymentController::class, 'show'])->whereNumber('bill')->name('payments.show');
    Route::get('/bills/{bill}/method', [\App\Http\Controllers\TenantPaymentController::class, 'method'])->whereNumber('bill')->name('payments.method');
    Route::get('/bills/{bill}/pay', [\App\Http\Controllers\TenantPaymentController::class, 'create'])->whereNumber('bill')->name('payments.create');
    Route::post('/bills/{bill}/pay', [\App\Http\Controllers\TenantPaymentController::class, 'store'])->whereNumber('bill')->middleware('throttle:10,1')->name('payments.store');

    Route::get('/maintenance', [\App\Http\Controllers\TenantMaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/maintenance/new', [\App\Http\Controllers\TenantMaintenanceController::class, 'create'])->name('maintenance.create');
    Route::post('/maintenance', [\App\Http\Controllers\TenantMaintenanceController::class, 'store'])->middleware('throttle:10,1')->name('maintenance.store');
    Route::get('/maintenance/{maintenance}/submitted', [\App\Http\Controllers\TenantMaintenanceController::class, 'submitted'])->whereNumber('maintenance')->name('maintenance.submitted');
    Route::get('/maintenance/{maintenance}/photo', [\App\Http\Controllers\TenantMaintenanceController::class, 'photo'])->whereNumber('maintenance')->name('maintenance.photo');
    Route::get('/maintenance/{maintenance}', [\App\Http\Controllers\TenantMaintenanceController::class, 'show'])->whereNumber('maintenance')->name('maintenance.show');
});


Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

require __DIR__.'/admin.php';

// Public reservations never require a tenant account. Private pages are scoped to this browser session.
Route::get('/units/{room}/reserve', [\App\Http\Controllers\ReservationController::class,'create'])->name('reservations.create');
Route::post('/units/{room}/reserve', [\App\Http\Controllers\ReservationController::class,'store'])->middleware('throttle:6,1')->name('reservations.store');
Route::get('/reservation/{publicId}/downpayment', [\App\Http\Controllers\ReservationController::class,'payment'])->name('reservations.payment');
Route::post('/reservation/{publicId}/downpayment', [\App\Http\Controllers\ReservationController::class,'submit'])->middleware('throttle:6,1')->name('reservations.submit');
Route::get('/reservation/{publicId}', [\App\Http\Controllers\ReservationController::class,'status'])->name('reservations.status');
Route::post('/reservation/{publicId}/cancel', [\App\Http\Controllers\ReservationController::class,'cancel'])->name('reservations.cancel');
Route::get('/message-owner', [\App\Http\Controllers\ConversationController::class,'create'])->name('messages.create');
Route::post('/message-owner', [\App\Http\Controllers\ConversationController::class,'store'])->middleware('throttle:6,1')->name('messages.store');
Route::get('/messages/{publicId}', [\App\Http\Controllers\ConversationController::class,'show'])->name('messages.show');
Route::get('/messages/{publicId}/feed', [\App\Http\Controllers\ConversationController::class,'feed'])->middleware('throttle:60,1')->name('messages.feed');
Route::post('/messages/{publicId}', [\App\Http\Controllers\ConversationController::class,'reply'])->middleware('throttle:20,1')->name('messages.reply');
Route::get('/account-setup-success', [\App\Http\Controllers\AccountSetupController::class,'success'])->name('account.setup.success');
Route::get('/account-setup/{token}', [\App\Http\Controllers\AccountSetupController::class,'form'])->middleware('guest')->name('account.setup');
Route::post('/account-setup/{token}', [\App\Http\Controllers\AccountSetupController::class,'store'])->middleware(['guest','throttle:6,1'])->name('account.setup.store');
