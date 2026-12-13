<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\RentalApiController;
use App\Http\Controllers\CostumeExtensionApiController;
use App\Http\Controllers\RentalCalendarController;
use App\Http\Controllers\ThanhToanCocController;
use App\Http\Middleware\XacThucCsrfApi;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::get('/trang-phuc/{mau:slug}/lich-kin', RentalCalendarController::class)
    ->name('api.costumes.calendar');

Route::match(['get', 'post'], '/goi-y-co', [CostumeExtensionApiController::class, 'recommendSize'])
    ->name('api.sizes.recommend');

Route::get('/uu-dai-lop', [CostumeExtensionApiController::class, 'classDiscount'])
    ->name('api.discounts.class');

Route::post('/payos/webhook', [ThanhToanCocController::class, 'webhook'])
    ->withoutMiddleware([StartSession::class, XacThucCsrfApi::class])->name('api.payos.webhook');

Route::post('/dang-ky', [AuthApiController::class, 'register'])->middleware('throttle:dang-ky')->name('api.register');
Route::post('/register', [AuthApiController::class, 'register'])->middleware('throttle:dang-ky');
Route::post('/dang-nhap', [AuthApiController::class, 'login'])->middleware('throttle:dang-nhap')->name('api.login');
Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:dang-nhap');

Route::get('/tim-trang-trong', [RentalApiController::class, 'search'])->name('api.rentals.available');
Route::get('/tim-kiem-trang-trong', [RentalApiController::class, 'search']);

Route::middleware('auth')->group(function () {
    Route::get('/tai-khoan', [AuthApiController::class, 'me'])->name('api.me');
    Route::get('/me', [AuthApiController::class, 'me']);
    Route::post('/dang-xuat', [AuthApiController::class, 'logout'])->name('api.logout');
    Route::post('/logout', [AuthApiController::class, 'logout']);

    Route::middleware('vai_tro:khach_hang')->group(function () {
        Route::post('/dat-thue', [RentalApiController::class, 'store'])->name('api.rentals.store');
        Route::post('/phieu-thue', [RentalApiController::class, 'store']);
    });
});
