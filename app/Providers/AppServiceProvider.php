<?php

namespace App\Providers;

use App\Models\PhieuThue;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nhắc khách các phiếu đang thuê sắp đến hoặc đã quá hạn trả.
        View::composer('layouts.store', function ($view) {
            $user = auth()->user();
            $view->with('nhacHanTra', $user?->vai_tro === 'khach_hang'
                ? PhieuThue::where('khach_hang_id', $user->id)->where('trang_thai', 'dang_thue')
                    ->whereDate('den_ngay', '<=', today()->addDays(config('rentals.nhac_han_truoc_ngay')))
                    ->orderBy('den_ngay')->get()
                : collect());
        });
    }
}
