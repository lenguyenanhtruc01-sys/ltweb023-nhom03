<?php

namespace Tests\Feature;

use App\Models\ChiTietPhieu;
use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ThanhToanMoMoTest extends TestCase
{
    use RefreshDatabase;

    private const KHOA = 'khoa-bi-mat-test';

    private User $khach;

    private PhieuThue $phieu;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.momo.secret_key' => self::KHOA, 'services.momo.access_key' => 'ACCESS', 'services.momo.partner_code' => 'MOMO']);
        $this->khach = User::factory()->create(['vai_tro' => 'khach_hang']);

        $danhMuc = DanhMuc::forceCreate(['ten' => 'Áo dài', 'slug' => 'ao-dai']);
        $mau = MauTrangPhuc::forceCreate(['danh_muc_id' => $danhMuc->id, 'ten' => 'Áo dài trắng', 'slug' => 'ao-dai-trang']);
        $co = CoTrangPhuc::forceCreate(['mau_trang_phuc_id' => $mau->id, 'co' => 'M', 'so_chiec' => 5, 'gia_thue_ngay' => 100_000, 'tien_coc' => 500_000]);
        $this->phieu = PhieuThue::forceCreate([
            'khach_hang_id' => $this->khach->id, 'tu_ngay' => '2026-12-20', 'den_ngay' => '2026-12-21', 'trang_thai' => 'cho_coc',
        ]);
        ChiTietPhieu::forceCreate([
            'phieu_thue_id' => $this->phieu->id, 'co_trang_phuc_id' => $co->id,
            'so_luong' => 2, 'gia_thue_ngay' => 100_000, 'tien_coc_moi_chiec' => 500_000,
        ]);
    }

    /** Kết quả MoMo gửi về, ký theo đúng thứ tự trường với khóa test. */
    private function ketQua(array $doi = []): array
    {
        $kq = $doi + [
            'partnerCode' => 'MOMO', 'orderId' => "PT{$this->phieu->id}-20261213090000", 'requestId' => "PT{$this->phieu->id}-20261213090000",
            'amount' => '1000000', 'orderInfo' => "Dat coc phieu thue #{$this->phieu->id}", 'orderType' => 'momo_wallet',
            'transId' => '4088878653', 'resultCode' => '0', 'message' => 'Successful.', 'payType' => 'qr',
            'responseTime' => '1765591200000', 'extraData' => '',
        ];
        $chuoi = 'accessKey=ACCESS';
        foreach (['amount', 'extraData', 'message', 'orderId', 'orderInfo', 'orderType', 'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId'] as $ten) {
            $chuoi .= "&$ten=".$kq[$ten];
        }

        return $kq + ['signature' => hash_hmac('sha256', $chuoi, self::KHOA)];
    }

    public function test_tao_thanh_toan_gui_dung_tien_coc_va_chu_ky_roi_chuyen_sang_momo(): void
    {
        Http::fake(['test-payment.momo.vn/*' => Http::response(['resultCode' => 0, 'payUrl' => 'https://test-payment.momo.vn/pay/abc'])]);

        $this->actingAs($this->khach)->post("/phieu-thue/{$this->phieu->id}/thanh-toan-momo")
            ->assertRedirect('https://test-payment.momo.vn/pay/abc');

        Http::assertSent(function (HttpRequest $req) {
            $d = $req->data();
            $chuoi = collect(['accessKey', 'amount', 'extraData', 'ipnUrl', 'orderId', 'orderInfo', 'partnerCode', 'redirectUrl', 'requestId', 'requestType'])
                ->map(fn ($t) => "$t={$d[$t]}")->implode('&');

            return $d['amount'] === 1_000_000
                && $d['requestType'] === 'captureWallet'
                && str_ends_with($d['ipnUrl'], '/api/thanh-toan/momo/ipn')
                && str_ends_with($d['redirectUrl'], '/thanh-toan/momo/ket-qua')
                && $d['signature'] === hash_hmac('sha256', $chuoi, self::KHOA);
        });
    }

    public function test_momo_tu_choi_thi_bao_loi_va_khong_doi_trang_thai(): void
    {
        Http::fake(['test-payment.momo.vn/*' => Http::response(['resultCode' => 22, 'message' => 'Số tiền không hợp lệ'])]);

        $this->actingAs($this->khach)->from('/phieu-thue')->post("/phieu-thue/{$this->phieu->id}/thanh-toan-momo")
            ->assertRedirect('/phieu-thue')->assertSessionHasErrors('momo');
        $this->assertSame('cho_coc', $this->phieu->refresh()->trang_thai);
    }

    public function test_khach_khac_va_phieu_khong_cho_coc_khong_tao_duoc_thanh_toan(): void
    {
        Http::fake();
        $this->actingAs(User::factory()->create(['vai_tro' => 'khach_hang']))
            ->post("/phieu-thue/{$this->phieu->id}/thanh-toan-momo")->assertForbidden();

        $this->phieu->forceFill(['trang_thai' => 'da_huy'])->save();
        $this->actingAs($this->khach)->post("/phieu-thue/{$this->phieu->id}/thanh-toan-momo")->assertSessionHasErrors('momo');
        Http::assertNothingSent();
    }

    public function test_ket_qua_thanh_cong_chuyen_sang_da_coc_va_ipn_lap_lai_khong_loi(): void
    {
        $this->get('/thanh-toan/momo/ket-qua?'.http_build_query($this->ketQua()))
            ->assertRedirect(route('rentals.orders'))->assertSessionHas('thong_bao');

        $this->phieu->refresh();
        $this->assertSame('da_coc', $this->phieu->trang_thai);
        $this->assertSame(1_000_000, (int) $this->phieu->tien_coc_da_nhan);

        $this->postJson('/api/thanh-toan/momo/ipn', $this->ketQua())->assertNoContent();
        $this->assertSame('da_coc', $this->phieu->refresh()->trang_thai);
    }

    public function test_ipn_thanh_cong_khi_khach_khong_quay_lai(): void
    {
        $this->postJson('/api/thanh-toan/momo/ipn', $this->ketQua())->assertNoContent();
        $this->assertSame('da_coc', $this->phieu->refresh()->trang_thai);
    }

    public function test_khach_huy_tren_momo_thi_phieu_van_cho_coc(): void
    {
        $this->get('/thanh-toan/momo/ket-qua?'.http_build_query($this->ketQua(['resultCode' => '1006', 'message' => 'Người dùng từ chối'])))
            ->assertRedirect(route('rentals.orders'))->assertSessionHasErrors('momo');
        $this->assertSame('cho_coc', $this->phieu->refresh()->trang_thai);
    }

    public function test_sai_chu_ky_hoac_sai_so_tien_bi_tu_choi(): void
    {
        $sua = $this->ketQua();
        $sua['amount'] = '1'; // đổi số tiền sau khi ký
        $this->postJson('/api/thanh-toan/momo/ipn', $sua)->assertStatus(400);

        $this->postJson('/api/thanh-toan/momo/ipn', $this->ketQua(['amount' => '1000']))->assertStatus(400);
        $this->assertSame('cho_coc', $this->phieu->refresh()->trang_thai);
    }
}
