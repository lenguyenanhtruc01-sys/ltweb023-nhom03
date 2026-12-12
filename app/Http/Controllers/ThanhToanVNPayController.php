<?php

namespace App\Http\Controllers;

use App\Models\PhieuThue;
use App\Services\NghiepVuPhieuThue;
use App\Services\PayOS;
use App\Services\ThanhToanVNPay;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ThanhToanVNPayController extends Controller
{
    public function taoThanhToan(Request $request, PhieuThue $phieu, ThanhToanVNPay $vnpay, PayOS $payOS): RedirectResponse
    {
        abort_unless($phieu->khach_hang_id === $request->user()->id, 403);

        if ($payOS->sanSang()) {
            return back()->withErrors(['vnpay' => 'Vui lòng đặt cọc qua payOS trên trang Phiếu thuê.']);
        }

        if ($phieu->trang_thai !== 'cho_coc') {
            return back()->withErrors(['vnpay' => "Phiếu #{$phieu->id} không còn chờ cọc."]);
        }

        return redirect()->away($vnpay->taoLienKet($phieu, $request->ip()));
    }

    /**
     * Thanh toán QR giả lập để demo: quét mã trên trang phiếu là ghi nhận cọc ngay, không qua cổng nào.
     * Link có chữ ký và hết hạn sau 15 phút, nên chỉ chủ phiếu (người thấy mã) mới tạo được.
     */
    public function quetQr(PhieuThue $phieu, NghiepVuPhieuThue $nghiepVu, PayOS $payOS): View
    {
        abort_if($payOS->sanSang(), 404);

        if ($phieu->trang_thai === 'cho_coc') {
            try {
                $nghiepVu->xacNhanCoc($phieu, ['ma_giao_dich_coc' => 'QR'.now()->format('YmdHis')]);
            } catch (ValidationException) {
                // Lượt quét khác vừa ghi nhận trước; đọc lại trạng thái bên dưới.
            }
            $phieu->refresh();
        }

        return view('thanh-toan.qr-ket-qua', ['phieu' => $phieu]);
    }

    /** Trang phiếu hỏi trạng thái để tự báo khi điện thoại đã quét mã. */
    public function trangThai(Request $request, PhieuThue $phieu): JsonResponse
    {
        abort_unless($phieu->khach_hang_id === $request->user()->id, 403);

        return response()->json(['trang_thai' => $phieu->trang_thai]);
    }

    /** VNPay đưa khách quay lại trang này sau khi thanh toán hoặc bấm hủy. */
    public function ketQua(Request $request, ThanhToanVNPay $vnpay): RedirectResponse
    {
        [$phieu, $ketQua] = $vnpay->xuLyKetQua($request->query());
        abort_if(in_array($ketQua, [ThanhToanVNPay::SAI_CHU_KY, ThanhToanVNPay::KHONG_THAY], true), 400, 'Kết quả thanh toán không hợp lệ.');

        $trangPhieu = redirect()->route('rentals.orders');

        return match ($ketQua) {
            ThanhToanVNPay::DA_COC, ThanhToanVNPay::DA_XAC_NHAN => $trangPhieu->with('thong_bao', "Đã nhận cọc qua VNPay cho phiếu #{$phieu->id}."),
            ThanhToanVNPay::CAN_HOAN => $trangPhieu->withErrors(['vnpay' => "Phiếu #{$phieu->id} không còn chờ cọc nên khoản VNPay vừa trả chưa được ghi nhận. Cửa hàng sẽ liên hệ hoàn tiền."]),
            ThanhToanVNPay::SAI_TIEN => $trangPhieu->withErrors(['vnpay' => "Số tiền thanh toán không khớp tiền cọc của phiếu #{$phieu->id}."]),
            default => $trangPhieu->withErrors(['vnpay' => "Thanh toán VNPay cho phiếu #{$phieu->id} chưa thành công."]),
        };
    }

    /** VNPay gọi thẳng máy chủ (IPN, GET); trả lời đúng bảng RspCode để VNPay ngừng gọi lại. */
    public function ipn(Request $request, ThanhToanVNPay $vnpay): JsonResponse
    {
        [, $ketQua] = $vnpay->xuLyKetQua($request->query());

        [$ma, $thongDiep] = match ($ketQua) {
            ThanhToanVNPay::SAI_CHU_KY => ['97', 'Invalid signature'],
            ThanhToanVNPay::KHONG_THAY => ['01', 'Order not found'],
            ThanhToanVNPay::SAI_TIEN => ['04', 'Invalid amount'],
            ThanhToanVNPay::DA_XAC_NHAN, ThanhToanVNPay::CAN_HOAN => ['02', 'Order already confirmed'],
            default => ['00', 'Confirm Success'],
        };

        return response()->json(['RspCode' => $ma, 'Message' => $thongDiep]);
    }
}
