<?php

namespace App\Services;

use App\Models\PhieuThue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Thu tiền cọc qua cổng MoMo (sandbox): tạo link thanh toán và xác nhận kết quả MoMo trả về.
 * Kết quả đến hai đường (redirect của khách và IPN máy chủ - máy chủ); cả hai đều chuyển phiếu sang da_coc,
 * lần đến sau không làm gì thêm.
 */
class ThanhToanMoMo
{
    // Thứ tự trường trong chuỗi ký của MoMo (xếp theo bảng chữ cái).
    private const TRUONG_TAO = ['accessKey', 'amount', 'extraData', 'ipnUrl', 'orderId', 'orderInfo',
        'partnerCode', 'redirectUrl', 'requestId', 'requestType'];

    private const TRUONG_KET_QUA = ['accessKey', 'amount', 'extraData', 'message', 'orderId', 'orderInfo',
        'orderType', 'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId'];

    public function __construct(private NghiepVuPhieuThue $nghiepVu) {}

    /** Gọi MoMo tạo giao dịch thu đủ tiền cọc của phiếu, trả về link trang thanh toán. */
    public function taoLienKet(PhieuThue $phieu): string
    {
        $cauHinh = config('services.momo');
        $maDon = "PT{$phieu->id}-".now()->format('YmdHis');
        $duLieu = [
            'accessKey' => $cauHinh['access_key'],
            'amount' => $phieu->tienCocCanThu(),
            'extraData' => '',
            'ipnUrl' => route('momo.ipn'),
            'orderId' => $maDon,
            'orderInfo' => "Dat coc phieu thue #{$phieu->id}",
            'partnerCode' => $cauHinh['partner_code'],
            'redirectUrl' => route('momo.return'),
            'requestId' => $maDon,
            'requestType' => 'captureWallet',
        ];

        $phanHoi = Http::timeout(30)
            ->post($cauHinh['endpoint'], $duLieu + ['lang' => 'vi', 'signature' => $this->ky($duLieu, self::TRUONG_TAO)])
            ->json();

        if (($phanHoi['resultCode'] ?? null) !== 0 || empty($phanHoi['payUrl'])) {
            Log::warning('MoMo từ chối tạo giao dịch', ['phieu' => $phieu->id, 'phan_hoi' => $phanHoi]);
            throw ValidationException::withMessages([
                'momo' => 'MoMo chưa tạo được giao dịch: '.($phanHoi['message'] ?? 'không có phản hồi').'.',
            ]);
        }

        return $phanHoi['payUrl'];
    }

    /**
     * Kiểm chữ ký và số tiền của kết quả MoMo gửi về. Thanh toán thành công thì chuyển phiếu sang da_coc.
     * Trả về [phiếu, thành công?, thông điệp của MoMo].
     */
    public function xuLyKetQua(array $ketQua): array
    {
        $cauHinh = config('services.momo');
        $duLieu = ['accessKey' => $cauHinh['access_key']] + $ketQua;

        $hopLe = hash_equals($this->ky($duLieu, self::TRUONG_KET_QUA), (string) ($ketQua['signature'] ?? ''))
            && ($ketQua['partnerCode'] ?? null) === $cauHinh['partner_code']
            && preg_match('/^PT(\d+)-\d{14}$/', (string) ($ketQua['orderId'] ?? ''), $khop);
        if (! $hopLe) {
            Log::warning('Kết quả MoMo sai chữ ký hoặc sai định dạng', ['ket_qua' => $ketQua]);
            abort(400, 'Kết quả thanh toán không hợp lệ.');
        }

        $phieu = PhieuThue::findOrFail($khop[1]);
        $thanhCong = (string) ($ketQua['resultCode'] ?? '') === '0';

        if ($thanhCong) {
            abort_unless((int) $ketQua['amount'] === $phieu->tienCocCanThu(), 400, 'Số tiền thanh toán không khớp tiền cọc.');

            if ($phieu->trang_thai === 'cho_coc') {
                try {
                    $this->nghiepVu->xacNhanCoc($phieu);
                } catch (ValidationException) {
                    // Redirect và IPN đến cùng lúc: yêu cầu kia đã chuyển phiếu, không cần làm lại.
                }
            } elseif ($phieu->refresh()->trang_thai !== 'da_coc') {
                // Ví dụ khách đã hủy phiếu rồi mới trả tiền: nhân viên cần hoàn tiền thủ công.
                Log::warning('MoMo báo đã trả tiền cho phiếu không còn chờ cọc', ['phieu' => $phieu->id, 'ket_qua' => $ketQua]);
            }
        }

        return [$phieu->refresh(), $thanhCong, (string) ($ketQua['message'] ?? '')];
    }

    private function ky(array $duLieu, array $truong): string
    {
        $chuoi = collect($truong)->map(fn ($ten) => $ten.'='.($duLieu[$ten] ?? ''))->implode('&');

        return hash_hmac('sha256', $chuoi, config('services.momo.secret_key'));
    }
}
