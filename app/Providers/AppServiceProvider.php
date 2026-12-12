<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
    }
}
