<?php

use App\Http\Controllers\CostumeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CostumeController::class, 'index'])->name('home');
Route::get('/trang-phuc', [CostumeController::class, 'index'])->name('costumes.index');
Route::get('/trang-phuc/{slug}', [CostumeController::class, 'show'])->name('costumes.show');

// Các trang xem trước giao diện, dùng trước khi có luồng đăng nhập và xử lý phiếu.
Route::view('/lich-thue', 'rentals.calendar')->name('rentals.calendar');
Route::view('/phieu-thue', 'rentals.orders')->name('rentals.orders');
Route::view('/nhan-vien/giao-nhan', 'rentals.handover')->name('rentals.handover');
Route::view('/quan-tri', 'rentals.admin')->name('rentals.admin');
