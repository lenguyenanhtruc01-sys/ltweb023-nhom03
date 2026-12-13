<?php

use App\Http\Middleware\XacThucCsrfApi;
use App\Http\Middleware\YeuCauVaiTro;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['vai_tro' => YeuCauVaiTro::class]);
        // Phiên của API dùng chung cookie với web: phải giải mã cookie trước StartSession,
        // nếu không mỗi lần trang gọi API (lịch kín, tìm đồ trống) sẽ ghi đè cookie và đăng xuất người dùng.
        $middleware->prependToGroup('api', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            XacThucCsrfApi::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();

$app->booted(function (): void {
    $quaGioiHan = function (Request $request, array $headers) {
        $thongBao = 'Quá nhiều yêu cầu. Vui lòng thử lại sau.';

        return $request->is('api/*') || $request->expectsJson()
            ? response()->json(['message' => $thongBao], 429, $headers)
            : response($thongBao, 429, $headers);
    };

    RateLimiter::for('dang-nhap', function (Request $request) use ($quaGioiHan): Limit {
        $email = $request->input('email');

        return Limit::perMinute(5)
            ->by((is_string($email) ? Str::lower($email) : '').'|'.$request->ip())
            ->response($quaGioiHan);
    });
    RateLimiter::for('dang-ky', fn (Request $request) => Limit::perMinute(5)
        ->by($request->ip())
        ->response($quaGioiHan));
});

return $app;
