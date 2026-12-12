<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\CostumeController;
use App\Http\Controllers\LichThuDoController;
use App\Http\Controllers\NhanVien\GiaoNhanController;
use App\Http\Controllers\PhieuThueController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CostumeController::class, 'index'])->name('home');
Route::get('/trang-phuc', [CostumeController::class, 'index'])->name('costumes.index');
Route::get('/trang-phuc/{slug}', [CostumeController::class, 'show'])->name('costumes.show');

Route::view('/lich-thue', 'rentals.calendar')->name('rentals.calendar');

Route::middleware('can:view-rental-admin')->group(function () {
    Route::get('/quan-tri', [AdminDashboardController::class, 'index'])->name('rentals.admin');
    Route::get('/quan-tri/kho', [AdminDashboardController::class, 'inventory'])->name('rentals.inventory');
});

Route::middleware('auth')->group(function () {
    Route::get('/phieu-thue', [PhieuThueController::class, 'index'])->name('rentals.orders');
    Route::post('/phieu-thue/{phieu}/huy', [PhieuThueController::class, 'huy'])->name('rentals.orders.cancel');
    Route::get('/lich-thu-do', [LichThuDoController::class, 'index'])->name('fittings.index');
    Route::post('/lich-thu-do', [LichThuDoController::class, 'store'])->name('fittings.store');
});

Route::middleware('can:view-rental-staff')->prefix('nhan-vien')->controller(GiaoNhanController::class)
    ->group(function () {
        Route::get('/giao-nhan', 'index')->name('rentals.handover');
        Route::post('/phieu/{phieu}/xac-nhan-coc', 'xacNhanCoc')->name('staff.deposit');
        Route::post('/phieu/{phieu}/giao', 'giao')->name('staff.deliver');
        Route::get('/phieu/{phieu}/tra-do', 'formTraDo')->name('staff.return.form');
        Route::post('/phieu/{phieu}/tra-do', 'traDo')->name('staff.return');
        Route::post('/lich-thu-do/{lich}/xac-nhan', 'xacNhanLichThu')->name('staff.fitting.confirm');
    });
