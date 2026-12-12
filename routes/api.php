<?php

use App\Http\Controllers\RentalCalendarController;
use Illuminate\Support\Facades\Route;

Route::get('/trang-phuc/{mau:slug}/lich-kin', RentalCalendarController::class)
    ->name('api.costumes.calendar');
