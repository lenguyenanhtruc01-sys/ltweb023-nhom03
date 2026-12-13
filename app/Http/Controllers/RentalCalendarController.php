<?php

namespace App\Http\Controllers;

use App\Models\ChiTietPhieu;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RentalCalendarController extends Controller
{
    public function __invoke(Request $request, MauTrangPhuc $mau): JsonResponse
    {
        $validated = $request->validate(['thang' => ['required', 'string', 'date_format:Y-m']]);
        $start = CarbonImmutable::createFromFormat('!Y-m', $validated['thang']);
        $end = $start->endOfMonth()->startOfDay();
        $lastOccupiedDay = $end->addDays(PhieuThue::CLEANING_DAYS);
        $sizes = $mau->cacCo()->orderBy('id')->get();

        $reserved = [];
        $lines = ChiTietPhieu::query()
            ->whereIn('co_trang_phuc_id', $sizes->modelKeys())
            ->with('phieuThue')
            ->select('chi_tiet_phieu.*')
            ->selectSub(PhieuThue::soChiecMatCua('chi_tiet_phieu.id'), 'so_mat')
            ->whereHas('phieuThue', fn (Builder $query) => $query->overlappingRental($start, $end))
            ->get();

        foreach ($lines as $line) {
            $rental = $line->phieuThue;
            $firstDay = $start->max($rental->tu_ngay->toImmutable());
            $lastDay = $lastOccupiedDay->min(PhieuThue::ngayCuoiGiuDo($rental->trang_thai, $rental->den_ngay, $rental->tra_luc));

            for ($day = $firstDay; $day <= $lastDay; $day = $day->addDay()) {
                $date = $day->toDateString();
                $reserved[$line->co_trang_phuc_id][$date] = ($reserved[$line->co_trang_phuc_id][$date] ?? 0) + $line->so_luong - (int) $line->so_mat;
            }
        }

        $fullDates = [];
        $fullBySize = array_fill_keys($sizes->modelKeys(), []);
        for ($day = $start; $day <= $end; $day = $day->addDay()) {
            $date = $day->toDateString();
            $cleaningDate = $day->addDays(PhieuThue::CLEANING_DAYS)->toDateString();
            $hasAvailableSize = false;

            foreach ($sizes as $size) {
                $usage = $reserved[$size->id] ?? [];
                if (max($usage[$date] ?? 0, $usage[$cleaningDate] ?? 0) >= $size->so_chiec) {
                    $fullBySize[$size->id][] = $date;
                } else {
                    $hasAvailableSize = true;
                }
            }

            if (! $hasAvailableSize) {
                $fullDates[] = $date;
            }
        }

        return response()->json([
            'mau_trang_phuc_id' => $mau->id,
            'slug' => $mau->slug,
            'thang' => $validated['thang'],
            'ngay_kin' => $fullDates,
            'theo_co' => $sizes->map(fn ($size) => [
                'co_trang_phuc_id' => $size->id,
                'co' => $size->co,
                'ngay_kin' => $fullBySize[$size->id],
            ])->values(),
        ]);
    }
}
