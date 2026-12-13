<?php

use App\Services\DatThueTrangPhuc;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(DatThueTrangPhuc::huyPhieuChoCocHetHan(...))->name('huy-phieu-cho-coc-het-han')->hourly();
