<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LichThuDo extends Model
{
    protected $table = 'lich_thu_do';

    protected function casts(): array
    {
        return [
            'hen_luc' => 'datetime',
        ];
    }

    public function khachHang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'khach_hang_id');
    }

    public function mauTrangPhuc(): BelongsTo
    {
        return $this->belongsTo(MauTrangPhuc::class, 'mau_trang_phuc_id');
    }
}
