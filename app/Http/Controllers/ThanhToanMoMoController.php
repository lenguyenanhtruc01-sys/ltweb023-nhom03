<?php

namespace App\Http\Controllers;

use App\Models\PhieuThue;
use App\Services\ThanhToanMoMo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ThanhToanMoMoController extends Controller
{
    public function taoThanhToan(Request $request, PhieuThue $phieu, ThanhToanMoMo $momo): RedirectResponse
    {
        abort_unless($phieu->khach_hang_id === $request->user()->id, 403);

        if ($phieu->trang_thai !== 'cho_coc') {
            return back()->withErrors(['momo' => "Phiếu #{$phieu->id} không còn chờ cọc."]);
        }

        return redirect()->away($momo->taoLienKet($phieu));
    }

    /** MoMo đưa khách quay lại trang này sau khi thanh toán hoặc bấm hủy. */
    public function ketQua(Request $request, ThanhToanMoMo $momo): RedirectResponse
    {
        [$phieu, $thanhCong, $thongDiep] = $momo->xuLyKetQua($request->query());

        return $thanhCong
            ? redirect()->route('rentals.orders')->with('thong_bao', "Đã nhận cọc qua MoMo cho phiếu #{$phieu->id}.")
            : redirect()->route('rentals.orders')->withErrors(['momo' => "Thanh toán MoMo cho phiếu #{$phieu->id} chưa thành công: {$thongDiep}"]);
    }

    /** MoMo gọi thẳng máy chủ (IPN) để báo kết quả, kể cả khi khách đóng trình duyệt. */
    public function ipn(Request $request, ThanhToanMoMo $momo): Response
    {
        $momo->xuLyKetQua($request->all());

        return response()->noContent();
    }
}
