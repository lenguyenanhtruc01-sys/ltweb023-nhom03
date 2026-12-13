<?php

namespace Tests\Feature;

use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaoMatTest extends TestCase
{
    use RefreshDatabase;

    public function test_dang_nhap_gioi_han_chung_theo_email_va_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/dang-nhap', [
                'email' => 'khach@example.com',
                'password' => 'mat-khau-sai',
            ])->assertUnprocessable();
        }

        $this->post('/login', ['email' => 'KHACH@example.com', 'password' => 'mat-khau-sai'])
            ->assertTooManyRequests()
            ->assertSee('Quá nhiều yêu cầu. Vui lòng thử lại sau.');

        $this->postJson('/api/login', ['email' => 'khac@example.com'])->assertUnprocessable();
    }

    public function test_dang_ky_gioi_han_chung_theo_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/register', ['email' => "khach{$i}@example.com"])->assertUnprocessable();
        }

        $this->post('/dang-ky', ['email' => 'khac@example.com'])->assertTooManyRequests();
        $this->postJson('/api/dang-ky')->assertTooManyRequests();
    }

    public function test_api_xac_thuc_tu_choi_nguon_khac_host(): void
    {
        foreach (['dang-nhap', 'login', 'dang-ky', 'register'] as $duongDan) {
            $this->postJson('/api/'.$duongDan, [], ['Origin' => 'https://trang-khac.example'])
                ->assertStatus(419);
            $this->postJson('/api/'.$duongDan, [], ['Referer' => 'https://trang-khac.example/form'])
                ->assertStatus(419);
        }

        $this->postJson('/api/login', [], ['Origin' => 'http://localhost'])
            ->assertUnprocessable();
        $this->postJson('/api/register')->assertUnprocessable();
    }

    public function test_phieu_het_han_duoc_huy_truoc_khi_kiem_tra_ton_kho(): void
    {
        $duLieu = $this->duLieuDatThue(1);
        $this->postJson('/api/dat-thue', $duLieu)->assertCreated();
        $phieu = PhieuThue::sole();
        $phieu->created_at = now()->subHours(25);
        $phieu->save();

        $this->postJson('/api/dat-thue', $duLieu)->assertCreated();
        $this->assertSame('da_huy', $phieu->refresh()->trang_thai);
        $this->assertNotNull($phieu->huy_luc);
        $this->assertSame(1, PhieuThue::where('trang_thai', 'cho_coc')->count());
    }

    public function test_khach_chi_duoc_giu_ba_phieu_cho_coc(): void
    {
        $duLieu = $this->duLieuDatThue(4);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/dat-thue', $duLieu)->assertCreated();
        }

        $this->postJson('/api/dat-thue', $duLieu)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phieu_thue');
        $this->assertDatabaseCount('phieu_thue', 3);
    }

    public function test_gioi_han_so_dong_va_so_luong_o_ca_hai_luong_dat_thue(): void
    {
        $duLieu = $this->duLieuDatThue(1);
        foreach (['/api/dat-thue', '/dat-thue'] as $duongDan) {
            $this->postJson($duongDan, array_replace($duLieu, [
                'items' => [['co_trang_phuc_id' => $duLieu['items'][0]['co_trang_phuc_id'], 'so_luong' => 201]],
            ]))->assertUnprocessable()->assertJsonValidationErrors('items.0.so_luong');

            $this->postJson($duongDan, array_replace($duLieu, [
                'items' => array_map(fn ($id) => ['co_trang_phuc_id' => $id, 'so_luong' => 1], range(1, 51)),
            ]))->assertUnprocessable()->assertJsonValidationErrors('items');
        }
    }

    private function duLieuDatThue(int $soChiec): array
    {
        $this->actingAs(User::factory()->create(['vai_tro' => 'khach_hang']));
        $danhMuc = DanhMuc::create(['ten' => 'Áo dài', 'slug' => 'ao-dai']);
        $mau = MauTrangPhuc::create(['danh_muc_id' => $danhMuc->id, 'ten' => 'Áo dài', 'slug' => 'ao-dai']);
        $co = CoTrangPhuc::create([
            'mau_trang_phuc_id' => $mau->id,
            'co' => 'M',
            'so_chiec' => $soChiec,
            'gia_thue_ngay' => 125000,
            'tien_coc' => 250000,
        ]);
        $ngay = today()->addDay()->toDateString();

        return [
            'tu_ngay' => $ngay,
            'den_ngay' => $ngay,
            'items' => [['co_trang_phuc_id' => $co->id, 'so_luong' => 1]],
        ];
    }
}
