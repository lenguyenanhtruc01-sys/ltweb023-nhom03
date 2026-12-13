<?php

namespace Tests\Feature;

use App\Models\ChiTietPhieu;
use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Các lỗi tìm ra khi rà theo đề LTW23 (13/12/2026). */
class RaSoatNghiepVuTest extends TestCase
{
    use RefreshDatabase;

    private User $khach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-12 09:00:00');
        $this->khach = User::factory()->create(['vai_tro' => 'khach_hang']);
    }

    private function taoCo(int $soChiec = 1, int $gia = 100_000, string $slug = 'ao-dai-trang'): CoTrangPhuc
    {
        $danhMuc = DanhMuc::forceCreate(['ten' => 'Áo dài', 'slug' => uniqid('dm-')]);
        $mau = MauTrangPhuc::forceCreate(['danh_muc_id' => $danhMuc->id, 'ten' => 'Áo dài trắng', 'slug' => $slug]);

        return CoTrangPhuc::forceCreate([
            'mau_trang_phuc_id' => $mau->id, 'co' => 'M', 'so_chiec' => $soChiec, 'gia_thue_ngay' => $gia, 'tien_coc' => 200_000,
        ]);
    }

    /** Tạo phiếu qua Eloquent (cột ngày được cast như luồng đặt thật). */
    private function taoPhieu(CoTrangPhuc $co, string $tu, string $den, string $trangThai, int $soLuong = 1, array $them = []): PhieuThue
    {
        $phieu = PhieuThue::forceCreate($them + [
            'khach_hang_id' => $this->khach->id, 'tu_ngay' => $tu, 'den_ngay' => $den, 'trang_thai' => $trangThai,
        ]);
        ChiTietPhieu::forceCreate([
            'phieu_thue_id' => $phieu->id, 'co_trang_phuc_id' => $co->id, 'so_luong' => $soLuong,
            'gia_thue_ngay' => $co->gia_thue_ngay, 'tien_coc_moi_chiec' => $co->tien_coc,
        ]);

        return $phieu;
    }

    private function conTrong(string $tu, string $den, int $soLuong = 1): array
    {
        return $this->getJson("/api/tim-trang-trong?tu_ngay=$tu&den_ngay=$den&so_luong=$soLuong")->assertOk()->json('ket_qua');
    }

    public function test_do_qua_han_chua_tra_van_bi_giu(): void
    {
        $co = $this->taoCo();
        $this->taoPhieu($co, '2026-12-08', '2026-12-10', 'dang_thue');

        // Hôm nay 12/12 khách vẫn giữ đồ: hôm nay và ngày giặt 13/12 đều kín.
        $this->assertSame([], $this->conTrong('2026-12-12', '2026-12-12'));
        $this->assertSame([], $this->conTrong('2026-12-13', '2026-12-13'));
        $this->assertCount(1, $this->conTrong('2026-12-14', '2026-12-14'));
    }

    public function test_tra_muon_tinh_ngay_giat_tu_ngay_tra_thuc_te(): void
    {
        $co = $this->taoCo();
        $this->taoPhieu($co, '2026-12-08', '2026-12-10', 'tra_tre', 1, ['tra_luc' => '2026-12-12 08:00:00']);

        $this->assertSame([], $this->conTrong('2026-12-13', '2026-12-13'));
        $this->assertCount(1, $this->conTrong('2026-12-14', '2026-12-14'));
    }

    public function test_chiec_khai_mat_bi_tru_khoi_kho(): void
    {
        $co = $this->taoCo(3);
        $phieu = $this->taoPhieu($co, '2026-12-10', '2026-12-12', 'dang_thue', 2);
        $nhanVien = User::factory()->create(['vai_tro' => 'nhan_vien']);

        $this->actingAs($nhanVien)->post(route('staff.return', $phieu), [
            'tinh_trang' => [$phieu->chiTiet()->value('id') => ['tot' => 1, 'mat' => 1]],
        ])->assertRedirect();

        $this->assertSame('mat_hong', $phieu->refresh()->trang_thai);
        $this->assertSame(2, (int) $co->refresh()->so_chiec);
    }

    public function test_khong_giam_so_chiec_duoi_so_da_nhan_dat(): void
    {
        $co = $this->taoCo(3);
        $this->taoPhieu($co, '2026-12-20', '2026-12-21', 'da_coc', 2);
        $this->taoPhieu($co, '2026-12-21', '2026-12-22', 'cho_coc', 1);
        // Phiếu đã trả từ trước không còn ràng buộc.
        $this->taoPhieu($co, '2026-11-01', '2026-11-02', 'da_tra', 3, ['tra_luc' => '2026-11-02 10:00:00']);
        $quanTri = User::factory()->create(['vai_tro' => 'quan_tri']);
        $du = ['co' => 'M', 'gia_thue_ngay' => 100_000, 'tien_coc' => 200_000];

        $this->actingAs($quanTri)->put(route('admin.sizes.update', $co), $du + ['so_chiec' => 2])
            ->assertSessionHasErrors('so_chiec');
        $this->assertSame(3, (int) $co->refresh()->so_chiec);

        $this->put(route('admin.sizes.update', $co), ['so_chiec' => 3, 'gia_thue_ngay' => 90_000] + $du)
            ->assertSessionHasNoErrors();
        $this->assertSame(90_000, (int) $co->refresh()->gia_thue_ngay);
    }

    public function test_tim_do_trong_theo_so_chiec_can_thue(): void
    {
        $co = $this->taoCo(3);
        $this->taoPhieu($co, '2026-12-20', '2026-12-20', 'da_coc', 2);

        $this->assertCount(1, $this->conTrong('2026-12-20', '2026-12-20', 1));
        $this->assertSame([], $this->conTrong('2026-12-20', '2026-12-20', 2));
        $this->getJson('/api/tim-trang-trong?tu_ngay=2026-12-20&den_ngay=2027-03-01')->assertUnprocessable();
    }

    public function test_thue_theo_lop_luu_gia_da_giam(): void
    {
        $co = $this->taoCo(20, 100_000);

        $this->actingAs($this->khach)->postJson(route('rentals.store'), [
            'tu_ngay' => '2026-12-20', 'den_ngay' => '2026-12-20',
            'items' => [['co_trang_phuc_id' => $co->id, 'so_luong' => 10]],
        ])->assertCreated();

        $dong = ChiTietPhieu::sole();
        $this->assertSame(90_000, (int) $dong->gia_thue_ngay);
        $this->assertSame(200_000, (int) $dong->tien_coc_moi_chiec);
    }

    public function test_khong_giao_do_truoc_ngay_thue(): void
    {
        $co = $this->taoCo(2);
        $phieu = $this->taoPhieu($co, '2026-12-15', '2026-12-16', 'da_coc');
        $nhanVien = User::factory()->create(['vai_tro' => 'nhan_vien']);

        $this->actingAs($nhanVien)->post(route('staff.deliver', $phieu))->assertSessionHasErrors('trang_thai');
        $this->assertSame('da_coc', $phieu->refresh()->trang_thai);

        $this->travelTo('2026-12-15 08:00:00');
        $this->post(route('staff.deliver', $phieu))->assertSessionHasNoErrors();
        $this->assertSame('dang_thue', $phieu->refresh()->trang_thai);
    }

    public function test_goi_y_co_khi_mau_het_moi_co(): void
    {
        $this->taoCo(0);

        $this->getJson('/api/goi-y-co?chieu_cao=160&can_nang=50&mau_slug=ao-dai-trang')
            ->assertOk()->assertJsonPath('co_kha_dung', false);
    }

    public function test_lich_cuoi_thang_thay_phieu_bat_dau_dau_thang_sau(): void
    {
        $co = $this->taoCo();
        $this->taoPhieu($co, '2027-01-01', '2027-01-02', 'da_coc');

        // Đặt 31/12 cần ngày giặt 01/01 nhưng hôm đó đã kín.
        $this->getJson('/api/trang-phuc/ao-dai-trang/lich-kin?thang=2026-12')
            ->assertOk()->assertJsonFragment(['ngay_kin' => ['2026-12-31']]);
    }

    public function test_thong_bao_loi_bang_tieng_viet(): void
    {
        $this->post(route('register'), ['name' => 'A', 'email' => 'khong-hop-le', 'password' => '1', 'password_confirmation' => '2'])
            ->assertSessionHasErrors('email');

        $loi = session('errors')->first('email');
        $this->assertStringNotContainsString('must be', $loi);
        $this->assertStringContainsString('email', mb_strtolower($loi));
    }

    public function test_chiec_mat_khong_bi_tinh_giu_hai_lan(): void
    {
        $co = $this->taoCo(3);
        $phieu = $this->taoPhieu($co, '2026-12-10', '2026-12-12', 'dang_thue', 2);
        $nhanVien = User::factory()->create(['vai_tro' => 'nhan_vien']);
        $this->actingAs($nhanVien)->post(route('staff.return', $phieu), [
            'tinh_trang' => [$phieu->chiTiet()->value('id') => ['tot' => 1, 'mat' => 1]],
        ])->assertRedirect();

        // Kho còn 2 chiếc, 1 chiếc vừa trả đang giặt tới 13/12: ngày 13 còn đúng 1 chiếc.
        $this->assertSame(1, $this->conTrong('2026-12-13', '2026-12-13')[0]['so_con_trong']);
    }

    public function test_khong_giao_phieu_het_han_hoac_khi_do_chua_ve(): void
    {
        $co = $this->taoCo(1);
        $nhanVien = User::factory()->create(['vai_tro' => 'nhan_vien']);
        $khongDen = $this->taoPhieu($co, '2026-12-09', '2026-12-10', 'da_coc');
        $this->actingAs($nhanVien)->post(route('staff.deliver', $khongDen))->assertSessionHasErrors('trang_thai');

        // Lượt trước quá hạn chưa trả: phiếu hôm nay chưa giao được dù đã cọc.
        $this->taoPhieu($co, '2026-12-08', '2026-12-10', 'dang_thue');
        $homNay = $this->taoPhieu($co, '2026-12-12', '2026-12-12', 'da_coc');
        $this->post(route('staff.deliver', $homNay))->assertSessionHasErrors('trang_thai');
        $this->assertSame('da_coc', $homNay->refresh()->trang_thai);
    }

    public function test_gioi_han_ngay_dat_va_bao_gia_lop_khop_phieu(): void
    {
        $co = $this->taoCo(20, 100_005);
        $this->actingAs($this->khach);
        $this->postJson(route('rentals.store'), [
            'tu_ngay' => '2028-01-01', 'den_ngay' => '2028-01-01', 'items' => [['co_trang_phuc_id' => $co->id, 'so_luong' => 1]],
        ])->assertUnprocessable();
        $this->postJson(route('rentals.store'), [
            'tu_ngay' => '2026-12-20', 'den_ngay' => '2027-02-20', 'items' => [['co_trang_phuc_id' => $co->id, 'so_luong' => 1]],
        ])->assertUnprocessable();
        $this->getJson('/api/tim-trang-trong?tu_ngay=2026-12-20&den_ngay=2027-02-18')->assertUnprocessable();

        $this->getJson('/api/uu-dai-lop?so_luong=10&gia_thue_ngay=100005&so_ngay=1')
            ->assertOk()->assertJsonPath('tong_sau_giam', 900_050);
    }
}
