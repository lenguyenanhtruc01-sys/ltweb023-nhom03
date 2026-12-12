<?php

namespace App\Providers;

use App\Models\PhieuThue;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('view-rental-admin', fn (User $user) => $user->vai_tro === 'quan_tri');
        Gate::define('view-rental-staff', fn (User $user) => in_array($user->vai_tro, ['nhan_vien', 'quan_tri'], true));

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
