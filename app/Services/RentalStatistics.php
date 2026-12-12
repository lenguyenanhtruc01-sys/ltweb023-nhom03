<?php

namespace App\Services;

use App\Models\PhieuThue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RentalStatistics
{
    public function summarize(CarbonImmutable $month, bool $byMonth): array
    {
        $start = $byMonth ? $month->startOfYear() : $month;
        $end = $byMonth ? $start->addYear() : $start->addMonth();
        $format = $byMonth ? 'm/Y' : 'd/m';

        $revenue = [];
        for ($date = $start; $date < $end; $date = $byMonth ? $date->addMonth() : $date->addDay()) {
            $revenue[$date->format($format)] = 0;
        }

        $returns = DB::table('kiem_tra_tra_do as checks')
            ->join('chi_tiet_phieu as details', 'details.id', '=', 'checks.chi_tiet_phieu_id')
            ->groupBy('details.phieu_thue_id')
            ->selectRaw('details.phieu_thue_id, MAX(checks.nhan_tra_luc) as returned_at, MAX(checks.so_ngay_tre) as late_days');

        $rentalDate = 'COALESCE(return_summary.returned_at, rentals.updated_at)';
        $lines = DB::table('phieu_thue as rentals')
            ->leftJoinSub($returns, 'return_summary', 'return_summary.phieu_thue_id', '=', 'rentals.id')
            ->join('chi_tiet_phieu as details', 'details.phieu_thue_id', '=', 'rentals.id')
            ->join('co_trang_phuc as sizes', 'sizes.id', '=', 'details.co_trang_phuc_id')
            ->join('mau_trang_phuc as costumes', 'costumes.id', '=', 'sizes.mau_trang_phuc_id')
            ->whereIn('rentals.trang_thai', PhieuThue::CLOSED_STATUSES)
            ->whereRaw("$rentalDate >= ? AND $rentalDate < ?", [$start, $end])
            ->select(
                'rentals.id', 'rentals.tu_ngay', 'rentals.den_ngay', 'rentals.trang_thai', 'return_summary.late_days',
                'details.so_luong', 'details.gia_thue_ngay', 'costumes.id as costume_id', 'costumes.ten'
            )
            ->selectRaw("$rentalDate as completed_at")
            ->orderBy('rentals.id')
            ->cursor();

        $completedCount = 0;
        $lateCount = 0;
        $previousRental = null;
        $topCostumes = [];

        foreach ($lines as $line) {
            if ($previousRental !== $line->id) {
                $previousRental = $line->id;
                $completedCount++;
                if ($line->trang_thai === 'tra_tre' || $line->late_days > 0) {
                    $lateCount++;
                }
            }

            $period = CarbonImmutable::parse($line->completed_at)->format($format);
            $days = (int) CarbonImmutable::parse($line->tu_ngay)->diffInDays($line->den_ngay) + 1;
            $revenue[$period] += $days * $line->so_luong * $line->gia_thue_ngay;
            $topCostumes[$line->costume_id] ??= ['name' => $line->ten, 'quantity' => 0];
            $topCostumes[$line->costume_id]['quantity'] += $line->so_luong;
        }

        uasort($topCostumes, fn (array $a, array $b) => ($b['quantity'] <=> $a['quantity'])
            ?: strnatcasecmp($a['name'], $b['name']));

        return [
            'revenue' => $revenue,
            'totalRevenue' => array_sum($revenue),
            'completedCount' => $completedCount,
            'lateCount' => $lateCount,
            'lateRate' => $completedCount ? 100 * $lateCount / $completedCount : null,
            'topCostumes' => array_slice($topCostumes, 0, 5),
        ];
    }
}
