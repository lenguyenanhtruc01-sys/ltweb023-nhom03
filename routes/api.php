<?php

use App\Http\Controllers\CostumeExtensionApiController;
use App\Http\Controllers\RentalCalendarController;
use Illuminate\Support\Facades\Route;

Route::get('/trang-phuc/{mau:slug}/lich-kin', RentalCalendarController::class)
    ->name('api.costumes.calendar');

Route::match(['get', 'post'], '/goi-y-co', [CostumeExtensionApiController::class, 'recommendSize'])
    ->name('api.sizes.recommend');

Route::get('/uu-dai-lop', [CostumeExtensionApiController::class, 'classDiscount'])
    ->name('api.discounts.class');
