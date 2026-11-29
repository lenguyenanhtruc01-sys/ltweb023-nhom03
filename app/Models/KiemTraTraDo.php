<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KiemTraTraDo extends Model
{
    protected $table = 'kiem_tra_tra_do';

    protected function casts(): array
    {
        return [
            'nhan_tra_luc' => 'datetime',
        ];
    }

    public function chiTietPhieu(): BelongsTo
    {
        return $this->belongsTo(ChiTietPhieu::class, 'chi_tiet_phieu_id');
    }

    public function nhanVien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nhan_vien_id');
    }
}
