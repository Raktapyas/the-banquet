<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\BanquetController as AdminBanquetController;
use App\Http\Controllers\Admin\BlockedDateController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryImageController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Site\BanquetController;
use App\Http\Controllers\Site\BookingController as PublicBookingController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\ManifestController;
use App\Http\Controllers\Site\PaymentController as PublicPaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/banquets', [BanquetController::class, 'index'])->name('banquets.index');
Route::get('/banquets/{banquet}', [BanquetController::class, 'show'])->name('banquets.show');
Route::get('/banquets/{banquet}/book', [PublicBookingController::class, 'create'])->name('bookings.create');
Route::post('/banquets/{banquet}/book', [PublicBookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');
Route::get('/bookings/{booking:booking_code}', [PublicBookingController::class, 'show'])->name('bookings.show');
Route::post('/bookings/{booking:booking_code}/pay/{provider}', [PublicPaymentController::class, 'start'])->middleware('throttle:15,1')->name('bookings.pay');
Route::post('/bookings/{booking:booking_code}/check-payment', [PublicPaymentController::class, 'checkPayment'])->middleware('throttle:10,1')->name('bookings.check-payment');
Route::get('/payments/esewa/return', [PublicPaymentController::class, 'esewaReturn'])->name('payments.esewa.return');
Route::get('/payments/khalti/return', [PublicPaymentController::class, 'khaltiReturn'])->name('payments.khalti.return');
Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');
Route::get('/contact', ContactController::class)->name('contact');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('admin')->name('admin.')->middleware('role:super_admin,banquet_admin')->group(function () {
        Route::resource('banquets', AdminBanquetController::class)->except(['show']);
        Route::post('banquets/{banquet}/approve', [AdminBanquetController::class, 'approve'])->name('banquets.approve');
        Route::post('banquets/{banquet}/reject', [AdminBanquetController::class, 'reject'])->name('banquets.reject');

        Route::resource('packages', PackageController::class)->except(['show']);

        Route::get('gallery', [GalleryImageController::class, 'index'])->name('gallery.index');
        Route::get('gallery/create', [GalleryImageController::class, 'create'])->name('gallery.create');
        Route::post('gallery', [GalleryImageController::class, 'store'])->name('gallery.store');
        Route::get('gallery/{galleryImage}/edit', [GalleryImageController::class, 'edit'])->name('gallery.edit');
        Route::patch('gallery/{galleryImage}', [GalleryImageController::class, 'update'])->name('gallery.update');
        Route::delete('gallery/{galleryImage}', [GalleryImageController::class, 'destroy'])->name('gallery.destroy');

        Route::get('blocked-dates', [BlockedDateController::class, 'index'])->name('blocked-dates.index');
        Route::post('blocked-dates', [BlockedDateController::class, 'store'])->name('blocked-dates.store');
        Route::delete('blocked-dates/{blockedDate}', [BlockedDateController::class, 'destroy'])->name('blocked-dates.destroy');

        Route::get('bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
        Route::patch('bookings/{booking}/notes', [AdminBookingController::class, 'updateNotes'])->name('bookings.notes.update');
        Route::post('bookings/{booking}/approve', [AdminBookingController::class, 'approve'])->name('bookings.approve');
        Route::post('bookings/{booking}/reject', [AdminBookingController::class, 'reject'])->name('bookings.reject');
        Route::post('bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');

        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:super_admin')->group(function () {
        Route::get('settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SiteSettingController::class, 'update'])->name('settings.update');

        Route::resource('admins', AdminAccountController::class)->except(['show']);
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
