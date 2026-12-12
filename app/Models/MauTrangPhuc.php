<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MauTrangPhuc extends Model
{
    protected $table = 'mau_trang_phuc';

    protected $fillable = ['danh_muc_id', 'ten', 'slug', 'mo_ta'];

    public function danhMuc(): BelongsTo
    {
        return $this->belongsTo(DanhMuc::class, 'danh_muc_id');
    }

    public function cacCo(): HasMany
    {
        return $this->hasMany(CoTrangPhuc::class, 'mau_trang_phuc_id');
    }

    public function anh(): HasMany
    {
        return $this->hasMany(AnhMau::class, 'mau_trang_phuc_id');
    }
}
