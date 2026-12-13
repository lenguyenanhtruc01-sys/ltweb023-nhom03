<?php

namespace Tests\Feature;

use App\Models\ChiTietPhieu;
use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\ThanhToanCoc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RaSoatVong2Test extends TestCase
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


    public function test_tra_do_mat_canh_bao_cac_phieu_thieu_do(): void
    {
        $co = $this->taoCo(2);
        $tra = $this->taoPhieu($co, '2026-12-10', '2026-12-12', 'dang_thue');
        $daCoc = $this->taoPhieu($co, '2026-12-16', '2026-12-16', 'da_coc');
        $choCoc = $this->taoPhieu($co, '2026-12-17', '2026-12-17', 'cho_coc');
        $duDo = $this->taoPhieu($co, '2026-12-20', '2026-12-20', 'da_coc');
        $nhanVien = User::factory()->create(['vai_tro' => 'nhan_vien']);

        $this->actingAs($nhanVien)->post(route('staff.return', $tra), [
            'tinh_trang' => [$tra->chiTiet()->value('id') => ['mat' => 1]],
        ])->assertRedirect(route('rentals.handover'));
        $this->assertSame(1, (int) $co->refresh()->so_chiec);
        $this->assertSame('mat_hong', $tra->refresh()->trang_thai);
        $this->assertSame('da_coc', $daCoc->refresh()->trang_thai);
        $this->assertSame('cho_coc', $choCoc->refresh()->trang_thai);

        $this->get(route('rentals.handover'))->assertOk()
            ->assertSee("Thiếu đồ cho phiếu #{$daCoc->id}, #{$choCoc->id}.")
            ->assertDontSee("Thiếu đồ cho phiếu #{$daCoc->id}, #{$choCoc->id}, #{$duDo->id}");
    }

    public function test_khong_giam_kho_trong_ngay_giat_sau_khi_tra(): void
    {
        $this->kiemTraKhongGiamKho('da_tra', ['tra_luc' => '2026-12-11 08:00:00']);
    }

    public function test_khong_giam_kho_khi_do_qua_han_chua_ve(): void
    {
        $this->kiemTraKhongGiamKho('dang_thue');
    }

    private function kiemTraKhongGiamKho(string $trangThai, array $them = []): void
    {
        $co = $this->taoCo(2);
        $this->taoPhieu($co, '2026-12-08', '2026-12-11', $trangThai, 2, $them);
        $quanTri = User::factory()->create(['vai_tro' => 'quan_tri']);

        $this->actingAs($quanTri)->put(route('admin.sizes.update', $co), [
            'co' => 'M', 'so_chiec' => 1, 'gia_thue_ngay' => 100_000, 'tien_coc' => 200_000,
        ])->assertSessionHasErrors('so_chiec');
        $this->assertSame(2, (int) $co->refresh()->so_chiec);
    }

    public function test_khong_tao_link_payos_cho_phieu_da_qua_ngay_bat_dau(): void
    {
        $phieu = $this->taoPhieu($this->taoCo(), '2026-12-11', '2026-12-13', 'cho_coc');
        config([
            'services.payos.client_id' => 'client-test',
            'services.payos.api_key' => 'api-test',
            'services.payos.checksum_key' => 'checksum-test',
        ]);
        Http::fake(['https://api-merchant.payos.vn/v2/payment-requests' => fn ($request) => Http::response([
            'code' => '00', 'data' => [
                'orderCode' => $request['orderCode'], 'amount' => $request['amount'], 'currency' => 'VND',
                'paymentLinkId' => 'test-link', 'checkoutUrl' => 'https://pay.payos.vn/web/test-link',
            ],
        ])]);
        Http::preventStrayRequests();

        $this->actingAs($this->khach)->postJson(route('rentals.deposit.store', $phieu))
            ->assertUnprocessable()->assertJsonValidationErrors('thanh_toan');
        Http::assertNothingSent();
    }

    public function test_webhook_phieu_qua_ngay_bat_dau_hoac_da_huy_can_doi_soat(): void
    {
        config(['services.payos.checksum_key' => 'checksum-test']);
        $co = $this->taoCo();
        foreach (['cho_coc', 'da_huy'] as $trangThai) {
            $tu = $trangThai === 'cho_coc' ? '2026-12-11' : '2026-12-13';
            $phieu = $this->taoPhieu($co, $tu, '2026-12-14', $trangThai);
            $giaoDich = $this->taoGiaoDich($phieu, now()->addMinutes(10));
            $duLieu = [
                'amount' => $giaoDich->so_tien, 'code' => '00', 'currency' => 'VND',
                'orderCode' => $giaoDich->order_code, 'paymentLinkId' => $giaoDich->payment_link_id,
                'reference' => 'GD-'.$giaoDich->id,
            ];
            $this->postJson(route('api.payos.webhook'), [
                'data' => $duLieu,
                'signature' => hash_hmac('sha256', http_build_query($duLieu), 'checksum-test'),
            ])->assertNoContent();
            $this->assertSame(ThanhToanCoc::CAN_DOI_SOAT, $giaoDich->refresh()->trang_thai);
            $this->assertSame($giaoDich->so_tien, $giaoDich->so_tien_da_nhan);
            $this->assertSame($trangThai, $phieu->refresh()->trang_thai);
        }
    }

    public function test_giu_phieu_qua_han_khi_link_payos_con_hieu_luc(): void
    {
        $co = $this->taoCo();
        $them = ['created_at' => now()->subHours((int) config('rentals.han_giu_cho_coc_gio') + 1)];
        $conHan = $this->taoPhieu($co, '2026-12-13', '2026-12-13', 'cho_coc', 1, $them);
        $hetHan = $this->taoPhieu($co, '2026-12-14', '2026-12-14', 'cho_coc', 1, $them);
        $this->taoGiaoDich($conHan, now()->addMinute());
        $this->taoGiaoDich($hetHan, now());

        $this->actingAs(User::factory()->create(['vai_tro' => 'nhan_vien']))
            ->get(route('rentals.handover'))->assertOk();

        $this->assertSame('cho_coc', $conHan->refresh()->trang_thai);
        $this->assertSame('da_huy', $hetHan->refresh()->trang_thai);
    }

    private function taoGiaoDich(PhieuThue $phieu, $hetHan): ThanhToanCoc
    {
        return $phieu->thanhToanCoc()->forceCreate([
            'order_code' => 100_000_000_000_000 + $phieu->id,
            'payment_link_id' => 'link-'.$phieu->id,
            'so_tien' => $phieu->tienCocCanThu(),
            'trang_thai' => ThanhToanCoc::CHO_THANH_TOAN,
            'het_han_luc' => $hetHan,
        ]);
    }

    public function test_man_hinh_giao_nhan_cho_phep_tra_som(): void
    {
        $phieu = $this->taoPhieu($this->taoCo(), '2026-12-11', '2026-12-14', 'dang_thue');
        $this->actingAs(User::factory()->create(['vai_tro' => 'nhan_vien']))
            ->get(route('rentals.handover'))->assertOk()
            ->assertSee(route('staff.return.form', $phieu))->assertSee('Đang thuê');
    }
}

