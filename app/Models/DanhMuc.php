<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DanhMuc extends Model
{
    protected $table = 'danh_muc';

    protected $fillable = ['ten', 'slug'];

    public function mauTrangPhuc(): HasMany
    {
        return $this->hasMany(MauTrangPhuc::class, 'danh_muc_id');
    }
}
