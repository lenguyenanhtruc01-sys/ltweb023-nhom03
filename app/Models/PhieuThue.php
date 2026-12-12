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

    private const STOCK_STATUSES = ['cho_coc', 'da_coc', 'dang_thue', ...self::CLOSED_STATUSES];

    protected $table = 'phieu_thue';

    public function scopeOverlappingRental(Builder $query, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        // Existing start <= requested end + 1 AND existing end + 1 >= requested start.
        return $query->whereIn('trang_thai', self::STOCK_STATUSES)
            ->where('tu_ngay', '<=', $end->addDays(self::CLEANING_DAYS)->toDateString())
            ->where('den_ngay', '>=', $start->subDays(self::CLEANING_DAYS)->toDateString());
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
