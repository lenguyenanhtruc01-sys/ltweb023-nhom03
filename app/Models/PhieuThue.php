<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PhieuThue extends Model
{
    protected $table = 'phieu_thue';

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
}
