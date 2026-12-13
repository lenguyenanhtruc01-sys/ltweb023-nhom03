<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhienQuaApiTest extends TestCase
{
    use RefreshDatabase;

    /** Trang gọi API (lịch kín, tìm đồ trống) bằng cookie phiên thật không được làm mất đăng nhập. */
    public function test_goi_api_bang_cookie_phien_khong_lam_mat_dang_nhap(): void
    {
        config(['session.driver' => 'file']); // driver array của phpunit không giữ phiên giữa các request
        User::factory()->create(['email' => 'qt@example.com', 'password' => 'matkhau123', 'vai_tro' => 'quan_tri']);
        $ten = config('session.cookie');

        $dangNhap = $this->post('/dang-nhap', ['email' => 'qt@example.com', 'password' => 'matkhau123']);
        $cookie = $dangNhap->getCookie($ten, false)->getValue();

        // Gửi cookie như trình duyệt (đã mã hoá), không qua actingAs.
        $api = $this->call('GET', '/api/tim-trang-trong', ['tu_ngay' => '2026-12-20', 'den_ngay' => '2026-12-21'], [$ten => $cookie]);
        $cookieSauApi = $api->getCookie($ten, false)?->getValue() ?? $cookie;

        $this->flushSession();
        auth()->forgetGuards();
        $this->call('GET', '/quan-tri', [], [$ten => $cookieSauApi])->assertOk();
    }
}
