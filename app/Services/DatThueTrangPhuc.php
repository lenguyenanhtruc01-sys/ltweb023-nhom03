<?php

namespace App\Services;

use App\Models\ChiTietPhieu;
use App\Models\CoTrangPhuc;
use App\Models\PhieuThue;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DatThueTrangPhuc
{
    public function soLuongConTrong(int $coTrangPhucId, CarbonImmutable $tuNgay, CarbonImmutable $denNgay, ?CoTrangPhuc $lockedSize = null): int
    {
        $size = $lockedSize ?? CoTrangPhuc::find($coTrangPhucId);
        if (! $size) {
            throw ValidationException::withMessages([
                'mau_thue' => 'Cỡ trang phục không tồn tại.',
            ]);
        }

        $usage = array_fill_keys(
            $this->danhSachNgay(
                $tuNgay,
                $denNgay->addDays(PhieuThue::CLEANING_DAYS)
            ),
            0
        );

        $lines = ChiTietPhieu::query()
            ->join('phieu_thue', 'phieu_thue.id', '=', 'chi_tiet_phieu.phieu_thue_id')
            ->where('chi_tiet_phieu.co_trang_phuc_id', $coTrangPhucId)
            ->whereIn('phieu_thue.trang_thai', PhieuThue::STOCK_STATUSES)
            ->select([
                'phieu_thue.tu_ngay',
                'phieu_thue.den_ngay',
                'chi_tiet_phieu.so_luong',
            ])
            ->get();

        foreach ($lines as $line) {
            $rentalStart = CarbonImmutable::parse($line->tu_ngay)->startOfDay();
            $occupiedEnd = CarbonImmutable::parse($line->den_ngay)->startOfDay()
                ->addDays(PhieuThue::CLEANING_DAYS);

            $first = $tuNgay->max($rentalStart);
            $candidateOccupiedEnd = $denNgay->addDays(PhieuThue::CLEANING_DAYS);
            $last = $candidateOccupiedEnd->min($occupiedEnd);

            for ($day = $first; $day <= $last; $day = $day->addDay()) {
                $usage[$day->toDateString()] += (int) $line->so_luong;
            }
        }

        $peakUsage = max($usage);

        return max(0, (int) $size->so_chiec - $peakUsage);
    }

    private function danhSachNgay(CarbonImmutable $tuNgay, CarbonImmutable $denNgay): array
    {
        $dates = [];
        for ($day = $tuNgay; $day <= $denNgay; $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }
        return $dates;
    }

    public function dat(User $khach, CarbonImmutable $tuNgay, CarbonImmutable $denNgay, array $items): PhieuThue
    {
        $today = CarbonImmutable::today();
        if ($tuNgay->lt($today)) {
            throw ValidationException::withMessages([
                'tu_ngay' => 'Ngày thuê không được ở trong quá khứ.',
            ]);
        }
        if ($denNgay->lt($tuNgay)) {
            throw ValidationException::withMessages([
                'den_ngay' => 'Ngày trả phải bằng hoặc sau ngày thuê.',
            ]);
        }

        $normalized = [];
        foreach ($items as $item) {
            $id = (int) ($item['co_trang_phuc_id'] ?? 0);
            $quantity = (int) ($item['so_luong'] ?? 0);
            if ($id <= 0 || $quantity <= 0) {
                throw ValidationException::withMessages([
                    'mau_thue' => 'Dữ liệu cỡ hoặc số lượng không hợp lệ.',
                ]);
            }
            $normalized[$id] = ($normalized[$id] ?? 0) + $quantity;
        }
        $items = array_map(
            fn (int $id, int $quantity): array => [
                'co_trang_phuc_id' => $id,
                'so_luong' => $quantity,
            ],
            array_keys($normalized),
            array_values($normalized)
        );

        return DB::transaction(function () use ($khach, $tuNgay, $denNgay, $items) {
            $ids = array_map(
                fn (array $item): int => (int) $item['co_trang_phuc_id'],
                $items
            );

            sort($ids);
            $sizes = CoTrangPhuc::whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($sizes->count() !== count(array_unique($ids))) {
                throw ValidationException::withMessages([
                    'mau_thue' => 'Một hoặc nhiều cỡ trang phục không tồn tại.',
                ]);
            }

            foreach ($items as $item) {
                $size = $sizes[(int) $item['co_trang_phuc_id']];
                $quantity = (int) $item['so_luong'];
                $available = $this->soLuongConTrong(
                    $size->id,
                    $tuNgay,
                    $denNgay,
                    $size
                );

                if ($available < $quantity) {
                    throw ValidationException::withMessages([
                        'mau_thue' => "Cỡ {$size->co} không còn đủ {$quantity} chiếc trong khoảng ngày đã chọn.",
                    ]);
                }
            }

            $rental = PhieuThue::create([
                'khach_hang_id' => $khach->id,
                'tu_ngay' => $tuNgay->toDateString(),
                'den_ngay' => $denNgay->toDateString(),
                'trang_thai' => 'cho_coc',
            ]);

            foreach ($items as $item) {
                $size = $sizes[(int) $item['co_trang_phuc_id']];
                ChiTietPhieu::create([
                    'phieu_thue_id' => $rental->id,
                    'co_trang_phuc_id' => $size->id,
                    'so_luong' => (int) $item['so_luong'],
                    'gia_thue_ngay' => $size->gia_thue_ngay,
                    'tien_coc_moi_chiec' => $size->tien_coc,
                ]);
            }

            return $rental->load('chiTiet.coTrangPhuc.mauTrangPhuc');
        });
    }
}
