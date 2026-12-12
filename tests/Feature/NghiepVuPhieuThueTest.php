<?php

namespace Tests\Feature;

use App\Models\ChiTietPhieu;
use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\KiemTraTraDo;
use App\Models\LichThuDo;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NghiepVuPhieuThueTest extends TestCase
{
    use RefreshDatabase;

    private User $khach;

    private User $nhanVien;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 09:00:00');
        $this->khach = User::factory()->create(['vai_tro' => 'khach_hang']);
        $this->nhanVien = User::factory()->create(['vai_tro' => 'nhan_vien']);
    }

    /** Phiếu 10/12–12/12: 2 áo dài cỡ M (100k/ngày, cọc 500k) và 1 vest cỡ L (200k/ngày, cọc 1tr). */
    private function taoPhieu(string $trangThai = 'cho_coc', array $them = []): PhieuThue
    {
        $danhMuc = DanhMuc::forceCreate(['ten' => 'Áo dài', 'slug' => 'ao-dai-'.uniqid()]);
        $phieu = PhieuThue::forceCreate($them + [
            'khach_hang_id' => $this->khach->id,
            'tu_ngay' => '2026-12-10',
            'den_ngay' => '2026-12-12',
            'trang_thai' => $trangThai,
        ]);

        foreach ([['M', 2, 100_000, 500_000], ['L', 1, 200_000, 1_000_000]] as [$co, $soLuong, $gia, $coc]) {
            $mau = MauTrangPhuc::forceCreate(['danh_muc_id' => $danhMuc->id, 'ten' => "Mẫu $co", 'slug' => uniqid('mau-')]);
            $coTrangPhuc = CoTrangPhuc::forceCreate([
                'mau_trang_phuc_id' => $mau->id, 'co' => $co, 'so_chiec' => 5, 'gia_thue_ngay' => $gia, 'tien_coc' => $coc,
            ]);
            ChiTietPhieu::forceCreate([
                'phieu_thue_id' => $phieu->id, 'co_trang_phuc_id' => $coTrangPhuc->id,
                'so_luong' => $soLuong, 'gia_thue_ngay' => $gia, 'tien_coc_moi_chiec' => $coc,
            ]);
        }

        return $phieu;
    }

    private function tinhTrang(PhieuThue $phieu, array $theoCo): array
    {
        return $phieu->chiTiet->load('coTrangPhuc')->mapWithKeys(
            fn ($ct) => [$ct->id => $theoCo[$ct->coTrangPhuc->co]]
        )->all();
    }

    public function test_vong_doi_day_du_tra_tre_va_hong(): void
    {
        $phieu = $this->taoPhieu();

        $this->actingAs($this->nhanVien)->post(route('staff.deposit', $phieu))->assertRedirect();
        $phieu->refresh();
        $this->assertSame('da_coc', $phieu->trang_thai);
        $this->assertSame(2_000_000, (int) $phieu->tien_coc_da_nhan);

        $this->post(route('staff.deliver', $phieu))->assertRedirect();
        $this->assertSame('dang_thue', $phieu->refresh()->trang_thai);
        $this->assertSame($this->nhanVien->id, $phieu->nhan_vien_giao_id);

        // Trả ngày 14/12, trễ 2 ngày; 1 áo dài hỏng nặng.
        $this->travelTo('2026-12-14 18:30:00');
        $this->post(route('staff.return', $phieu), [
            'tinh_trang' => $this->tinhTrang($phieu, ['M' => ['tot' => 1, 'hong_nang' => 1], 'L' => ['tot' => 1]]),
        ])->assertRedirect(route('rentals.handover'));

        $phieu->refresh();
        // Phí trễ: 2 ngày × (100k × 2 + 200k × 1) = 800k. Hỏng nặng: 70% × 500k = 350k.
        $this->assertSame('mat_hong', $phieu->trang_thai);
        $this->assertSame(1_150_000, (int) $phieu->tong_phi);
        $this->assertSame(850_000, (int) $phieu->tien_hoan_coc);
        $this->assertSame(0, (int) $phieu->tien_thu_them);
        $this->assertSame(3, KiemTraTraDo::count());
        $this->assertSame(2, (int) KiemTraTraDo::where('tinh_trang', 'hong_nang')->value('so_ngay_tre'));
    }

    public function test_tra_dung_han_va_phi_vuot_coc(): void
    {
        $dungHan = $this->taoPhieu('dang_thue', ['tien_coc_da_nhan' => 2_000_000]);
        $this->travelTo('2026-12-12 20:00:00');
        $this->actingAs($this->nhanVien)->post(route('staff.return', $dungHan), [
            'tinh_trang' => $this->tinhTrang($dungHan, ['M' => ['tot' => 2], 'L' => ['tot' => 1]]),
        ]);
        $dungHan->refresh();
        $this->assertSame('da_tra', $dungHan->trang_thai);
        $this->assertSame(2_000_000, (int) $dungHan->tien_hoan_coc);

        // Mất cả 3 chiếc và trễ 1 ngày: 2tr + 400k > cọc 2tr → thu thêm 400k, không hoàn âm.
        $mat = $this->taoPhieu('dang_thue', ['tien_coc_da_nhan' => 2_000_000]);
        $this->travelTo('2026-12-13 08:00:00');
        $this->post(route('staff.return', $mat), [
            'tinh_trang' => $this->tinhTrang($mat, ['M' => ['mat' => 2], 'L' => ['mat' => 1]]),
        ]);
        $mat->refresh();
        $this->assertSame(0, (int) $mat->tien_hoan_coc);
        $this->assertSame(400_000, (int) $mat->tien_thu_them);
    }

    public function test_tra_tre_khong_hong(): void
    {
        $phieu = $this->taoPhieu('dang_thue', ['tien_coc_da_nhan' => 2_000_000]);
        $this->travelTo('2026-12-13 10:00:00');
        $this->actingAs($this->nhanVien)->post(route('staff.return', $phieu), [
            'tinh_trang' => $this->tinhTrang($phieu, ['M' => ['tot' => 2], 'L' => ['tot' => 1]]),
        ]);
        $this->assertSame('tra_tre', $phieu->refresh()->trang_thai);
        $this->assertSame(400_000, (int) $phieu->tong_phi);
    }

    public function test_khai_sai_so_chiec_va_gui_hai_lan_bi_tu_choi(): void
    {
        $phieu = $this->taoPhieu('dang_thue', ['tien_coc_da_nhan' => 2_000_000]);
        $this->actingAs($this->nhanVien);

        $this->post(route('staff.return', $phieu), [
            'tinh_trang' => $this->tinhTrang($phieu, ['M' => ['tot' => 1], 'L' => ['tot' => 1]]),
        ])->assertSessionHasErrors();
        $this->assertSame(0, KiemTraTraDo::count());
        $this->assertSame('dang_thue', $phieu->refresh()->trang_thai);

        $duLieu = ['tinh_trang' => $this->tinhTrang($phieu, ['M' => ['tot' => 2], 'L' => ['tot' => 1]])];
        $this->post(route('staff.return', $phieu), $duLieu)->assertSessionHasNoErrors();
        $this->post(route('staff.return', $phieu), $duLieu)->assertSessionHasErrors('trang_thai');
        $this->assertSame(2, KiemTraTraDo::count());
    }

    public function test_chuyen_trang_thai_sai_thu_tu_bi_tu_choi(): void
    {
        $phieu = $this->taoPhieu();
        $this->actingAs($this->nhanVien)->post(route('staff.deliver', $phieu))->assertSessionHasErrors('trang_thai');
        $this->assertSame('cho_coc', $phieu->refresh()->trang_thai);
    }

    public function test_khach_xem_lich_su_va_huy_phieu_cho_coc(): void
    {
        $phieu = $this->taoPhieu();
        $daCoc = $this->taoPhieu('da_coc');

        $this->actingAs($this->khach)->getJson(route('rentals.orders'))->assertOk()->assertJsonCount(2);
        $this->get(route('rentals.orders'))->assertOk()->assertSee('#'.$phieu->id);

        $this->post(route('rentals.orders.cancel', $phieu))->assertRedirect();
        $this->assertSame('da_huy', $phieu->refresh()->trang_thai);

        $this->post(route('rentals.orders.cancel', $daCoc))->assertSessionHasErrors('trang_thai');
        $this->assertSame('da_coc', $daCoc->refresh()->trang_thai);
    }

    public function test_khach_khong_huy_duoc_phieu_nguoi_khac(): void
    {
        $phieu = $this->taoPhieu();
        $this->actingAs(User::factory()->create(['vai_tro' => 'khach_hang']))
            ->post(route('rentals.orders.cancel', $phieu))->assertForbidden();
        $this->assertSame('cho_coc', $phieu->refresh()->trang_thai);
    }

    public function test_trang_giao_nhan_chi_cho_nhan_vien(): void
    {
        $canGiao = $this->taoPhieu('da_coc');
        $quaHan = $this->taoPhieu('dang_thue', ['tu_ngay' => '2026-12-01', 'den_ngay' => '2026-12-05']);
        $chuaDenNgay = $this->taoPhieu('da_coc', ['tu_ngay' => '2026-12-20', 'den_ngay' => '2026-12-22']);

        $this->actingAs($this->khach)->get(route('rentals.handover'))->assertForbidden();
        $this->post(route('staff.deposit', $canGiao))->assertForbidden();

        $this->actingAs($this->nhanVien)->get(route('rentals.handover'))->assertOk()
            ->assertSee('#'.$canGiao->id)->assertSee('#'.$quaHan->id)->assertDontSee('#'.$chuaDenNgay->id);
        $this->get(route('staff.return.form', $quaHan))->assertOk();
    }

    public function test_nhac_han_tra_cho_khach(): void
    {
        $this->taoPhieu('dang_thue', ['den_ngay' => '2026-12-11']);
        $this->assertStringContainsString('sắp đến hạn trả ngày 11/12/2026', $this->chuTrenTrang($this->actingAs($this->khach)->get(route('home'))->assertOk()));

        $this->travelTo('2026-12-13 09:00:00');
        $this->assertStringContainsString('đã quá hạn trả ngày 11/12/2026', $this->chuTrenTrang($this->get(route('home'))));
    }

    public function test_dat_va_xac_nhan_lich_thu_do(): void
    {
        $this->actingAs($this->khach);
        $this->post(route('fittings.store'), ['hen_luc' => '2026-12-09 10:00'])->assertSessionHasErrors('hen_luc');
        $this->post(route('fittings.store'), ['hen_luc' => '2026-12-10 15:00', 'ghi_chu' => 'Thử áo dài'])
            ->assertSessionHasNoErrors();
        $lich = LichThuDo::sole();

        $this->actingAs($this->nhanVien)->get(route('rentals.handover'))->assertSee('Thử áo dài');
        $this->post(route('staff.fitting.confirm', $lich))->assertRedirect();
        $this->assertSame('da_xac_nhan', $lich->refresh()->trang_thai);
    }

    /** Chữ hiển thị trên trang, gộp khoảng trắng như trình duyệt, để test không phụ thuộc cách xuống dòng trong HTML. */
    private function chuTrenTrang(\Illuminate\Testing\TestResponse $trang): string
    {
        return preg_replace('/\s+/u', ' ', strip_tags($trang->getContent()));
    }
}
