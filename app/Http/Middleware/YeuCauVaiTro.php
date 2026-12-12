<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// shortcut: chỉ so cột users.vai_tro; thay bằng phân quyền chung khi phần xác thực của nhóm hoàn tất.
class YeuCauVaiTro
{
    public function handle(Request $request, Closure $next, string ...$vaiTro): Response
    {
        abort_unless(in_array($request->user()?->vai_tro, $vaiTro, true), 403);

        return $next($request);
    }
}
