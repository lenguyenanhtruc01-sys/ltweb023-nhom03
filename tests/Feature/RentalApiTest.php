<?php

namespace Tests\Feature;

use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\ChiTietPhieu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_rental_page_is_rendered(): void
    {
        $this->get('/lich-thue')
            ->assertOk()
            ->assertSee('Tìm trang phục còn trống')
            ->assertSee('/api/tim-trang-trong', false);
    }

    public function test_search_rejects_past_dates_and_supports_category_slug(): void
    {
        $category = DanhMuc::create(['ten' => 'Ao dai', 'slug' => 'ao-dai']);
        $costume = MauTrangPhuc::create([
            'danh_muc_id' => $category->id,
            'ten' => 'Ao dai tim',
            'slug' => 'ao-dai-tim',
        ]);
        $size = CoTrangPhuc::create([
            'mau_trang_phuc_id' => $costume->id,
            'co' => 'S',
            'so_chiec' => 1,
            'gia_thue_ngay' => 100000,
            'tien_coc' => 200000,
        ]);

        $this->getJson('/api/tim-trang-trong?tu_ngay=2020-01-01&den_ngay=2020-01-02')
            ->assertUnprocessable();

        $this->getJson('/api/tim-trang-trong?tu_ngay=2026-12-20&den_ngay=2026-12-21&danh_muc=ao-dai&co=S')
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 1)
            ->assertJsonFragment([
                'co_trang_phuc_id' => $size->id,
                'slug' => 'ao-dai-tim',
                'trang_thai' => 'con_trong',
            ]);
    }

    public function test_search_and_booking_apply_one_cleaning_day(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        $category = DanhMuc::create(['ten' => 'Vest', 'slug' => 'vest-clean']);
        $costume = MauTrangPhuc::create([
            'danh_muc_id' => $category->id,
            'ten' => 'Vest sach',
            'slug' => 'vest-sach',
        ]);
        $size = CoTrangPhuc::create([
            'mau_trang_phuc_id' => $costume->id,
            'co' => 'M',
            'so_chiec' => 1,
            'gia_thue_ngay' => 150000,
            'tien_coc' => 300000,
        ]);

        $rental = PhieuThue::create([
            'khach_hang_id' => $customer->id,
            'tu_ngay' => '2026-12-20',
            'den_ngay' => '2026-12-21',
            'trang_thai' => 'dang_thue',
        ]);
        ChiTietPhieu::create([
            'phieu_thue_id' => $rental->id,
            'co_trang_phuc_id' => $size->id,
            'so_luong' => 1,
            'gia_thue_ngay' => 150000,
            'tien_coc_moi_chiec' => 300000,
        ]);

        $this->getJson('/api/tim-trang-trong?tu_ngay=2026-12-21&den_ngay=2026-12-21')
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 0);

        $this->getJson('/api/tim-trang-trong?tu_ngay=2026-12-22&den_ngay=2026-12-22')
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 0);

        $this->getJson('/api/tim-trang-trong?tu_ngay=2026-12-23&den_ngay=2026-12-23')
            ->assertOk()
            ->assertJsonFragment(['co_trang_phuc_id' => $size->id]);

        $this->actingAs($customer)->postJson('/api/dat-thue', [
            'tu_ngay' => '2026-12-22',
            'den_ngay' => '2026-12-22',
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('mau_thue');
    }

    public function test_register_login_and_customer_booking_api(): void
    {
        $this->postJson('/api/dang-ky', [
            'name' => 'Khach API',
            'email' => 'api@example.com',
            'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123',
        ])->assertCreated()->assertJsonPath('user.vai_tro', 'khach_hang');

        $category = DanhMuc::create(['ten' => 'Ao dai', 'slug' => 'ao-dai-api']);
        $costume = MauTrangPhuc::create([
            'danh_muc_id' => $category->id,
            'ten' => 'Ao dai API',
            'slug' => 'ao-dai-api',
        ]);
        $size = CoTrangPhuc::create([
            'mau_trang_phuc_id' => $costume->id,
            'co' => 'M',
            'so_chiec' => 2,
            'gia_thue_ngay' => 150000,
            'tien_coc' => 250000,
        ]);

        $this->getJson('/api/tim-trang-trong?tu_ngay=2026-12-20&den_ngay=2026-12-21&co=M')
            ->assertOk()
            ->assertJsonFragment(['co_trang_phuc_id' => $size->id]);

        $this->postJson('/api/dat-thue', [
            'tu_ngay' => '2026-12-20',
            'den_ngay' => '2026-12-21',
            'items' => [
                ['co_trang_phuc_id' => $size->id, 'so_luong' => 1],
                ['co_trang_phuc_id' => $size->id, 'so_luong' => 1],
            ],
        ])->assertUnprocessable();

        $this->postJson('/api/dat-thue', [
            'tu_ngay' => '2026-12-20',
            'den_ngay' => '2026-12-21',
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])->assertCreated();

        $this->postJson('/api/dang-xuat')->assertOk();
        $this->postJson('/api/dang-nhap', [
            'email' => 'api@example.com',
            'password' => 'matkhau123',
        ])->assertOk();
    }

    public function test_guest_cannot_create_rental(): void
    {
        $this->postJson('/api/dat-thue', [
            'tu_ngay' => '2026-12-20',
            'den_ngay' => '2026-12-21',
            'items' => [],
        ])->assertUnauthorized();
    }

    public function test_booking_rechecks_inventory_and_rolls_back_overbooking(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        $category = DanhMuc::create(['ten' => 'Vest', 'slug' => 'vest-stock']);
        $costume = MauTrangPhuc::create([
            'danh_muc_id' => $category->id,
            'ten' => 'Vest stock',
            'slug' => 'vest-stock',
        ]);
        $size = CoTrangPhuc::create([
            'mau_trang_phuc_id' => $costume->id,
            'co' => 'L',
            'so_chiec' => 1,
            'gia_thue_ngay' => 200000,
            'tien_coc' => 400000,
        ]);

        $this->actingAs($customer)->postJson('/api/dat-thue', [
            'tu_ngay' => '2026-12-20',
            'den_ngay' => '2026-12-21',
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])->assertCreated();

        $this->postJson('/api/dat-thue', [
            'tu_ngay' => '2026-12-20',
            'den_ngay' => '2026-12-21',
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('mau_thue');

        $this->assertDatabaseCount('phieu_thue', 1);
        $this->assertDatabaseCount('chi_tiet_phieu', 1);
    }
}
