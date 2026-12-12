<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChiTietPhieu extends Model
{
    protected $table = 'chi_tiet_phieu';

    protected $fillable = [
        'phieu_thue_id',
        'co_trang_phuc_id',
        'so_luong',
        'gia_thue_ngay',
        'tien_coc_moi_chiec',
    ];

    public function phieuThue(): BelongsTo
    {
        return $this->belongsTo(PhieuThue::class, 'phieu_thue_id');
    }

    public function coTrangPhuc(): BelongsTo
    {
        return $this->belongsTo(CoTrangPhuc::class, 'co_trang_phuc_id');
    }

    public function kiemTraTraDo(): HasMany
    {
        return $this->hasMany(KiemTraTraDo::class, 'chi_tiet_phieu_id');
    }
}
