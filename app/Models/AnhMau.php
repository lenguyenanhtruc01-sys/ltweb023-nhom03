<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnhMau extends Model
{
    protected $table = 'anh_mau';

    public function mauTrangPhuc(): BelongsTo
    {
        return $this->belongsTo(MauTrangPhuc::class, 'mau_trang_phuc_id');
    }
}
