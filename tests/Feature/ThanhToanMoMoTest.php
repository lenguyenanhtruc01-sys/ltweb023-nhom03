<?php

namespace Tests\Feature;

use App\Models\ChiTietPhieu;
use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ThanhToanMoMoTest extends TestCase
{
    use RefreshDatabase;

    private const KHOA = 'khoa-bi-mat-test';

    private const TAO = 'https://momo.test/create';

    private const TRA_CUU = 'https://momo.test/query';

    private User $khach;

    private PhieuThue $phieu;

    private CoTrangPhuc $co;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.momo' => [
            'endpoint' => self::TAO, 'query_endpoint' => self::TRA_CUU,
            'partner_code' => 'MOMO', 'access_key' => 'ACCESS', 'secret_key' => self::KHOA,
        ]]);
        $this->khach = User::factory()->create(['vai_tro' => 'khach_hang']);

        $danhMuc = DanhMuc::forceCreate(['ten' => 'Áo dài', 'slug' => 'ao-dai']);
        $mau = MauTrangPhuc::forceCreate(['danh_muc_id' => $danhMuc->id, 'ten' => 'Áo dài trắng', 'slug' => 'ao-dai-trang']);
        $this->co = CoTrangPhuc::forceCreate(['mau_trang_phuc_id' => $mau->id, 'co' => 'M', 'so_chiec' => 5, 'gia_thue_ngay' => 100_000, 'tien_coc' => 500_000]);
        $this->phieu = $this->taoPhieu(500_000);
    }

    /** Phiếu chờ cọc gồm 2 chiếc, cọc mỗi chiếc $coc. */
    private function taoPhieu(int $coc): PhieuThue
    {
        $phieu = PhieuThue::forceCreate([
            'khach_hang_id' => $this->khach->id, 'tu_ngay' => '2026-12-20', 'den_ngay' => '2026-12-21', 'trang_thai' => 'cho_coc',
        ]);
        ChiTietPhieu::forceCreate([
            'phieu_thue_id' => $phieu->id, 'co_trang_phuc_id' => $this->co->id,
            'so_luong' => 2, 'gia_thue_ngay' => 100_000, 'tien_coc_moi_chiec' => $coc,
        ]);

        return $phieu;
    }

    private function maDon(string $giay = '00'): string
    {
        return "PT{$this->phieu->id}-202612130900{$giay}";
    }

    /** Kết quả MoMo gửi về trang web, ký đúng thứ tự trường bằng khóa test. */
    private function ketQua(array $doi = []): array
    {
        $kq = $doi + [
            'partnerCode' => 'MOMO', 'orderId' => $this->maDon(), 'requestId' => $this->maDon(),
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

    /** API tra cứu của MoMo trả lời giao dịch $maDon. */
    private function momoTraLoi(int $resultCode, string $maDon, string $transId = '4088878653', int $tien = 1_000_000): void
    {
        Http::fake([self::TRA_CUU => Http::response([
            'resultCode' => $resultCode, 'orderId' => $maDon, 'amount' => $tien, 'transId' => $transId, 'message' => 'tra cuu',
        ])]);
    }

    public function test_tao_thanh_toan_gui_dung_tien_coc_va_chu_ky_roi_chuyen_sang_momo(): void
    {
        Http::fake([self::TAO => Http::response(['resultCode' => 0, 'payUrl' => 'https://test-payment.momo.vn/pay/abc'])]);

        $this->actingAs($this->khach)->post("/phieu-thue/{$this->phieu->id}/thanh-toan-momo")
            ->assertRedirect('https://test-payment.momo.vn/pay/abc');

        Http::assertSent(function (HttpRequest $req) {
            $d = $req->data();
            $chuoi = collect(['accessKey', 'amount', 'extraData', 'ipnUrl', 'orderId', 'orderInfo', 'partnerCode', 'redirectUrl', 'requestId', 'requestType'])
                ->map(fn ($t) => "$t={$d[$t]}")->implode('&');

            return $d['amount'] === 1_000_000
                && $d['requestType'] === 'payWithMethod'
                && str_ends_with($d['ipnUrl'], '/api/thanh-toan/momo/ipn')
                && str_ends_with($d['redirectUrl'], '/thanh-toan/momo/ket-qua')
                && $d['signature'] === hash_hmac('sha256', $chuoi, self::KHOA);
        });
    }

    public function test_momo_tu_choi_hoac_mat_ket_noi_thi_bao_loi_khong_phai_500(): void
    {
        Http::fake([self::TAO => Http::response(['resultCode' => 22, 'message' => 'Số tiền không hợp lệ'])]);
        $this->actingAs($this->khach)->from('/phieu-thue')->post("/phieu-thue/{$this->phieu->id}/thanh-toan-momo")
            ->assertRedirect('/phieu-thue')->assertSessionHasErrors('momo');

        Http::fake([self::TAO => fn () => throw new ConnectionException('timeout')]);
        $this->actingAs($this->khach)->from('/phieu-thue')->post("/phieu-thue/{$this->phieu->id}/thanh-toan-momo")
            ->assertRedirect('/phieu-thue')->assertSessionHasErrors('momo');

        $this->assertSame('cho_coc', $this->phieu->refresh()->trang_thai);
    }

    public function test_khong_tao_thanh_toan_cho_phieu_nguoi_khac_phieu_het_cho_coc_hoac_coc_0_dong(): void
    {
        $this->actingAs(User::factory()->create(['vai_tro' => 'khach_hang']))
            ->post("/phieu-thue/{$this->phieu->id}/thanh-toan-momo")->assertForbidden();

        $phieu0 = $this->taoPhieu(0);
        $this->actingAs($this->khach)->post("/phieu-thue/{$phieu0->id}/thanh-toan-momo")->assertSessionHasErrors('momo');

        $this->phieu->forceFill(['trang_thai' => 'da_huy'])->save();
        $this->actingAs($this->khach)->post("/phieu-thue/{$this->phieu->id}/thanh-toan-momo")->assertSessionHasErrors('momo');
        Http::assertNothingSent();
    }

    public function test_momo_xac_nhan_thi_chuyen_da_coc_luu_ma_giao_dich_va_ipn_lap_lai_khong_loi(): void
    {
        $this->momoTraLoi(0, $this->maDon());

        $this->get('/thanh-toan/momo/ket-qua?'.http_build_query($this->ketQua()))
            ->assertRedirect(route('rentals.orders'))->assertSessionHas('thong_bao');

        $this->phieu->refresh();
        $this->assertSame('da_coc', $this->phieu->trang_thai);
        $this->assertSame(1_000_000, (int) $this->phieu->tien_coc_da_nhan);
        $this->assertSame('4088878653', $this->phieu->ma_giao_dich_momo);

        $this->postJson('/api/thanh-toan/momo/ipn', $this->ketQua())->assertNoContent();
        $this->assertSame('da_coc', $this->phieu->refresh()->trang_thai);
    }

    public function test_ket_qua_tu_ky_bang_khoa_cong_khai_khong_duoc_tin_neu_momo_khong_xac_nhan(): void
    {
        $this->momoTraLoi(1000, $this->maDon()); // MoMo: giao dịch mới khởi tạo, chưa trả tiền

        $this->postJson('/api/thanh-toan/momo/ipn', $this->ketQua())->assertNoContent();
        $this->get('/thanh-toan/momo/ket-qua?'.http_build_query($this->ketQua()))->assertSessionHasErrors('momo');
        $this->assertSame('cho_coc', $this->phieu->refresh()->trang_thai);
    }

    public function test_tra_tien_cho_phieu_da_huy_hoac_tra_lan_hai_thi_bao_can_hoan(): void
    {
        $this->phieu->forceFill(['trang_thai' => 'da_huy'])->save();
        $this->momoTraLoi(0, $this->maDon());
        $this->get('/thanh-toan/momo/ket-qua?'.http_build_query($this->ketQua()))
            ->assertSessionHasErrors('momo')->assertSessionMissing('thong_bao');
        $this->assertSame('da_huy', $this->phieu->refresh()->trang_thai);

        $this->phieu->forceFill(['trang_thai' => 'da_coc', 'ma_giao_dich_momo' => '111'])->save();
        $this->momoTraLoi(0, $this->maDon('05'), '222');
        $this->get('/thanh-toan/momo/ket-qua?'.http_build_query($this->ketQua(['orderId' => $this->maDon('05'), 'requestId' => $this->maDon('05'), 'transId' => '222'])))
            ->assertSessionHasErrors('momo');
        $this->assertSame('111', $this->phieu->refresh()->ma_giao_dich_momo);
    }

    public function test_khach_huy_tren_momo_thi_phieu_van_cho_coc_va_khong_tra_cuu(): void
    {
        $this->get('/thanh-toan/momo/ket-qua?'.http_build_query($this->ketQua(['resultCode' => '1006', 'message' => 'Người dùng từ chối'])))
            ->assertRedirect(route('rentals.orders'))->assertSessionHasErrors('momo');
        $this->assertSame('cho_coc', $this->phieu->refresh()->trang_thai);
        Http::assertNothingSent();
    }

    public function test_sai_chu_ky_bi_tu_choi(): void
    {
        $sua = $this->ketQua();
        $sua['amount'] = '1'; // đổi số tiền sau khi ký
        $this->postJson('/api/thanh-toan/momo/ipn', $sua)->assertStatus(400);
        $this->assertSame('cho_coc', $this->phieu->refresh()->trang_thai);
        Http::assertNothingSent();
    }
}
