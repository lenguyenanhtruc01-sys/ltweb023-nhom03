<?php

namespace Tests\Feature;

use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\ThanhToanCoc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DatCocPayOSTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://api-merchant.payos.vn/v2/payment-requests';

    private const CHECKOUT = 'https://pay.payos.vn/web/link-demo';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'https://thue.example',
            'services.payos.client_id' => 'client-test',
            'services.payos.api_key' => 'api-test',
            'services.payos.checksum_key' => 'checksum-test',
        ]);
        Http::preventStrayRequests();
    }

    public function test_phieu_chi_duoc_xac_nhan_sau_webhook_hop_le_va_khong_ghi_nhan_lap(): void
    {
        $this->post(route('register'), [
            'name' => 'Khách đặt cọc', 'email' => 'datcoc@example.test',
            'password' => 'test-password', 'password_confirmation' => 'test-password',
        ])->assertRedirect(route('home'));
        $co = $this->taoCoTrangPhuc();
        $this->giaLapTaoLink();
        $ketQua = $this->postJson(route('rentals.store'), [
            'tu_ngay' => now()->addDay()->toDateString(), 'den_ngay' => now()->addDays(2)->toDateString(),
            'items' => [['co_trang_phuc_id' => $co->id, 'so_luong' => 2]],
        ])->assertCreated();
        $phieu = PhieuThue::sole();
        $this->get(route('rentals.orders'))->assertSee('Đặt cọc qua QR payOS')->assertDontSee('Thanh toán bằng mã QR (giả lập)');
        $giaoDich = $phieu->thanhToanCoc()->sole();
        $ketQua->assertJsonPath('redirect_url', route('rentals.deposit.show', $giaoDich, false));

        Http::assertSent(function (Request $request) use ($giaoDich) {
            $url = 'https://thue.example/dat-coc/'.$giaoDich->id;
            $chuoi = 'amount=300000&cancelUrl='.$url.'&description=DAT COC&orderCode='.$giaoDich->order_code.'&returnUrl='.$url;

            return $request->hasHeader('x-client-id', 'client-test')
                && $request->hasHeader('x-api-key', 'api-test')
                && $request['expiredAt'] === $giaoDich->het_han_luc->timestamp
                && $request['amount'] === 300_000
                && $request['signature'] === hash_hmac('sha256', $chuoi, 'checksum-test');
        });

        $trang = route('rentals.deposit.show', $giaoDich);
        $this->get($trang.'?status=PAID&code=00')->assertOk()->assertSee('Đang chờ payOS')
            ->assertSee('Mã QR đặt cọc payOS')->assertSee(self::CHECKOUT);
        $webhook = $this->webhook($giaoDich);
        $this->postJson(route('api.payos.webhook'), ['signature' => 'sai'] + $webhook)->assertBadRequest();
        $this->assertSame('cho_coc', $phieu->refresh()->trang_thai);

        $this->postJson(route('api.payos.webhook'), $webhook)->assertNoContent();
        $this->assertSame('da_coc', $phieu->refresh()->trang_thai);
        $this->assertSame(300_000, (int) $phieu->tien_coc_da_nhan);
        $this->assertSame('PAYOS'.$giaoDich->order_code, $phieu->ma_giao_dich_coc);
        $cocLuc = $phieu->coc_luc->toDateTimeString();
        $this->travel(1)->minute();
        $this->postJson(route('api.payos.webhook'), $webhook)->assertNoContent();
        $this->assertSame($cocLuc, $phieu->refresh()->coc_luc->toDateTimeString());
        $this->getJson($trang)->assertExactJson(['trang_thai' => 'da_thanh_toan']);
        $this->get($trang)->assertSee('Đã đặt cọc thành công!');
    }

    public function test_chi_chu_phieu_duoc_tao_link_va_doc_trang_thai(): void
    {
        $khach = User::factory()->create();
        $phieu = $this->taoPhieu($khach);
        $this->giaLapTaoLink();
        $this->actingAs($khach)->post(route('rentals.deposit.store', $phieu))->assertStatus(303);
        $giaoDich = $phieu->thanhToanCoc()->sole();
        $this->actingAs(User::factory()->create());
        $this->post(route('rentals.deposit.store', $phieu))->assertForbidden();
        $this->getJson(route('rentals.deposit.show', $giaoDich))->assertForbidden();
        Http::assertSentCount(1);
    }

    public function test_gio_thue_giu_lai_phieu_khi_payos_khong_tra_duoc_qr(): void
    {
        Http::fake([self::API => Http::response([], 503)]);
        $khach = User::factory()->create(['vai_tro' => 'khach_hang']);
        $co = $this->taoCoTrangPhuc();

        $this->actingAs($khach)->postJson(route('rentals.store'), [
            'tu_ngay' => now()->addDay()->toDateString(),
            'den_ngay' => now()->addDays(2)->toDateString(),
            'items' => [['co_trang_phuc_id' => $co->id, 'so_luong' => 1]],
        ])->assertCreated()
            ->assertJsonPath('redirect_url', route('rentals.orders', [], false))
            ->assertSessionHas('thong_bao');

        $this->assertSame('cho_coc', PhieuThue::sole()->trang_thai);
    }

    public function test_sai_tien_hoac_phieu_da_huy_duoc_chuyen_doi_soat(): void
    {
        $khach = User::factory()->create();
        $this->actingAs($khach);
        $this->giaLapTaoLink();
        $saiTien = $this->taoPhieu($khach);
        $daHuy = $this->taoPhieu($khach);
        $this->post(route('rentals.deposit.store', $saiTien))->assertRedirect();
        $this->post(route('rentals.deposit.store', $daHuy))->assertRedirect();
        $this->post(route('rentals.orders.cancel', $daHuy))->assertRedirect();
        $this->postJson(route('api.payos.webhook'), $this->webhook($saiTien->thanhToanCoc()->sole(), 100_000))->assertNoContent();
        $this->postJson(route('api.payos.webhook'), $this->webhook($daHuy->thanhToanCoc()->sole()))->assertNoContent();
        $this->assertSame('cho_coc', $saiTien->refresh()->trang_thai);
        $this->assertSame('da_huy', $daHuy->refresh()->trang_thai);
        $this->assertSame(2, ThanhToanCoc::where('trang_thai', 'can_doi_soat')->count());
        $this->assertSame(100_000, $saiTien->thanhToanCoc()->sole()->so_tien_da_nhan);
        $this->actingAs(User::factory()->create(['vai_tro' => 'nhan_vien']))
            ->get(route('rentals.handover'))->assertOk()->assertSee('Tiền cọc payOS cần đối soát');
    }

    public function test_bam_lai_dung_ma_giao_dich_cu_khi_link_van_con_hieu_luc(): void
    {
        $khach = User::factory()->create();
        $phieu = $this->taoPhieu($khach);
        $this->giaLapTaoLink();
        $datCoc = route('rentals.deposit.store', $phieu);
        $this->actingAs($khach)->post($datCoc)->assertStatus(303);
        $this->post($datCoc)->assertRedirect(route('rentals.deposit.show', $phieu->thanhToanCoc()->sole()));
        $this->assertSame(1, $phieu->thanhToanCoc()->count());
        Http::assertSentCount(2);
    }

    public function test_tao_link_moi_sau_khi_payos_xac_nhan_link_cu_da_huy(): void
    {
        $khach = User::factory()->create();
        $phieu = $this->taoPhieu($khach);
        $this->giaLapTaoLink('CANCELLED');
        $datCoc = route('rentals.deposit.store', $phieu);
        $this->actingAs($khach)->post($datCoc)->assertStatus(303);
        $linkCu = $phieu->thanhToanCoc()->sole();

        $this->post($datCoc)->assertStatus(303);
        $this->assertSame('da_huy', $linkCu->refresh()->trang_thai);
        $linkMoi = $phieu->thanhToanCoc()->latest('id')->firstOrFail();
        $this->assertNotSame($linkCu->order_code, $linkMoi->order_code);
        $this->assertSame('cho_thanh_toan', $linkMoi->trang_thai);
    }

    public function test_thu_lai_xac_nhan_qua_api_khi_webhook_chua_cap_nhat(): void
    {
        $khach = User::factory()->create();
        $phieu = $this->taoPhieu($khach);
        $this->giaLapTaoLink('PAID', 300_000);
        $datCoc = route('rentals.deposit.store', $phieu);
        $this->actingAs($khach)->post($datCoc)->assertStatus(303);
        $giaoDich = $phieu->thanhToanCoc()->sole();

        $this->post($datCoc)->assertRedirect(route('rentals.deposit.show', $giaoDich));
        $this->assertSame('da_coc', $phieu->refresh()->trang_thai);
        $this->assertSame('da_thanh_toan', $giaoDich->refresh()->trang_thai);
        $this->assertSame(1, $phieu->thanhToanCoc()->count());
    }

    public function test_khoan_chuyen_thu_hai_vao_cung_link_duoc_dua_doi_soat(): void
    {
        $khach = User::factory()->create(['vai_tro' => 'khach_hang']);
        $phieu = $this->taoPhieu($khach);
        $this->giaLapTaoLink();
        $this->actingAs($khach)->post(route('rentals.deposit.store', $phieu))->assertRedirect();
        $giaoDich = $phieu->thanhToanCoc()->sole();

        $this->postJson(route('api.payos.webhook'), $this->webhook($giaoDich))->assertNoContent();
        $this->assertSame(ThanhToanCoc::DA_THANH_TOAN, $giaoDich->refresh()->trang_thai);

        // Khoản thứ hai, rồi payOS gửi lại đúng webhook đó: chỉ chuyển đối soát, không cộng tiền.
        $this->postJson(route('api.payos.webhook'), $this->webhook($giaoDich, 300_000, 'GD-LAN-HAI'))->assertNoContent();
        $this->postJson(route('api.payos.webhook'), $this->webhook($giaoDich, 300_000, 'GD-LAN-HAI'))->assertNoContent();
        $giaoDich->refresh();
        $this->assertSame(ThanhToanCoc::CAN_DOI_SOAT, $giaoDich->trang_thai);
        $this->assertSame(300_000, (int) $giaoDich->so_tien_da_nhan);
        $this->assertSame('da_coc', $phieu->refresh()->trang_thai);
    }

    private function taoPhieu(User $khach): PhieuThue
    {
        $co = $this->taoCoTrangPhuc();
        $phieu = PhieuThue::forceCreate([
            'khach_hang_id' => $khach->id, 'tu_ngay' => today(), 'den_ngay' => today()->addDay(), 'trang_thai' => 'cho_coc',
        ]);
        $phieu->chiTiet()->forceCreate([
            'co_trang_phuc_id' => $co->id, 'so_luong' => 2, 'gia_thue_ngay' => 70_000, 'tien_coc_moi_chiec' => 150_000,
        ]);

        return $phieu;
    }

    private function taoCoTrangPhuc(): CoTrangPhuc
    {
        $danhMuc = DanhMuc::forceCreate(['ten' => 'Áo dài', 'slug' => uniqid('ao-dai-')]);
        $mau = MauTrangPhuc::forceCreate(['danh_muc_id' => $danhMuc->id, 'ten' => 'Áo dài', 'slug' => uniqid('mau-')]);

        return CoTrangPhuc::forceCreate([
            'mau_trang_phuc_id' => $mau->id, 'co' => 'M', 'so_chiec' => 5, 'gia_thue_ngay' => 70_000, 'tien_coc' => 150_000,
        ]);
    }

    private function giaLapTaoLink(string $trangThai = 'PENDING', int $daNhan = 0): void
    {
        Http::fake([
            self::API => fn (Request $request) => Http::response(['code' => '00', 'data' => [
                'orderCode' => $request['orderCode'],
                'amount' => $request['amount'],
                'currency' => 'VND',
                'paymentLinkId' => 'link-'.$request['orderCode'],
                'checkoutUrl' => self::CHECKOUT,
                'qrCode' => 'test-qr-from-payos',
            ]]),
            self::API.'/*' => function (Request $request) use ($trangThai, $daNhan) {
                $orderCode = (int) basename($request->url());

                return Http::response(['code' => '00', 'data' => [
                    'orderCode' => $orderCode,
                    'id' => 'link-'.$orderCode,
                    'amount' => 300_000,
                    'amountPaid' => $daNhan,
                    'status' => $trangThai,
                ]]);
            },
        ]);
    }

    private function webhook(ThanhToanCoc $giaoDich, int $soTien = 300_000, ?string $thamChieu = null): array
    {
        $thamChieu ??= 'GD-'.$giaoDich->id;
        $duLieu = [
            'amount' => $soTien,
            'code' => '00',
            'currency' => 'VND',
            'orderCode' => $giaoDich->order_code,
            'paymentLinkId' => $giaoDich->payment_link_id,
            'reference' => $thamChieu,
        ];
        $chuoi = 'amount='.$soTien.'&code=00&currency=VND&orderCode='.$giaoDich->order_code
            .'&paymentLinkId='.$giaoDich->payment_link_id.'&reference='.$thamChieu;

        return ['data' => $duLieu, 'signature' => hash_hmac('sha256', $chuoi, 'checksum-test')];
    }
}
