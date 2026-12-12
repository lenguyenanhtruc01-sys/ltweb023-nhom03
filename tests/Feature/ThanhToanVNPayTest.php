<?php

namespace Tests\Feature;

use App\Models\ChiTietPhieu;
use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ThanhToanVNPayTest extends TestCase
{
    use RefreshDatabase;

    private const COC = 2_000_000; // 2 × 500k + 1 × 1tr

    private User $khach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 09:00:00');
        config(['services.vnpay' => [
            'url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'tmn_code' => 'TESTCODE',
            'hash_secret' => 'test-secret',
        ]]);
        $this->khach = User::factory()->create(['vai_tro' => 'khach_hang']);
    }

    private function taoPhieu(string $trangThai = 'cho_coc', array $them = [], bool $coChiTiet = true): PhieuThue
    {
        $danhMuc = DanhMuc::forceCreate(['ten' => 'Áo dài', 'slug' => 'ao-dai-'.uniqid()]);
        $phieu = PhieuThue::forceCreate($them + [
            'khach_hang_id' => $this->khach->id,
            'tu_ngay' => '2026-12-10',
            'den_ngay' => '2026-12-12',
            'trang_thai' => $trangThai,
        ]);

        foreach ($coChiTiet ? [['M', 2, 100_000, 500_000], ['L', 1, 200_000, 1_000_000]] : [] as [$co, $soLuong, $gia, $coc]) {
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

    /** Chữ ký tính độc lập với code cần kiểm. */
    private function kyDocLap(array $thamSo): string
    {
        unset($thamSo['vnp_SecureHash'], $thamSo['vnp_SecureHashType']);
        ksort($thamSo);
        $chuoi = implode('&', array_map(fn ($k, $v) => urlencode($k).'='.urlencode((string) $v), array_keys($thamSo), $thamSo));

        return hash_hmac('sha512', $chuoi, 'test-secret');
    }

    /** Kết quả VNPay gửi về, đã ký. */
    private function ketQua(PhieuThue|int $phieu, array $ghiDe = []): array
    {
        $id = $phieu instanceof PhieuThue ? $phieu->id : $phieu;
        $thamSo = $ghiDe + [
            'vnp_Amount' => self::COC * 100,
            'vnp_BankCode' => 'NCB',
            'vnp_BankTranNo' => 'VNP14000001',
            'vnp_CardType' => 'ATM',
            'vnp_OrderInfo' => "Dat coc phieu thue {$id}",
            'vnp_PayDate' => '20261210090500',
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => 'TESTCODE',
            'vnp_TransactionNo' => '14000001',
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => "PT{$id}X202612101600001234",
        ];
        $thamSo['vnp_SecureHashType'] = 'HmacSHA512';
        $thamSo['vnp_SecureHash'] = $this->kyDocLap($thamSo);

        return $thamSo;
    }

    private function goiIpn(array $thamSo): TestResponse
    {
        return $this->getJson(route('vnpay.ipn').'?'.http_build_query($thamSo));
    }

    private function quayLai(array $thamSo): TestResponse
    {
        return $this->get(route('vnpay.return').'?'.http_build_query($thamSo));
    }

    public function test_khach_duoc_chuyen_sang_vnpay_voi_link_da_ky_dung(): void
    {
        $phieu = $this->taoPhieu();

        $res = $this->actingAs($this->khach)->post(route('rentals.orders.vnpay', $phieu));
        $res->assertStatus(302);
        $url = $res->headers->get('Location');
        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?', $url);

        parse_str(parse_url($url, PHP_URL_QUERY), $q);
        $this->assertSame('2.1.0', $q['vnp_Version']);
        $this->assertSame('pay', $q['vnp_Command']);
        $this->assertSame('TESTCODE', $q['vnp_TmnCode']);
        $this->assertSame((string) (self::COC * 100), $q['vnp_Amount']);
        $this->assertSame('VND', $q['vnp_CurrCode']);
        $this->assertMatchesRegularExpression('/^PT'.$phieu->id.'X\d{18}$/', $q['vnp_TxnRef']);
        $this->assertStringEndsWith('/thanh-toan/vnpay/ket-qua', $q['vnp_ReturnUrl']);

        $tao = Carbon::createFromFormat('YmdHis', $q['vnp_CreateDate']);
        $hetHan = Carbon::createFromFormat('YmdHis', $q['vnp_ExpireDate']);
        $this->assertSame(15 * 60, (int) $tao->diffInSeconds($hetHan));

        $this->assertSame($this->kyDocLap($q), $q['vnp_SecureHash']);
    }

    public function test_quet_ma_qr_tren_trang_phieu_la_ghi_nhan_coc_ngay(): void
    {
        $phieu = $this->taoPhieu();

        $trang = $this->actingAs($this->khach)->get(route('rentals.orders'))->assertOk()->assertSee('<svg', false);
        preg_match('#https?://[^"\s<]+/thanh-toan/qr/'.$phieu->id.'\?[^"\s<]+#', html_entity_decode($trang->getContent()), $khop);
        $this->assertNotEmpty($khop, 'Trang phiếu phải có link ký sẵn trong mã QR.');
        $this->getJson(route('rentals.orders.status', $phieu))->assertExactJson(['trang_thai' => 'cho_coc']);

        $this->get(route('thanhtoan.qr', $phieu))->assertForbidden(); // thiếu chữ ký
        $phieuKhac = $this->taoPhieu();
        $this->get(str_replace('/qr/'.$phieu->id.'?', '/qr/'.$phieuKhac->id.'?', $khop[0]))->assertForbidden(); // sửa mã phiếu
        $this->assertSame('cho_coc', $phieuKhac->fresh()->trang_thai);

        auth()->logout(); // điện thoại quét mã không có phiên đăng nhập
        $this->get($khop[0])->assertOk()->assertSee('Thanh toán thành công');
        $this->assertSame('da_coc', $phieu->fresh()->trang_thai);
        $this->assertSame(self::COC, (int) $phieu->fresh()->tien_coc_da_nhan);

        $this->get($khop[0])->assertOk()->assertSee('Thanh toán thành công'); // quét lại không ghi thêm

        $this->actingAs($this->khach)->getJson(route('rentals.orders.status', $phieu))->assertExactJson(['trang_thai' => 'da_coc']);
        $this->actingAs(User::factory()->create(['vai_tro' => 'khach_hang']))->getJson(route('rentals.orders.status', $phieu))->assertForbidden();
    }

    public function test_quet_ma_qr_cho_phieu_da_huy_khong_ghi_nhan_coc(): void
    {
        $phieu = $this->taoPhieu('da_huy');

        $this->get(\Illuminate\Support\Facades\URL::temporarySignedRoute('thanhtoan.qr', now()->addMinutes(15), ['phieu' => $phieu]))
            ->assertOk()->assertSee('không còn chờ cọc');
        $this->assertSame('da_huy', $phieu->fresh()->trang_thai);
    }

    public function test_tao_thanh_toan_bi_tu_choi_khi_khong_hop_le(): void
    {
        $phieu = $this->taoPhieu();
        $this->actingAs(User::factory()->create(['vai_tro' => 'khach_hang']))
            ->post(route('rentals.orders.vnpay', $phieu))->assertForbidden();

        $this->actingAs($this->khach)->from(route('rentals.orders'));

        $daCoc = $this->taoPhieu('da_coc');
        $this->post(route('rentals.orders.vnpay', $daCoc))->assertSessionHasErrors('vnpay');

        $khongCoc = $this->taoPhieu(coChiTiet: false);
        $this->post(route('rentals.orders.vnpay', $khongCoc))->assertSessionHasErrors('vnpay');

        config(['services.vnpay.tmn_code' => null]);
        $this->post(route('rentals.orders.vnpay', $phieu))->assertSessionHasErrors('vnpay');

        config(['services.vnpay.tmn_code' => 'TESTCODE', 'services.vnpay.hash_secret' => null]);
        $this->post(route('rentals.orders.vnpay', $phieu))->assertSessionHasErrors('vnpay');
    }

    public function test_quay_lai_thanh_cong_ghi_nhan_coc_roi_ipn_bao_da_xac_nhan(): void
    {
        $phieu = $this->taoPhieu();
        $ketQua = $this->ketQua($phieu);

        $this->quayLai($ketQua)->assertRedirect(route('rentals.orders'))->assertSessionHas('thong_bao');
        $phieu->refresh();
        $this->assertSame('da_coc', $phieu->trang_thai);
        $this->assertSame(self::COC, (int) $phieu->tien_coc_da_nhan);
        $this->assertSame('14000001', $phieu->ma_giao_dich_coc);

        $this->goiIpn($ketQua)->assertExactJson(['RspCode' => '02', 'Message' => 'Order already confirmed']);
        $this->assertSame('da_coc', $phieu->refresh()->trang_thai);
    }

    public function test_ipn_den_truoc_roi_khach_quay_lai_van_bao_thanh_cong(): void
    {
        $phieu = $this->taoPhieu();
        $ketQua = $this->ketQua($phieu);

        $this->goiIpn($ketQua)->assertExactJson(['RspCode' => '00', 'Message' => 'Confirm Success']);
        $this->assertSame('da_coc', $phieu->refresh()->trang_thai);
        $this->assertSame('14000001', $phieu->ma_giao_dich_coc);

        $this->quayLai($ketQua)->assertRedirect(route('rentals.orders'))->assertSessionHas('thong_bao');
    }

    public function test_khach_huy_thanh_toan_phieu_van_cho_coc(): void
    {
        $phieu = $this->taoPhieu();
        $ketQua = $this->ketQua($phieu, ['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02']);

        $this->quayLai($ketQua)->assertRedirect(route('rentals.orders'))->assertSessionHasErrors('vnpay');
        $this->assertSame('cho_coc', $phieu->refresh()->trang_thai);

        $this->goiIpn($ketQua)->assertExactJson(['RspCode' => '00', 'Message' => 'Confirm Success']);
        $this->assertSame('cho_coc', $phieu->refresh()->trang_thai);
        $this->assertNull($phieu->ma_giao_dich_coc);
    }

    public function test_sai_chu_ky_bi_tu_choi(): void
    {
        $phieu = $this->taoPhieu();
        $ketQua = $this->ketQua($phieu);
        $ketQua['vnp_Amount'] = 100_000 * 100; // sửa sau khi ký

        $this->goiIpn($ketQua)->assertExactJson(['RspCode' => '97', 'Message' => 'Invalid signature']);
        $this->quayLai($ketQua)->assertStatus(400);

        $phieu->refresh();
        $this->assertSame('cho_coc', $phieu->trang_thai);
        $this->assertNull($phieu->ma_giao_dich_coc);
    }

    public function test_khong_thay_phieu_va_sai_so_tien(): void
    {
        $this->goiIpn($this->ketQua(999_999))->assertExactJson(['RspCode' => '01', 'Message' => 'Order not found']);

        $phieu = $this->taoPhieu();
        $this->goiIpn($this->ketQua($phieu, ['vnp_Amount' => (self::COC - 1_000) * 100]))
            ->assertExactJson(['RspCode' => '04', 'Message' => 'Invalid amount']);
        $this->assertSame('cho_coc', $phieu->refresh()->trang_thai);
        $this->assertNull($phieu->ma_giao_dich_coc);
    }

    public function test_tra_tien_cho_phieu_da_huy_can_hoan_tien(): void
    {
        $phieu = $this->taoPhieu('da_huy');
        $ketQua = $this->ketQua($phieu);

        $this->goiIpn($ketQua)->assertExactJson(['RspCode' => '02', 'Message' => 'Order already confirmed']);
        $this->quayLai($ketQua)->assertRedirect(route('rentals.orders'))
            ->assertSessionHasErrors('vnpay')->assertSessionMissing('thong_bao');

        $phieu->refresh();
        $this->assertSame('da_huy', $phieu->trang_thai);
        $this->assertNull($phieu->ma_giao_dich_coc);
    }

    public function test_giao_dich_thu_hai_cho_phieu_da_coc_khong_ghi_de(): void
    {
        $phieu = $this->taoPhieu();
        $this->goiIpn($this->ketQua($phieu))->assertJsonPath('RspCode', '00');

        $this->goiIpn($this->ketQua($phieu, ['vnp_TransactionNo' => '14000002', 'vnp_TxnRef' => "PT{$phieu->id}X202612101610005678"]))
            ->assertExactJson(['RspCode' => '02', 'Message' => 'Order already confirmed']);

        $phieu->refresh();
        $this->assertSame('da_coc', $phieu->trang_thai);
        $this->assertSame('14000001', $phieu->ma_giao_dich_coc);
    }
}
