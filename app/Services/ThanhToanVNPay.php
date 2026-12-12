<?php

namespace App\Services;

use App\Models\PhieuThue;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Thu tiền cọc qua cổng VNPay (sandbox, API 2.1.0).
 *
 * Tạo giao dịch chỉ là ký một link rồi chuyển trình duyệt khách sang VNPay, máy chủ không gọi VNPay.
 * Kết quả đến hai đường: khách quay lại trang (return URL) và VNPay gọi máy chủ (IPN). HashSecret chỉ cửa hàng
 * và VNPay biết, nên kết quả đúng chữ ký là đáng tin; cả hai đường đều ghi nhận cọc, lần đến sau không làm gì thêm.
 */
class ThanhToanVNPay
{
    public const TIEN_TOI_THIEU = 5_000; // shortcut: mức tối thiểu VNPay hay áp; chưa thấy trong tài liệu sandbox

    // Kết quả xử lý, cũng là cơ sở chọn RspCode trả lời IPN.
    public const DA_COC = 'da_coc';            // vừa ghi nhận cọc

    public const DA_XAC_NHAN = 'da_xac_nhan';  // giao dịch này đã được ghi nhận trước đó

    public const THAT_BAI = 'that_bai';        // khách hủy hoặc thanh toán không thành công

    public const CAN_HOAN = 'can_hoan';        // đã trả tiền nhưng phiếu không còn chờ cọc: hoàn tiền thủ công

    public const SAI_CHU_KY = 'sai_chu_ky';

    public const KHONG_THAY = 'khong_thay';

    public const SAI_TIEN = 'sai_tien';

    public function __construct(private NghiepVuPhieuThue $nghiepVu) {}

    /**
     * Link sang trang thanh toán VNPay cho toàn bộ tiền cọc của phiếu.
     * $nganHang: mã vnp_BankCode, ví dụ VNPAYQR để vào thẳng trang quét QR; null để khách tự chọn.
     */
    public function taoLienKet(PhieuThue $phieu, string $ipKhach, ?string $nganHang = null): string
    {
        $cauHinh = config('services.vnpay');
        if (! $cauHinh['tmn_code'] || ! $cauHinh['hash_secret']) {
            throw ValidationException::withMessages(['vnpay' => 'Cửa hàng chưa cấu hình VNPay.']);
        }

        $tien = $phieu->tienCocCanThu();
        if ($tien < self::TIEN_TOI_THIEU) {
            throw ValidationException::withMessages(['vnpay' => "Phiếu #{$phieu->id} không có tiền cọc cần trả qua VNPay."]);
        }

        $bayGio = now('Asia/Ho_Chi_Minh'); // VNPay đọc thời gian theo GMT+7
        $thamSo = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $cauHinh['tmn_code'],
            'vnp_Amount' => $tien * 100,
            'vnp_CurrCode' => 'VND',
            // Thêm 4 số ngẫu nhiên: hai lần bấm trong cùng giây không trùng mã (VNPay cấm trùng trong ngày).
            'vnp_TxnRef' => "PT{$phieu->id}X".$bayGio->format('YmdHis').random_int(1000, 9999),
            'vnp_OrderInfo' => "Dat coc phieu thue {$phieu->id}",
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => route('vnpay.return'),
            'vnp_IpAddr' => $ipKhach,
            'vnp_CreateDate' => $bayGio->format('YmdHis'),
            'vnp_ExpireDate' => $bayGio->copy()->addMinutes(15)->format('YmdHis'),
        ] + array_filter(['vnp_BankCode' => $nganHang]);
        $chuoi = $this->chuoiKy($thamSo);

        return $cauHinh['url'].'?'.$chuoi.'&vnp_SecureHash='.$this->ky($chuoi);
    }

    /**
     * Kiểm và ghi nhận kết quả VNPay gửi về (return URL hoặc IPN), theo thứ tự tài liệu yêu cầu:
     * chữ ký → tìm phiếu → số tiền → trạng thái phiếu → cập nhật. Trả về [phiếu hoặc null, kết quả].
     */
    public function xuLyKetQua(array $ketQua): array
    {
        $thamSo = array_filter($ketQua, fn ($ten) => str_starts_with($ten, 'vnp_')
            && ! in_array($ten, ['vnp_SecureHash', 'vnp_SecureHashType'], true), ARRAY_FILTER_USE_KEY);
        $chuKy = strtolower((string) ($ketQua['vnp_SecureHash'] ?? ''));

        if (! config('services.vnpay.hash_secret') || ! hash_equals($this->ky($this->chuoiKy($thamSo)), $chuKy)) {
            Log::warning('Kết quả VNPay sai chữ ký', ['ket_qua' => $thamSo]);

            return [null, self::SAI_CHU_KY];
        }

        $phieu = preg_match('/^PT(\d+)X\d{18}$/', (string) ($thamSo['vnp_TxnRef'] ?? ''), $khop)
            ? PhieuThue::find($khop[1])
            : null;
        if (! $phieu) {
            return [null, self::KHONG_THAY];
        }

        if ((int) ($thamSo['vnp_Amount'] ?? 0) !== $phieu->tienCocCanThu() * 100) {
            Log::warning('Số tiền VNPay không khớp tiền cọc', ['phieu' => $phieu->id, 'ket_qua' => $thamSo]);

            return [$phieu, self::SAI_TIEN];
        }

        $maGiaoDich = (string) ($thamSo['vnp_TransactionNo'] ?? '');
        if ($phieu->ma_giao_dich_coc !== null && $phieu->ma_giao_dich_coc === $maGiaoDich) {
            return [$phieu, self::DA_XAC_NHAN];
        }

        $thanhCong = ($thamSo['vnp_ResponseCode'] ?? null) === '00' && ($thamSo['vnp_TransactionStatus'] ?? null) === '00';
        if (! $thanhCong) {
            return [$phieu, self::THAT_BAI];
        }

        if ($phieu->trang_thai === 'cho_coc') {
            try {
                $this->nghiepVu->xacNhanCoc($phieu, ['ma_giao_dich_coc' => $maGiaoDich]);
            } catch (ValidationException) {
                // Return URL và IPN đến cùng lúc, hoặc khách vừa hủy phiếu: kiểm tra lại bên dưới.
            }

            if ($phieu->refresh()->ma_giao_dich_coc === $maGiaoDich) {
                return [$phieu, self::DA_COC];
            }
        }

        Log::warning('Khoản VNPay không được ghi vào phiếu, cần hoàn tiền thủ công', [
            'phieu' => $phieu->id, 'trang_thai' => $phieu->trang_thai, 'ket_qua' => $thamSo,
        ]);

        return [$phieu, self::CAN_HOAN];
    }

    /** Chuỗi ký theo mẫu PHP của VNPay: sắp tên tham số tăng dần, urlencode cả tên và giá trị. */
    private function chuoiKy(array $thamSo): string
    {
        ksort($thamSo);

        return collect($thamSo)->map(fn ($giaTri, $ten) => urlencode($ten).'='.urlencode((string) $giaTri))->implode('&');
    }

    private function ky(string $chuoi): string
    {
        return hash_hmac('sha512', $chuoi, (string) config('services.vnpay.hash_secret'));
    }
}
