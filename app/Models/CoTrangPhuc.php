<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoTrangPhuc extends Model
{
    protected $table = 'co_trang_phuc';

    public function mauTrangPhuc(): BelongsTo
    {
        return $this->belongsTo(MauTrangPhuc::class, 'mau_trang_phuc_id');
    }

    public function chiTietPhieu(): HasMany
    {
        return $this->hasMany(ChiTietPhieu::class, 'co_trang_phuc_id');
    }
}
