<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * API dùng chung phiên cookie với web: request mang cookie đăng nhập (phiên hoặc "ghi nhớ") phải có token CSRF
 * như form web, để trang lạ không mượn danh tính đang đăng nhập. Request không có cookie nào (Postman lần đầu,
 * webhook) đi qua, nhưng vẫn nhận cookie XSRF-TOKEN để các lần gọi sau gửi lại qua header X-XSRF-TOKEN.
 */
class XacThucCsrfApi extends ValidateCsrfToken
{
    public function handle($request, Closure $next)
    {
        if ($request instanceof Request && ! $this->coCookieDangNhap($request)) {
            $response = $next($request);

            return $this->shouldAddXsrfTokenCookie() && $request->hasSession()
                ? $this->addCookieToResponse($request, $response)
                : $response;
        }

        return parent::handle($request, $next);
    }

    private function coCookieDangNhap(Request $request): bool
    {
        if ($request->hasCookie(config('session.cookie'))) {
            return true;
        }

        return collect($request->cookies->keys())->contains(fn (string $ten) => Str::startsWith($ten, 'remember_'));
    }
}
