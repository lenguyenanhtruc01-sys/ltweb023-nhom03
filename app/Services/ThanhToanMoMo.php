<?php

namespace App\Services;

use App\Models\PhieuThue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Thu tiền cọc qua cổng MoMo (sandbox): tạo link thanh toán và xác nhận kết quả.
 *
 * Kết quả đến hai đường (khách quay lại trang và IPN máy chủ - máy chủ). Khóa sandbox là khóa công khai nên
 * ai cũng ký giả được kết quả; vì vậy chữ ký chỉ dùng để lọc rác, còn trạng thái thanh toán luôn lấy từ API
 * tra cứu của MoMo.
 */
class ThanhToanMoMo
{
    // shortcut: mức tối thiểu 1.000 đ theo thông lệ của MoMo, chưa đối chiếu được tài liệu chính thức.
    public const TIEN_TOI_THIEU = 1_000;

    public const DA_COC = 'da_coc';

    public const THAT_BAI = 'that_bai';

    // Khách đã trả nhưng phiếu không nhận khoản này (phiếu đã hủy, hoặc đã cọc bằng giao dịch khác).
    public const CAN_HOAN = 'can_hoan';

    // Thứ tự trường trong chuỗi ký của MoMo (xếp theo bảng chữ cái).
    private const TRUONG_TAO = ['accessKey', 'amount', 'extraData', 'ipnUrl', 'orderId', 'orderInfo',
        'partnerCode', 'redirectUrl', 'requestId', 'requestType'];

    private const TRUONG_KET_QUA = ['accessKey', 'amount', 'extraData', 'message', 'orderId', 'orderInfo',
        'orderType', 'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId'];

    private const TRUONG_TRA_CUU = ['accessKey', 'orderId', 'partnerCode', 'requestId'];

    public function __construct(private NghiepVuPhieuThue $nghiepVu) {}

    /** Gọi MoMo tạo giao dịch thu đủ tiền cọc của phiếu, trả về link trang thanh toán. */
    public function taoLienKet(PhieuThue $phieu): string
    {
        $tien = $phieu->tienCocCanThu();
        if ($tien < self::TIEN_TOI_THIEU) {
            throw ValidationException::withMessages(['momo' => "Phiếu #{$phieu->id} không có tiền cọc cần trả qua MoMo."]);
        }

        $maDon = "PT{$phieu->id}-".now()->format('YmdHis');
        $phanHoi = $this->goi(config('services.momo.endpoint'), [
            'amount' => $tien,
            'extraData' => '',
            'ipnUrl' => route('momo.ipn'),
            'orderId' => $maDon,
            'orderInfo' => "Dat coc phieu thue #{$phieu->id}",
            'redirectUrl' => route('momo.return'),
            'requestId' => $maDon,
            'requestType' => 'payWithMethod', // trang MoMo cho chọn ví, QR hoặc thẻ ATM
        ], self::TRUONG_TAO);

        if (($phanHoi['resultCode'] ?? null) !== 0 || empty($phanHoi['payUrl'])) {
            Log::warning('MoMo từ chối tạo giao dịch', ['phieu' => $phieu->id, 'phan_hoi' => $phanHoi]);
            throw ValidationException::withMessages([
                'momo' => 'MoMo chưa tạo được giao dịch: '.($phanHoi['message'] ?? 'không kết nối được tới MoMo').'.',
            ]);
        }

        return $phanHoi['payUrl'];
    }

    /**
     * Xử lý kết quả MoMo gửi về rồi hỏi lại MoMo trạng thái giao dịch.
     * Trả về [phiếu, DA_COC | THAT_BAI | CAN_HOAN, thông điệp].
     */
    public function xuLyKetQua(array $ketQua): array
    {
        $cauHinh = config('services.momo');
        $hopLe = hash_equals($this->ky(['accessKey' => $cauHinh['access_key']] + $ketQua, self::TRUONG_KET_QUA), (string) ($ketQua['signature'] ?? ''))
            && ($ketQua['partnerCode'] ?? null) === $cauHinh['partner_code']
            && preg_match('/^PT(\d+)-\d{14}$/', (string) ($ketQua['orderId'] ?? ''), $khop);
        if (! $hopLe) {
            Log::warning('Kết quả MoMo sai chữ ký hoặc sai định dạng', ['ket_qua' => $ketQua]);
            abort(400, 'Kết quả thanh toán không hợp lệ.');
        }

        $phieu = PhieuThue::findOrFail($khop[1]);
        $thongDiep = (string) ($ketQua['message'] ?? '');
        if ((string) ($ketQua['resultCode'] ?? '') !== '0') {
            return [$phieu, self::THAT_BAI, $thongDiep];
        }

        $traCuu = $this->goi($cauHinh['query_endpoint'], [
            'orderId' => $ketQua['orderId'],
            'requestId' => (string) ($ketQua['requestId'] ?? ''),
        ], self::TRUONG_TRA_CUU);
        $daTra = ($traCuu['resultCode'] ?? null) === 0 && ($traCuu['orderId'] ?? null) === $ketQua['orderId'];
        if (! $daTra) {
            Log::warning('Kết quả báo thành công nhưng tra cứu MoMo không xác nhận', ['ket_qua' => $ketQua, 'tra_cuu' => $traCuu]);

            return [$phieu, self::THAT_BAI, $traCuu['message'] ?? 'Chưa xác nhận được với MoMo, vui lòng tải lại sau ít phút.'];
        }

        $maGiaoDich = (string) $traCuu['transId'];
        if ($phieu->trang_thai === 'cho_coc' && (int) $traCuu['amount'] === $phieu->tienCocCanThu()) {
            try {
                $this->nghiepVu->xacNhanCoc($phieu, ['ma_giao_dich_momo' => $maGiaoDich]);
            } catch (ValidationException) {
                // Yêu cầu khác (redirect/IPN hoặc khách hủy) đã đổi trạng thái trước; kiểm tra bên dưới.
            }
        }

        if ($phieu->refresh()->ma_giao_dich_momo === $maGiaoDich) {
            return [$phieu, self::DA_COC, $thongDiep];
        }

        Log::warning('Khoản MoMo không được ghi vào phiếu, cần hoàn tiền thủ công', [
            'phieu' => $phieu->id, 'trang_thai' => $phieu->trang_thai, 'tra_cuu' => $traCuu,
        ]);

        return [$phieu, self::CAN_HOAN, $thongDiep];
    }

    /** POST tới MoMo kèm partnerCode, accessKey và chữ ký; lỗi kết nối trả về mảng rỗng. */
    private function goi(string $url, array $duLieu, array $truongKy): array
    {
        $cauHinh = config('services.momo');
        $duLieu += ['accessKey' => $cauHinh['access_key'], 'partnerCode' => $cauHinh['partner_code']];

        try {
            return Http::timeout(30)
                ->post($url, $duLieu + ['lang' => 'vi', 'signature' => $this->ky($duLieu, $truongKy)])
                ->json() ?? [];
        } catch (ConnectionException $e) {
            Log::warning('Không kết nối được tới MoMo', ['url' => $url, 'loi' => $e->getMessage()]);

            return [];
        }
    }

    private function ky(array $duLieu, array $truong): string
    {
        $chuoi = collect($truong)->map(fn ($ten) => $ten.'='.($duLieu[$ten] ?? ''))->implode('&');

        return hash_hmac('sha256', $chuoi, config('services.momo.secret_key'));
    }
}
