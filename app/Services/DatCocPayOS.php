<?php

namespace App\Services;

use App\Models\PhieuThue;
use App\Models\ThanhToanCoc;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DatCocPayOS
{
    public function __construct(private PayOS $payOS, private NghiepVuPhieuThue $nghiepVu) {}

    public function batDau(PhieuThue $phieu): ThanhToanCoc
    {
        if (! $this->payOS->sanSang()) {
            throw ValidationException::withMessages(['thanh_toan' => 'Kênh đặt cọc trực tuyến chưa được cấu hình.']);
        }

        $giaoDich = $this->giuMaGiaoDich($phieu);
        if ($giaoDich->checkout_url !== null) {
            $giaoDich = $this->dongBoLink($giaoDich);
        } elseif ($giaoDich->het_han_luc->isPast()) {
            $giaoDich = $this->ketThucLink($giaoDich, ThanhToanCoc::HET_HAN);
        }

        if (in_array($giaoDich->trang_thai, [ThanhToanCoc::DA_HUY, ThanhToanCoc::HET_HAN], true)) {
            $giaoDich = $this->giuMaGiaoDich($phieu);
        }

        if ($giaoDich->trang_thai !== ThanhToanCoc::CHO_THANH_TOAN || $giaoDich->checkout_url !== null) {
            return $giaoDich;
        }

        $urlQuayVe = rtrim(config('app.url'), '/').route('rentals.deposit.show', $giaoDich, false);
        $link = $this->payOS->taoLink($giaoDich, $urlQuayVe);
        // Webhook có thể đến trước khi phản hồi tạo link được lưu.
        ThanhToanCoc::whereKey($giaoDich->id)->where('trang_thai', ThanhToanCoc::CHO_THANH_TOAN)
            ->whereNull('payment_link_id')->update([
                'payment_link_id' => $link['paymentLinkId'],
                'checkout_url' => $link['checkoutUrl'],
                'qr_code' => $link['qrCode'] ?? null,
            ]);

        return $giaoDich->refresh();
    }

    public function xuLyWebhook(string $noiDung): void
    {
        $duLieu = $this->payOS->webhookDaXacThuc($noiDung);
        if (($duLieu['code'] ?? null) !== '00') {
            return;
        }

        abort_unless(is_int($duLieu['orderCode'] ?? null) && $duLieu['orderCode'] > 0
            && is_int($duLieu['amount'] ?? null) && $duLieu['amount'] > 0
            && ($duLieu['currency'] ?? null) === 'VND'
            && is_string($duLieu['paymentLinkId'] ?? null) && $duLieu['paymentLinkId'] !== ''
            && strlen($duLieu['paymentLinkId']) <= 255
            && is_string($duLieu['reference'] ?? null) && $duLieu['reference'] !== ''
            && strlen($duLieu['reference']) <= 255, 400, 'Thông tin giao dịch payOS không hợp lệ.');

        $giaoDich = ThanhToanCoc::where('order_code', $duLieu['orderCode'])->first();
        // payOS gửi webhook mẫu khi cấu hình URL, không có giao dịch nội bộ tương ứng.
        if ($giaoDich !== null) {
            $this->ghiNhanTien($giaoDich, $duLieu['amount'], $duLieu['paymentLinkId'], $duLieu['reference']);
        }
    }

    private function giuMaGiaoDich(PhieuThue $phieu): ThanhToanCoc
    {
        return DB::transaction(function () use ($phieu) {
            $phieu = PhieuThue::whereKey($phieu->id)->lockForUpdate()->firstOrFail();
            $soTien = $phieu->tienCocCanThu();
            $giaoDich = $phieu->thanhToanCoc()->latest('id')->first();

            if ($giaoDich?->trang_thai === ThanhToanCoc::DA_THANH_TOAN) {
                return $giaoDich;
            }
            if ($phieu->trang_thai !== 'cho_coc' || $soTien <= 0) {
                throw ValidationException::withMessages(['thanh_toan' => 'Phiếu này không có khoản cọc đang chờ thanh toán.']);
            }
            if ($phieu->tu_ngay->lt(today())) {
                throw ValidationException::withMessages(['thanh_toan' => 'Phiếu đã qua ngày bắt đầu thuê. Vui lòng liên hệ cửa hàng.']);
            }
            if ($phieu->thanhToanCoc()->where('trang_thai', ThanhToanCoc::CAN_DOI_SOAT)->exists()) {
                throw ValidationException::withMessages(['thanh_toan' => 'Khoản cọc đang cần đối soát. Vui lòng liên hệ cửa hàng.']);
            }
            if ($giaoDich?->trang_thai === ThanhToanCoc::CHO_THANH_TOAN) {
                return $giaoDich;
            }

            return $phieu->thanhToanCoc()->forceCreate([
                'order_code' => random_int(100_000_000_000_000, 999_999_999_999_999),
                'so_tien' => $soTien,
                'trang_thai' => ThanhToanCoc::CHO_THANH_TOAN,
                'het_han_luc' => now()->addMinutes(15),
            ]);
        }, 3);
    }

    private function dongBoLink(ThanhToanCoc $giaoDich): ThanhToanCoc
    {
        if ($giaoDich->trang_thai !== ThanhToanCoc::CHO_THANH_TOAN) {
            return $giaoDich;
        }

        $link = $this->payOS->xemLink($giaoDich);
        if ($link['status'] === 'PAID') {
            return $this->ghiNhanTien($giaoDich, $link['amountPaid'], $link['id']);
        }

        $trangThai = match ($link['status']) {
            'CANCELLED' => ThanhToanCoc::DA_HUY,
            'EXPIRED' => ThanhToanCoc::HET_HAN,
            default => null,
        };
        if ($trangThai === null) {
            return $giaoDich;
        }
        if ($link['amountPaid'] > 0) {
            return $this->ghiNhanTien($giaoDich, $link['amountPaid'], $link['id'], daTatToan: false);
        }

        return $this->ketThucLink($giaoDich, $trangThai);
    }

    private function ketThucLink(ThanhToanCoc $giaoDich, string $trangThai): ThanhToanCoc
    {
        ThanhToanCoc::whereKey($giaoDich->id)->where('trang_thai', ThanhToanCoc::CHO_THANH_TOAN)
            ->update(['trang_thai' => $trangThai]);

        return $giaoDich->refresh();
    }

    private function ghiNhanTien(
        ThanhToanCoc $giaoDich,
        int $soTien,
        string $linkId,
        ?string $thamChieu = null,
        bool $daTatToan = true,
    ): ThanhToanCoc {
        return DB::transaction(function () use ($giaoDich, $soTien, $linkId, $thamChieu, $daTatToan) {
            $phieu = PhieuThue::whereKey($giaoDich->phieu_thue_id)->lockForUpdate()->firstOrFail();
            $giaoDich = ThanhToanCoc::whereKey($giaoDich->id)->lockForUpdate()->firstOrFail();
            if ($giaoDich->payment_link_id !== null && $giaoDich->payment_link_id !== $linkId) {
                Log::warning('Mã link payOS không khớp.', ['order_code' => $giaoDich->order_code]);

                return $giaoDich;
            }
            if ($giaoDich->nhan_luc !== null) {
                if ($giaoDich->ma_tham_chieu === null && $thamChieu !== null) {
                    $giaoDich->forceFill(['ma_tham_chieu' => $thamChieu])->save();
                } elseif ($thamChieu !== null && $thamChieu !== $giaoDich->ma_tham_chieu) {
                    // Khoản chuyển thứ hai vào cùng link (khác mã tham chiếu): không bỏ qua, đưa nhân viên đối soát.
                    Log::warning('payOS nhận thêm một khoản vào link đã thanh toán.', [
                        'order_code' => $giaoDich->order_code, 'tham_chieu_moi' => $thamChieu, 'so_tien' => $soTien,
                    ]);
                    // Không cộng dồn số tiền: webhook có thể gửi lại nhiều lần, nhân viên đối soát trên payOS.
                    $giaoDich->forceFill(['trang_thai' => ThanhToanCoc::CAN_DOI_SOAT])->save();
                }

                return $giaoDich;
            }

            $hopLe = $daTatToan && $soTien === $giaoDich->so_tien
                && $giaoDich->trang_thai === ThanhToanCoc::CHO_THANH_TOAN
                && $phieu->trang_thai === 'cho_coc' && $phieu->tu_ngay->gte(today())
                && $soTien === $phieu->tienCocCanThu();

            if ($hopLe) {
                $this->nghiepVu->xacNhanCoc($phieu, ['ma_giao_dich_coc' => 'PAYOS'.$giaoDich->order_code]);
            }

            $giaoDich->forceFill([
                'payment_link_id' => $linkId,
                'trang_thai' => $hopLe ? ThanhToanCoc::DA_THANH_TOAN : ThanhToanCoc::CAN_DOI_SOAT,
                'so_tien_da_nhan' => $soTien,
                'ma_tham_chieu' => $thamChieu,
                'nhan_luc' => now(),
            ])->save();

            return $giaoDich;
        }, 3);
    }
}
