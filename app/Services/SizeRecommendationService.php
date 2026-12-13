<?php

namespace App\Services;

class SizeRecommendationService
{
    /**
     * Bảng ngưỡng số đo tham chiếu cho từng cỡ.
     *
     * @var array<string, array{chieu_cao: array{int, int}, can_nang: array{int, int}, vong_1: array{int, int}, vong_2: array{int, int}, vong_3: array{int, int}}>
     */
    private const SIZE_CHART = [
        'S' => [
            'chieu_cao' => [148, 158],
            'can_nang' => [38, 47],
            'vong_1' => [76, 84],
            'vong_2' => [58, 66],
            'vong_3' => [82, 90],
        ],
        'M' => [
            'chieu_cao' => [156, 165],
            'can_nang' => [46, 55],
            'vong_1' => [83, 90],
            'vong_2' => [65, 73],
            'vong_3' => [88, 96],
        ],
        'L' => [
            'chieu_cao' => [163, 172],
            'can_nang' => [54, 65],
            'vong_1' => [89, 97],
            'vong_2' => [72, 81],
            'vong_3' => [94, 103],
        ],
        'XL' => [
            'chieu_cao' => [170, 180],
            'can_nang' => [64, 76],
            'vong_1' => [96, 106],
            'vong_2' => [80, 90],
            'vong_3' => [101, 112],
        ],
        'XXL' => [
            'chieu_cao' => [176, 190],
            'can_nang' => [75, 92],
            'vong_1' => [105, 118],
            'vong_2' => [89, 102],
            'vong_3' => [110, 124],
        ],
    ];

    /**
     * Gợi ý cỡ trang phục phù hợp dựa trên chiều cao, cân nặng và 3 vòng (nếu có).
     *
     * @param  array{chieu_cao: float|int, can_nang: float|int, vong_1?: float|int|null, vong_2?: float|int|null, vong_3?: float|int|null}  $measurements
     * @param  array<int, string>  $availableSizes
     * @return array{co_goi_y: string, co_kha_dung: bool, diem_phu_hop: int, ly_do: string}
     */
    public function recommend(array $measurements, ?array $availableSizes = null): array
    {
        $weights = [
            'chieu_cao' => 1.5,
            'can_nang' => 2.5,
            'vong_1' => 1.5,
            'vong_2' => 2.0,
            'vong_3' => 1.5,
        ];

        $scores = [];
        foreach (self::SIZE_CHART as $size => $ranges) {
            $penalty = 0.0;
            foreach ($ranges as $metric => [$min, $max]) {
                $value = $measurements[$metric] ?? null;
                if ($value === null || $value === '') {
                    continue;
                }

                $value = (float) $value;
                if ($value < $min) {
                    $penalty += (($min - $value) / max(1, $max - $min)) * $weights[$metric];
                } elseif ($value > $max) {
                    $penalty += (($value - $max) / max(1, $max - $min)) * $weights[$metric];
                }
            }

            $scores[$size] = $penalty;
        }

        // Nếu có số đo vòng/cân nặng vượt ngưỡng trên cùng thì ưu tiên cỡ lớn hơn khi hòa điểm.
        asort($scores);
        $recommended = array_key_first($scores) ?? 'M';
        $bestPenalty = $scores[$recommended];

        $normalizedAvailable = array_map(fn (string $s) => strtoupper(trim($s)), $availableSizes ?? []);
        $isAvailable = $availableSizes === null || in_array($recommended, $normalizedAvailable, true);

        if (! $isAvailable && $normalizedAvailable !== []) {
            $filtered = array_filter($scores, fn (float $p, string $size) => in_array($size, $normalizedAvailable, true), ARRAY_FILTER_USE_BOTH);
            if ($filtered !== []) {
                asort($filtered);
                $bestAvailable = array_key_first($filtered);
                $reason = sprintf(
                    'Số đo phù hợp nhất với cỡ %s, hiện mẫu có cỡ gần nhất là %s.',
                    $recommended,
                    $bestAvailable
                );
                $recommended = $bestAvailable;
                $bestPenalty = $filtered[$bestAvailable];
                $isAvailable = true;
            } else {
                $reason = sprintf('Cỡ phù hợp nhất là %s nhưng mẫu hiện chưa có cỡ này.', $recommended);
            }
        } elseif ($availableSizes === []) {
            $reason = sprintf('Cỡ phù hợp nhất là %s nhưng mẫu này hiện đã hết mọi cỡ.', $recommended);
        } else {
            $reason = sprintf(
                'Phù hợp với chiều cao %s cm và cân nặng %s kg.',
                $measurements['chieu_cao'],
                $measurements['can_nang']
            );
        }

        $matchPercent = (int) max(50, min(100, round(100 - $bestPenalty * 15)));

        return [
            'co_goi_y' => $recommended,
            'co_kha_dung' => $isAvailable,
            'diem_phu_hop' => $matchPercent,
            'ly_do' => $reason,
        ];
    }
}
