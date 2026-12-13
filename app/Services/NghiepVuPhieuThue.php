<?php

namespace App\Services;

use App\Models\CoTrangPhuc;
use App\Models\PhieuThue;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Vòng đời phiếu thuê: cho_coc → da_coc → dang_thue → da_tra | tra_tre | mat_hong,
 * và cho_coc → da_huy khi khách tự hủy.
 */
class NghiepVuPhieuThue
{
    public const TINH_TRANG = ['tot', 'hong_nhe', 'hong_nang', 'mat'];

    public function huyBoiKhach(PhieuThue $phieu, User $khach): void
    {
        abort_unless($phieu->khach_hang_id === $khach->id, 403);

        $this->chuyenTrangThai($phieu, 'cho_coc', ['trang_thai' => 'da_huy', 'huy_luc' => now()]);
    }

    /** $them: cột ghi kèm, ví dụ mã giao dịch khi cọc qua payOS. */
    public function xacNhanCoc(PhieuThue $phieu, array $them = []): void
    {
        $this->chuyenTrangThai($phieu, 'cho_coc', $them + [
            'trang_thai' => 'da_coc',
            'tien_coc_da_nhan' => $phieu->tienCocCanThu(),
            'coc_luc' => now(),
        ]);
    }

    public function giaoDo(PhieuThue $phieu, User $nhanVien): void
    {
        // Kho chỉ giữ chiếc cho phiếu trong khoảng ngày thuê: giao sớm hay giao phiếu đã hết hạn đều lấy đồ của lượt khác.
        if ($phieu->tu_ngay->copy()->startOfDay()->gt(today())) {
            throw ValidationException::withMessages([
                'trang_thai' => "Phiếu #{$phieu->id} thuê từ {$phieu->tu_ngay->format('d/m/Y')}, chưa giao đồ trước ngày này được.",
            ]);
        }
        if ($phieu->den_ngay->copy()->startOfDay()->lt(today())) {
            throw ValidationException::withMessages([
                'trang_thai' => "Phiếu #{$phieu->id} đã hết hạn thuê ngày {$phieu->den_ngay->format('d/m/Y')}, khách không đến nhận nên không giao được nữa.",
            ]);
        }

        DB::transaction(function () use ($phieu, $nhanVien) {
            $homNay = CarbonImmutable::today();
            $denNgay = CarbonImmutable::parse($phieu->den_ngay)->startOfDay();
            $chiTiet = $phieu->chiTiet()->get();
            // Khóa các cỡ như luồng đặt thuê rồi kiểm đồ thực có: tính cả đồ lượt trước chưa trả hoặc đang giặt.
            $co = CoTrangPhuc::whereIn('id', $chiTiet->pluck('co_trang_phuc_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($chiTiet as $dong) {
                $daGiu = app(DatThueTrangPhuc::class)->soChiecGiuCaoNhat($dong->co_trang_phuc_id, $homNay, $denNgay);
                if ($daGiu > (int) $co[$dong->co_trang_phuc_id]->so_chiec) {
                    throw ValidationException::withMessages([
                        'trang_thai' => "Cỡ {$co[$dong->co_trang_phuc_id]->co} chưa đủ đồ để giao phiếu #{$phieu->id}: còn chiếc của lượt trước chưa trả hoặc đang giặt.",
                    ]);
                }
            }

            $this->chuyenTrangThai($phieu, 'da_coc', [
                'trang_thai' => 'dang_thue',
                'nhan_vien_giao_id' => $nhanVien->id,
                'giao_luc' => now(),
            ]);
        });
    }

    /**
     * Nhận trả toàn bộ phiếu. $tinhTrang: [chi_tiet_phieu_id => [tot|hong_nhe|hong_nang|mat => số chiếc]].
     * Tổng số chiếc khai cho mỗi dòng phải bằng số chiếc đã thuê của dòng đó.
     * @return array{phieu: PhieuThue, phieu_thieu_do: list<int>}
     */
    public function traDo(PhieuThue $phieu, User $nhanVien, array $tinhTrang, CarbonInterface $luc): array
    {
        return DB::transaction(function () use ($phieu, $nhanVien, $tinhTrang, $luc) {
            // Khóa phiếu để hai lần bấm "nhận trả" không ghi trùng kiểm tra.
            $phieu = PhieuThue::whereKey($phieu->getKey())->lockForUpdate()->firstOrFail();
            $this->batBuocTrangThai($phieu, 'dang_thue');

            $ketQua = self::tinhPhiTraDo($phieu, $tinhTrang, $luc);
            $coBiMat = [];

            foreach ($ketQua['dong'] as $dong) {
                $dong['chi_tiet']->kiemTraTraDo()->forceCreate([
                    'nhan_vien_id' => $nhanVien->id,
                    'nhan_tra_luc' => $luc,
                    'tinh_trang' => $dong['tinh_trang'],
                    'so_luong' => $dong['so_luong'],
                    'so_ngay_tre' => $ketQua['so_ngay_tre'],
                    'phi_tre' => $dong['phi_tre'],
                    'phi_hu_hong' => $dong['phi_hu_hong'],
                ]);

                // Chiếc khai mất không còn để cho thuê: trừ khỏi số chiếc của cỡ.
                if ($dong['tinh_trang'] === 'mat') {
                    $co = CoTrangPhuc::whereKey($dong['chi_tiet']->co_trang_phuc_id)->lockForUpdate()->first();
                    if ($co !== null) {
                        $co->forceFill(['so_chiec' => max(0, $co->so_chiec - $dong['so_luong'])])->save();
                        $coBiMat[$co->id] = $co;
                    }
                }
            }

            $phieu->forceFill([
                'trang_thai' => $ketQua['trang_thai'],
                'tra_luc' => $luc,
                'tong_phi' => $ketQua['tong_phi'],
                'tien_hoan_coc' => $ketQua['tien_hoan_coc'],
                'tien_thu_them' => $ketQua['tien_thu_them'],
            ])->save();

            $phieuThieuDo = [];
            foreach ($coBiMat as $co) {
                array_push($phieuThieuDo, ...app(DatThueTrangPhuc::class)->phieuThieuDo($co));
            }

            return ['phieu' => $phieu, 'phieu_thieu_do' => array_values(array_unique($phieuThieuDo))];
        });
    }

    /**
     * Tính phí trả đồ, không ghi gì vào CSDL.
     */
    public static function tinhPhiTraDo(PhieuThue $phieu, array $tinhTrang, CarbonInterface $luc): array
    {
        $soNgayTre = max(0, (int) $phieu->den_ngay->copy()->startOfDay()
            ->diffInDays($luc->copy()->startOfDay(), false));
        $heSoTre = config('rentals.he_so_phi_tre_ngay');
        $tyLe = config('rentals.ty_le_phi_tinh_trang');

        $dong = [];
        $loi = [];
        $coHuHong = false;

        foreach ($phieu->chiTiet as $chiTiet) {
            $khai = array_map('intval', $tinhTrang[$chiTiet->id] ?? []);
            $khai = array_intersect_key($khai, array_flip(self::TINH_TRANG));

            if (min($khai ?: [0]) < 0 || array_sum($khai) !== (int) $chiTiet->so_luong) {
                $loi["tinh_trang.{$chiTiet->id}"] = "Dòng {$chiTiet->id}: tổng số chiếc khai phải bằng {$chiTiet->so_luong}.";

                continue;
            }

            foreach (array_filter($khai) as $trangThai => $soLuong) {
                $coHuHong = $coHuHong || $trangThai !== 'tot';
                $dong[] = [
                    'chi_tiet' => $chiTiet,
                    'tinh_trang' => $trangThai,
                    'so_luong' => $soLuong,
                    'phi_tre' => (int) round($soNgayTre * $heSoTre * $chiTiet->gia_thue_ngay * $soLuong),
                    'phi_hu_hong' => (int) round($tyLe[$trangThai] * $chiTiet->tien_coc_moi_chiec * $soLuong),
                ];
            }
        }

        if ($loi) {
            throw ValidationException::withMessages($loi);
        }

        $tongPhi = array_sum(array_column($dong, 'phi_tre')) + array_sum(array_column($dong, 'phi_hu_hong'));
        $coc = (int) $phieu->tien_coc_da_nhan;

        return [
            'dong' => $dong,
            'so_ngay_tre' => $soNgayTre,
            'tong_phi' => $tongPhi,
            'tien_hoan_coc' => max(0, $coc - $tongPhi),
            'tien_thu_them' => max(0, $tongPhi - $coc),
            'trang_thai' => $coHuHong ? 'mat_hong' : ($soNgayTre > 0 ? 'tra_tre' : 'da_tra'),
        ];
    }

    private function chuyenTrangThai(PhieuThue $phieu, string $tu, array $giaTri): void
    {
        // Cập nhật có điều kiện để hai yêu cầu đồng thời không cùng chuyển một phiếu.
        $soDong = PhieuThue::whereKey($phieu->getKey())->where('trang_thai', $tu)->update($giaTri + ['updated_at' => now()]);

        if ($soDong === 0) {
            $this->batBuocTrangThai($phieu->refresh(), $tu);
        }

        $phieu->refresh();
    }

    private function batBuocTrangThai(PhieuThue $phieu, string $canCo): void
    {
        if ($phieu->trang_thai !== $canCo) {
            throw ValidationException::withMessages([
                'trang_thai' => "Phiếu #{$phieu->id} đang ở trạng thái {$phieu->trang_thai}, không thực hiện được thao tác này.",
            ]);
        }
    }
}
