<?php

namespace App\Services;

class ClassRentalDiscountService
{
    /**
     * Tính ưu đãi thuê theo lớp dựa trên tổng số bộ trang phục trong đơn.
     *
     * @return array{
     *   so_luong: int,
     *   phan_tram_giam: int,
     *   ten_moc: string|null,
     *   tong_goc: int,
     *   tien_giam: int,
     *   tong_sau_giam: int
     * }
     */
    public function calculate(int $quantity, int $dailyPrice, int $days = 1): array
    {
        $quantity = max(0, $quantity);
        $dailyPrice = max(0, $dailyPrice);
        $days = max(1, $days);

        $gross = $quantity * $dailyPrice * $days;
        [$discountPercent, $minQty] = $this->mucGiam($quantity);
        $tierLabel = $minQty === null ? null : sprintf('Nhóm/Lớp từ %d bộ (-%d%%)', $minQty, $discountPercent);

        // Làm tròn trên đơn giá như khi tạo phiếu, để báo giá khớp số tiền thật.
        $net = $this->donGiaSauGiam($dailyPrice, $quantity) * $quantity * $days;

        return [
            'so_luong' => $quantity,
            'phan_tram_giam' => $discountPercent,
            'ten_moc' => $tierLabel,
            'tong_goc' => $gross,
            'tien_giam' => $gross - $net,
            'tong_sau_giam' => $net,
        ];
    }

    /** Phần trăm giảm cho tổng số bộ trong một phiếu (0 nếu chưa đạt mốc). */
    public function phanTramGiam(int $quantity): int
    {
        return $this->mucGiam($quantity)[0];
    }

    /** Đơn giá thuê/ngày sau ưu đãi lớp, làm tròn tới đồng. */
    public function donGiaSauGiam(int $dailyPrice, int $quantity): int
    {
        return (int) round($dailyPrice * (100 - $this->phanTramGiam($quantity)) / 100);
    }

    /** @return array{0: int, 1: int|null} [phần trăm, mốc số bộ] */
    private function mucGiam(int $quantity): array
    {
        $tiers = config('rentals.uu_dai_thue_theo_lop', []);
        krsort($tiers);
        foreach ($tiers as $minQty => $percent) {
            if ($quantity >= (int) $minQty) {
                return [(int) $percent, (int) $minQty];
            }
        }

        return [0, null];
    }

    /**
     * Trả về danh sách các mốc ưu đãi theo số lượng để hiển thị cho khách.
     *
     * @return array<int, int>
     */
    public function tiers(): array
    {
        $tiers = config('rentals.uu_dai_thue_theo_lop', []);
        ksort($tiers);

        return $tiers;
    }
}
