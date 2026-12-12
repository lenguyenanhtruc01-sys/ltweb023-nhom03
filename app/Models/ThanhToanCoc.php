<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThanhToanCoc extends Model
{
    public const CHO_THANH_TOAN = 'cho_thanh_toan';

    public const DA_THANH_TOAN = 'da_thanh_toan';

    public const DA_HUY = 'da_huy';

    public const HET_HAN = 'het_han';

    public const CAN_DOI_SOAT = 'can_doi_soat';

    protected $table = 'thanh_toan_coc';

    protected function casts(): array
    {
        return [
            'order_code' => 'integer',
            'so_tien' => 'integer',
            'so_tien_da_nhan' => 'integer',
            'het_han_luc' => 'datetime',
            'nhan_luc' => 'datetime',
        ];
    }

    public function phieuThue(): BelongsTo
    {
        return $this->belongsTo(PhieuThue::class, 'phieu_thue_id');
    }

    public function trangThaiHienThi(): string
    {
        if ($this->trang_thai === self::CHO_THANH_TOAN && $this->het_han_luc->isPast()) {
            return self::HET_HAN;
        }

        return $this->trang_thai;
    }
}
