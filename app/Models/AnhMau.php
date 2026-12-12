<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnhMau extends Model
{
    protected $table = 'anh_mau';

    protected $fillable = ['mau_trang_phuc_id', 'duong_dan', 'mo_ta_anh', 'thu_tu'];

    public function mauTrangPhuc(): BelongsTo
    {
        return $this->belongsTo(MauTrangPhuc::class, 'mau_trang_phuc_id');
    }
}
