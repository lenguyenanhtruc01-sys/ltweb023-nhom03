<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PhieuThue extends Model
{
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
        ];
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
}
