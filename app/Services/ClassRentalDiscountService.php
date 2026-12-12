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
        $tiers = config('rentals.uu_dai_thue_theo_lop', []);
        krsort($tiers);

        $discountPercent = 0;
        $tierLabel = null;

        foreach ($tiers as $minQty => $percent) {
            if ($quantity >= (int) $minQty) {
                $discountPercent = (int) $percent;
                $tierLabel = sprintf('Nhóm/Lớp từ %d bộ (-%d%%)', (int) $minQty, $discountPercent);
                break;
            }
        }

        $discountAmount = (int) round($gross * ($discountPercent / 100));

        return [
            'so_luong' => $quantity,
            'phan_tram_giam' => $discountPercent,
            'ten_moc' => $tierLabel,
            'tong_goc' => $gross,
            'tien_giam' => $discountAmount,
            'tong_sau_giam' => max(0, $gross - $discountAmount),
        ];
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
