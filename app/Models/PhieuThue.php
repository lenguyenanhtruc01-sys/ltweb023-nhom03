<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PhieuThue extends Model
{
    protected $fillable = [
        'khach_hang_id',
        'nhan_vien_giao_id',
        'tu_ngay',
        'den_ngay',
        'trang_thai',
    ];

    public const CLEANING_DAYS = 1;

    public const CLOSED_STATUSES = ['da_tra', 'tra_tre', 'mat_hong'];

    public const STOCK_STATUSES = ['cho_coc', 'da_coc', 'dang_thue', ...self::CLOSED_STATUSES];

    protected $table = 'phieu_thue';

    public function scopeOverlappingRental(Builder $query, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        // Existing start <= requested end + 1 AND (last held day) + 1 >= requested start.
        // So sánh "< ngày kế tiếp" để cột ngày lưu kèm giờ (SQLite) vẫn khớp ở biên.
        $sauNgayCuoi = $end->addDays(self::CLEANING_DAYS + 1)->toDateString();
        $dauKhoang = $start->subDays(self::CLEANING_DAYS)->toDateString();

        return $query->whereIn('trang_thai', self::STOCK_STATUSES)
            ->where('tu_ngay', '<', $sauNgayCuoi)
            ->where(fn (Builder $q) => $q->where('den_ngay', '>=', $dauKhoang)
                // Đồ chưa trả hoặc trả muộn vẫn giữ chỗ sau hạn hợp đồng.
                ->orWhere('trang_thai', 'dang_thue')
                ->orWhere('tra_luc', '>=', $dauKhoang));
    }

    /** Truy vấn con: số chiếc đã khai mất của một dòng phiếu (cột id truyền vào). */
    public static function soChiecMatCua(string $cotChiTietId): \Illuminate\Database\Query\Builder
    {
        return DB::table('kiem_tra_tra_do')
            ->selectRaw('COALESCE(SUM(so_luong), 0)')
            ->whereColumn('kiem_tra_tra_do.chi_tiet_phieu_id', $cotChiTietId)
            ->where('tinh_trang', 'mat');
    }

    /**
     * Ngày cuối cùng chiếc đồ còn bị giữ (đã gồm ngày giặt). Phiếu đang thuê quá hạn giữ đến hôm nay;
     * phiếu đã trả giữ theo ngày trả thực tế nếu muộn hơn hạn. Trả sớm vẫn giữ đến hết hạn hợp đồng:
     * khách đã trả tiền cả khoảng và lịch đã công bố các ngày đó là kín, không mở lại giữa chừng.
     */
    public static function ngayCuoiGiuDo(string $trangThai, mixed $denNgay, mixed $traLuc, ?CarbonImmutable $homNay = null): CarbonImmutable
    {
        $cuoi = CarbonImmutable::parse($denNgay)->startOfDay();
        if ($trangThai === 'dang_thue') {
            $cuoi = $cuoi->max(($homNay ?? CarbonImmutable::today())->startOfDay());
        } elseif ($traLuc !== null && in_array($trangThai, self::CLOSED_STATUSES, true)) {
            $cuoi = $cuoi->max(CarbonImmutable::parse($traLuc)->startOfDay());
        }

        return $cuoi->addDays(self::CLEANING_DAYS);
    }

    protected function casts(): array
    {
        return [
            'tu_ngay' => 'date',
            'den_ngay' => 'date',
            'coc_luc' => 'datetime',
            'giao_luc' => 'datetime',
            'huy_luc' => 'datetime',
            'tra_luc' => 'datetime',
        ];
    }

    public const NHAN_TRANG_THAI = [
        'cho_coc' => 'Chờ cọc',
        'da_coc' => 'Đã cọc',
        'dang_thue' => 'Đang thuê',
        'da_tra' => 'Đã trả',
        'tra_tre' => 'Trả trễ',
        'mat_hong' => 'Mất - hỏng',
        'da_huy' => 'Đã hủy',
    ];

    public function nhanTrangThai(): string
    {
        return self::NHAN_TRANG_THAI[$this->trang_thai] ?? $this->trang_thai;
    }

    public function tienCocCanThu(): int
    {
        // Dùng chi tiết đã nạp sẵn (danh sách nhiều phiếu) để tránh một truy vấn SUM mỗi dòng.
        if ($this->relationLoaded('chiTiet')) {
            return (int) $this->chiTiet->sum(fn ($ct) => $ct->so_luong * $ct->tien_coc_moi_chiec);
        }

        return (int) $this->chiTiet()->sum(DB::raw('so_luong * tien_coc_moi_chiec'));
    }

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'khach_hang_id');
    }

    public function nhanVienGiao(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nhan_vien_giao_id');
    }

    public function chiTiet(): HasMany
    {
        return $this->hasMany(ChiTietPhieu::class, 'phieu_thue_id');
    }

    public function thanhToanCoc(): HasMany
    {
        return $this->hasMany(ThanhToanCoc::class, 'phieu_thue_id');
    }
}
