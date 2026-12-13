<?php

namespace App\Services;

use App\Models\ChiTietPhieu;
use App\Models\CoTrangPhuc;
use App\Models\PhieuThue;
use App\Models\ThanhToanCoc;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DatThueTrangPhuc
{
    public const DAT_TRUOC_TOI_DA_NGAY = 365;

    public const THUE_TOI_DA_NGAY = 60;

    public function soLuongConTrong(int $coTrangPhucId, CarbonImmutable $tuNgay, CarbonImmutable $denNgay, ?CoTrangPhuc $lockedSize = null): int
    {
        $size = $lockedSize ?? CoTrangPhuc::find($coTrangPhucId);
        if (! $size) {
            throw ValidationException::withMessages([
                'mau_thue' => 'Cỡ trang phục không tồn tại.',
            ]);
        }

        return max(0, (int) $size->so_chiec - $this->soChiecGiuCaoNhat($coTrangPhucId, $tuNgay, $denNgay));
    }

    /** Số chiếc của cỡ bị giữ nhiều nhất trong một ngày thuộc [tuNgay, denNgay + ngày giặt]. */
    public function soChiecGiuCaoNhat(int $coTrangPhucId, CarbonImmutable $tuNgay, CarbonImmutable $denNgay): int
    {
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
            ->whereIn('chi_tiet_phieu.phieu_thue_id', PhieuThue::query()->overlappingRental($tuNgay, $denNgay)->select('id'))
            ->select([
                'phieu_thue.tu_ngay',
                'phieu_thue.den_ngay',
                'phieu_thue.trang_thai',
                'phieu_thue.tra_luc',
                'chi_tiet_phieu.so_luong',
            ])
            // Chiếc khai mất đã bị trừ khỏi so_chiec, không tính giữ thêm lần nữa.
            ->selectSub(PhieuThue::soChiecMatCua('chi_tiet_phieu.id'), 'so_mat')
            ->get();

        foreach ($lines as $line) {
            $rentalStart = CarbonImmutable::parse($line->tu_ngay)->startOfDay();
            $occupiedEnd = PhieuThue::ngayCuoiGiuDo($line->trang_thai, $line->den_ngay, $line->tra_luc);

            $first = $tuNgay->max($rentalStart);
            $candidateOccupiedEnd = $denNgay->addDays(PhieuThue::CLEANING_DAYS);
            $last = $candidateOccupiedEnd->min($occupiedEnd);

            for ($day = $first; $day <= $last; $day = $day->addDay()) {
                $usage[$day->toDateString()] += (int) $line->so_luong - (int) $line->so_mat;
            }
        }

        return max($usage);
    }

    /** Số chiếc tối thiểu cỡ này phải có để đáp ứng mọi lượt giữ đồ từ hôm nay. */
    public function soChiecDaCamKet(CoTrangPhuc $size): int
    {
        $homNay = CarbonImmutable::today();
        $cuoi = PhieuThue::query()
            ->whereIn('trang_thai', PhieuThue::STOCK_STATUSES)
            ->whereHas('chiTiet', fn ($q) => $q->where('co_trang_phuc_id', $size->id))
            ->max('den_ngay');
        if ($cuoi === null) {
            return 0;
        }

        $cuoi = CarbonImmutable::parse($cuoi)->startOfDay()->max($homNay);

        return $this->soChiecGiuCaoNhat($size->id, $homNay, $cuoi);
    }

    /** @return list<int> */
    public function phieuThieuDo(CoTrangPhuc $size): array
    {
        if ($this->soChiecDaCamKet($size) <= $size->so_chiec) {
            return [];
        }

        $homNay = CarbonImmutable::today();

        return PhieuThue::whereIn('trang_thai', ['cho_coc', 'da_coc'])
            ->whereDate('den_ngay', '>=', $homNay)
            ->whereHas('chiTiet', fn ($q) => $q->where('co_trang_phuc_id', $size->id))
            ->orderBy('id')->get(['id', 'tu_ngay', 'den_ngay'])
            ->filter(fn (PhieuThue $phieu) => $this->soChiecGiuCaoNhat(
                $size->id, $homNay->max(CarbonImmutable::instance($phieu->tu_ngay)),
                CarbonImmutable::instance($phieu->den_ngay),
            ) > $size->so_chiec)
            ->modelKeys();
    }

    private function danhSachNgay(CarbonImmutable $tuNgay, CarbonImmutable $denNgay): array
    {
        $dates = [];
        for ($day = $tuNgay; $day <= $denNgay; $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }
        return $dates;
    }

    public static function huyPhieuChoCocHetHan(): void
    {
        $bayGio = CarbonImmutable::now();

        PhieuThue::where('trang_thai', 'cho_coc')
            ->where('created_at', '<', $bayGio->subHours((int) config('rentals.han_giu_cho_coc_gio')))
            ->whereDoesntHave('thanhToanCoc', fn ($q) => $q
                ->where('trang_thai', ThanhToanCoc::CHO_THANH_TOAN)
                ->where('het_han_luc', '>', $bayGio)
                ->whereNull('nhan_luc'))
            ->update(['trang_thai' => 'da_huy', 'huy_luc' => $bayGio]);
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
        if ($tuNgay->gt($today->addDays(self::DAT_TRUOC_TOI_DA_NGAY))) {
            throw ValidationException::withMessages([
                'tu_ngay' => 'Chỉ nhận đặt trước tối đa '.self::DAT_TRUOC_TOI_DA_NGAY.' ngày.',
            ]);
        }
        if ($tuNgay->diffInDays($denNgay) + 1 > self::THUE_TOI_DA_NGAY) {
            throw ValidationException::withMessages([
                'den_ngay' => 'Mỗi phiếu thuê tối đa '.self::THUE_TOI_DA_NGAY.' ngày.',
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

        self::huyPhieuChoCocHetHan();

        return DB::transaction(function () use ($khach, $tuNgay, $denNgay, $items) {
            // Khóa khách để các yêu cầu đặt đồng thời cùng dùng một giới hạn.
            User::whereKey($khach->id)->lockForUpdate()->firstOrFail();
            if (PhieuThue::where('khach_hang_id', $khach->id)->where('trang_thai', 'cho_coc')->count() >= 3) {
                throw ValidationException::withMessages([
                    'phieu_thue' => 'Bạn chỉ có thể giữ tối đa 3 phiếu chờ cọc.',
                ]);
            }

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

            // Thuê theo lớp: tổng số bộ của cả phiếu đạt mốc thì mọi dòng được giảm giá thuê (không giảm cọc).
            $tongSoBo = array_sum(array_column($items, 'so_luong'));
            $uuDai = app(ClassRentalDiscountService::class);

            foreach ($items as $item) {
                $size = $sizes[(int) $item['co_trang_phuc_id']];
                ChiTietPhieu::create([
                    'phieu_thue_id' => $rental->id,
                    'co_trang_phuc_id' => $size->id,
                    'so_luong' => (int) $item['so_luong'],
                    'gia_thue_ngay' => $uuDai->donGiaSauGiam((int) $size->gia_thue_ngay, $tongSoBo),
                    'tien_coc_moi_chiec' => $size->tien_coc,
                ]);
            }

            return $rental->load('chiTiet.coTrangPhuc.mauTrangPhuc');
        });
    }
}
