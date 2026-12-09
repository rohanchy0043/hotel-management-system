<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\HousekeepingController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingLookupController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');
Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/rooms/{room:number}', [RoomController::class, 'show'])->name('rooms.show');
Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
Route::get('/booking-lookup', [BookingLookupController::class, 'create'])->name('bookings.lookup');
Route::post('/booking-lookup', [BookingLookupController::class, 'sendVerification'])->middleware('throttle:5,1')->name('bookings.lookup.send');
Route::get('/booking-lookup/{reference}/{emailHash}', [BookingLookupController::class, 'show'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('bookings.lookup.show');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::get('/dashboard', fn () => redirect()->route('account.show'))
    ->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/my-account', [AccountController::class, 'show'])->name('account.show');
    Route::post('/bookings/{reference}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/invoices/{number}', [AccountController::class, 'invoice'])->name('invoices.download');
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/payments/{payment}/receipt', PaymentReceiptController::class)->name('payments.receipt');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'can:manage-hotel'])->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/calendar-events', [AdminDashboardController::class, 'events'])->name('calendar.events');
    Route::get('/reservations', [AdminReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/create', [AdminReservationController::class, 'create'])->name('reservations.create');
    Route::post('/reservations', [AdminReservationController::class, 'store'])->name('reservations.store');
    Route::patch('/reservations/{reservation}', [AdminReservationController::class, 'update'])->name('reservations.update');
    Route::post('/reservations/{reservation}/payments', [AdminReservationController::class, 'payment'])->name('reservations.payment');
    Route::get('/guests', [GuestController::class, 'index'])->name('guests.index');
    Route::patch('/guests/{user}/notes', [GuestController::class, 'updateNotes'])->name('guests.notes.update');
    Route::middleware('can:manage-inventory')->group(function () {
        Route::resource('/rooms', AdminRoomController::class)->except(['show', 'destroy']);
    });
    Route::middleware('can:manage-reports')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/reservations.csv', [ReportController::class, 'csv'])->name('csv');
        Route::get('/summary.pdf', [ReportController::class, 'pdf'])->name('pdf');
    });
});

Route::prefix('admin/staff')->name('admin.staff.')->middleware(['auth', 'verified', 'role:admin', 'can:manage-staff'])->group(function () {
    Route::get('/', [StaffController::class, 'index'])->name('index');
    Route::post('/', [StaffController::class, 'store'])->name('store');
    Route::patch('/{user}/role', [StaffController::class, 'update'])->name('role.update');
});

Route::prefix('admin/reviews')->name('admin.reviews.')->middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/', [AdminReviewController::class, 'index'])->name('index');
    Route::patch('/{review}', [AdminReviewController::class, 'update'])->name('update');
});

Route::prefix('admin/housekeeping')->name('admin.housekeeping.')->middleware(['auth', 'verified', 'role:admin,manager,housekeeping'])->group(function () {
    Route::get('/', [HousekeepingController::class, 'index'])->name('index');
    Route::patch('/tasks/{task}', [HousekeepingController::class, 'update'])->name('tasks.update');
    Route::post('/maintenance', [HousekeepingController::class, 'reportMaintenance'])->name('maintenance.store');
    Route::patch('/maintenance/{maintenanceRequest}', [HousekeepingController::class, 'updateMaintenance'])->name('maintenance.update');
});

require __DIR__.'/auth.php';
