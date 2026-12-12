<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\CostumeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CostumeController::class, 'index'])->name('home');
Route::get('/trang-phuc', [CostumeController::class, 'index'])->name('costumes.index');
Route::get('/trang-phuc/{slug}', [CostumeController::class, 'show'])->name('costumes.show');

// Các trang xem trước phía khách hàng.
Route::view('/lich-thue', 'rentals.calendar')->name('rentals.calendar');
Route::view('/phieu-thue', 'rentals.orders')->name('rentals.orders');

Route::view('/nhan-vien/giao-nhan', 'rentals.handover')
    ->middleware('can:view-rental-staff')->name('rentals.handover');

Route::middleware('can:view-rental-admin')->group(function () {
    Route::get('/quan-tri', [AdminDashboardController::class, 'index'])->name('rentals.admin');
    Route::get('/quan-tri/kho', [AdminDashboardController::class, 'inventory'])->name('rentals.inventory');
});
