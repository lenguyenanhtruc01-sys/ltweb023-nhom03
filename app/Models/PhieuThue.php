<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
