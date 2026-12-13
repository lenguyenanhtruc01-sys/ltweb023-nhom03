<?php

namespace Tests\Feature;

use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\PhieuThue;
use App\Models\ChiTietPhieu;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalApiTest extends TestCase
{
    use RefreshDatabase;

    private function createRental(
        User $customer,
        CoTrangPhuc $size,
        CarbonImmutable $start,
        CarbonImmutable $end,
        int $quantity,
        string $status = 'da_coc'
    ): PhieuThue {
        $rental = PhieuThue::create([
            'khach_hang_id' => $customer->id,
            'tu_ngay' => $start->toDateString(),
            'den_ngay' => $end->toDateString(),
            'trang_thai' => $status,
        ]);
        ChiTietPhieu::create([
            'phieu_thue_id' => $rental->id,
            'co_trang_phuc_id' => $size->id,
            'so_luong' => $quantity,
            'gia_thue_ngay' => $size->gia_thue_ngay,
            'tien_coc_moi_chiec' => $size->tien_coc,
        ]);
        return $rental;
    }

    private function createRentalFixture(int $stock = 2): array
    {
        $category = DanhMuc::create(['ten' => 'Ao dai test', 'slug' => 'ao-dai-test']);
        $costume = MauTrangPhuc::create([
            'danh_muc_id' => $category->id,
            'ten' => 'Ao dai test',
            'slug' => 'ao-dai-test',
        ]);
        $size = CoTrangPhuc::create([
            'mau_trang_phuc_id' => $costume->id,
            'co' => 'M',
            'so_chiec' => $stock,
            'gia_thue_ngay' => 125000,
            'tien_coc' => 250000,
        ]);

        return [$category, $costume, $size];
    }

    public function test_search_returns_exact_available_quantity_and_filters(): void
    {
        [, , $size] = $this->createRentalFixture(3);
        $start = CarbonImmutable::today()->addDays(20);
        $end = $start->addDays(2);

        $this->getJson('/api/tim-trang-trong?tu_ngay='.$start->toDateString().'&den_ngay='.$end->toDateString().'&co=M&danh_muc=ao-dai-test')
            ->assertOk()
            ->assertJson([
                'tu_ngay' => $start->toDateString(),
                'den_ngay' => $end->toDateString(),
                'tong_ket_qua' => 1,
            ])
            ->assertJsonPath('ket_qua.0.co_trang_phuc_id', $size->id)
            ->assertJsonPath('ket_qua.0.so_con_trong', 3)
            ->assertJsonPath('ket_qua.0.gia_thue_ngay', 125000)
            ->assertJsonPath('ket_qua.0.trang_thai', 'con_trong');
    }

    public function test_disjoint_rentals_are_not_added_together(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(2);

        $this->createRental($customer, $size, CarbonImmutable::today()->addDays(20), CarbonImmutable::today()->addDays(22), 1);
        $this->createRental($customer, $size, CarbonImmutable::today()->addDays(28), CarbonImmutable::today()->addDays(29), 1);

        $this->getJson('/api/tim-trang-trong?tu_ngay='.CarbonImmutable::today()->addDays(21)->toDateString().'&den_ngay='.CarbonImmutable::today()->addDays(21)->toDateString().'&co=M')
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 1)
            ->assertJsonPath('ket_qua.0.so_con_trong', 1);

        $this->getJson('/api/tim-trang-trong?tu_ngay='.CarbonImmutable::today()->addDays(24)->toDateString().'&den_ngay='.CarbonImmutable::today()->addDays(26)->toDateString().'&co=M')
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 1)
            ->assertJsonPath('ket_qua.0.so_con_trong', 2);
    }

    public function test_consecutive_rentals_do_not_share_an_occupied_day(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(1);
        $firstEnd = CarbonImmutable::today()->addDays(20);
        $secondStart = $firstEnd->addDays(2);

        $this->createRental($customer, $size, $firstEnd->subDay(), $firstEnd, 1);

        $this->getJson('/api/tim-trang-trong?tu_ngay='.$secondStart->toDateString().'&den_ngay='.$secondStart->toDateString().'&co=M')
            ->assertOk()
            ->assertJsonPath('ket_qua.0.so_con_trong', 1);
    }

    public function test_future_rental_on_the_requested_cleaning_day_is_rejected(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(1);
        $requestedStart = CarbonImmutable::today()->addDays(70);
        $requestedEnd = $requestedStart->addDay();
        $futureStart = $requestedEnd->addDay();

        $this->createRental($customer, $size, $futureStart, $futureStart, 1);

        $this->actingAs($customer)->postJson('/api/dat-thue', [
            'tu_ngay' => $requestedStart->toDateString(),
            'den_ngay' => $requestedEnd->toDateString(),
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mau_thue');
    }

    public function test_one_full_day_in_range_rejects_booking(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(2);
        $peakDay = CarbonImmutable::today()->addDays(35);

        $this->createRental($customer, $size, $peakDay, $peakDay, 2);

        $this->actingAs($customer)->postJson('/api/dat-thue', [
            'tu_ngay' => $peakDay->subDay()->toDateString(),
            'den_ngay' => $peakDay->addDay()->toDateString(),
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mau_thue');

        $this->assertDatabaseCount('phieu_thue', 1);
        $this->assertDatabaseCount('chi_tiet_phieu', 1);
    }

    public function test_multiple_customers_can_share_stock_on_different_days(): void
    {
        $customerOne = User::factory()->create(['vai_tro' => 'khach_hang']);
        $customerTwo = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(2);
        $start = CarbonImmutable::today()->addDays(45);

        $this->actingAs($customerOne)->postJson('/api/dat-thue', [
            'tu_ngay' => $start->toDateString(),
            'den_ngay' => $start->toDateString(),
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])->assertCreated();

        $this->actingAs($customerTwo)->postJson('/api/dat-thue', [
            'tu_ngay' => $start->addDays(3)->toDateString(),
            'den_ngay' => $start->addDays(3)->toDateString(),
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 2]],
        ])->assertCreated();

        $this->assertDatabaseCount('phieu_thue', 2);
        $this->assertDatabaseCount('chi_tiet_phieu', 2);
    }

    public function test_cancelled_rental_does_not_reduce_inventory(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(1);
        $start = CarbonImmutable::today()->addDays(55);

        $this->createRental($customer, $size, $start, $start->addDay(), 1, 'da_huy');

        $this->getJson('/api/tim-trang-trong?tu_ngay='.$start->toDateString().'&den_ngay='.$start->addDay()->toDateString().'&co=M')
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 1)
            ->assertJsonPath('ket_qua.0.so_con_trong', 1);
    }

    public function test_two_same_day_requests_cannot_overbook_stock(): void
    {
        $customerOne = User::factory()->create(['vai_tro' => 'khach_hang']);
        $customerTwo = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(1);
        $start = CarbonImmutable::today()->addDays(65);

        $this->actingAs($customerOne)->postJson('/api/dat-thue', [
            'tu_ngay' => $start->toDateString(),
            'den_ngay' => $start->toDateString(),
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])->assertCreated();

        $this->actingAs($customerTwo)->postJson('/api/dat-thue', [
            'tu_ngay' => $start->toDateString(),
            'den_ngay' => $start->toDateString(),
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mau_thue');

        $this->assertDatabaseCount('phieu_thue', 1);
        $this->assertDatabaseCount('chi_tiet_phieu', 1);
    }

    public function test_search_excludes_fully_booked_overlapping_rental(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(1);
        $existingStart = CarbonImmutable::today()->addDays(30);
        $existingEnd = $existingStart->addDays(3);

        $rental = PhieuThue::create([
            'khach_hang_id' => $customer->id,
            'tu_ngay' => $existingStart->toDateString(),
            'den_ngay' => $existingEnd->toDateString(),
            'trang_thai' => 'da_coc',
        ]);
        ChiTietPhieu::create([
            'phieu_thue_id' => $rental->id,
            'co_trang_phuc_id' => $size->id,
            'so_luong' => 1,
            'gia_thue_ngay' => 125000,
            'tien_coc_moi_chiec' => 250000,
        ]);

        $this->getJson('/api/tim-trang-trong?tu_ngay='.$existingStart->addDay()->toDateString().'&den_ngay='.$existingEnd->subDay()->toDateString())
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 0)
            ->assertJsonCount(0, 'ket_qua');
    }

    public function test_invalid_rental_dates_are_rejected(): void
    {
        $today = CarbonImmutable::today();

        $this->getJson('/api/tim-trang-trong?tu_ngay='.$today->subDay()->toDateString().'&den_ngay='.$today->toDateString())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tu_ngay');

        $this->getJson('/api/tim-trang-trong?tu_ngay='.$today->addDays(5)->toDateString().'&den_ngay='.$today->addDays(4)->toDateString())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('den_ngay');

        $this->getJson('/api/tim-trang-trong?tu_ngay=khong-hop-le&den_ngay='.$today->toDateString())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tu_ngay');
    }

    public function test_search_returns_empty_result_for_unknown_category(): void
    {
        $this->createRentalFixture();
        $start = CarbonImmutable::today()->addDays(10);
        $end = $start->addDay();

        $this->getJson('/api/tim-trang-trong?tu_ngay='.$start->toDateString().'&den_ngay='.$end->toDateString().'&danh_muc=khong-ton-tai')
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 0)
            ->assertExactJson([
                'tu_ngay' => $start->toDateString(),
                'den_ngay' => $end->toDateString(),
                'so_luong' => 1,
                'tong_ket_qua' => 0,
                'ket_qua' => [],
            ]);
    }

    public function test_cleaning_day_blocks_existing_rental_and_following_day(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(1);
        $existingStart = CarbonImmutable::today()->addDays(40);
        $existingEnd = $existingStart->addDay();

        $rental = PhieuThue::create([
            'khach_hang_id' => $customer->id,
            'tu_ngay' => $existingStart->toDateString(),
            'den_ngay' => $existingEnd->toDateString(),
            'trang_thai' => 'dang_thue',
        ]);
        ChiTietPhieu::create([
            'phieu_thue_id' => $rental->id,
            'co_trang_phuc_id' => $size->id,
            'so_luong' => 1,
            'gia_thue_ngay' => 125000,
            'tien_coc_moi_chiec' => 250000,
        ]);

        $dayAfterCleaning = $existingEnd->addDay();
        $this->getJson('/api/tim-trang-trong?tu_ngay='.$dayAfterCleaning->toDateString().'&den_ngay='.$dayAfterCleaning->toDateString())
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 0);

        $availableAfterCleaning = $existingEnd->addDays(2);
        $this->getJson('/api/tim-trang-trong?tu_ngay='.$availableAfterCleaning->toDateString().'&den_ngay='.$availableAfterCleaning->toDateString())
            ->assertOk()
            ->assertJsonPath('tong_ket_qua', 1);
    }

    public function test_duplicate_booking_is_rejected_and_does_not_create_detail_rows(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        [, , $size] = $this->createRentalFixture(1);
        $start = CarbonImmutable::today()->addDays(50);
        $end = $start->addDays(2);

        $this->actingAs($customer)->postJson('/api/dat-thue', [
            'tu_ngay' => $start->toDateString(),
            'den_ngay' => $end->toDateString(),
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])->assertCreated();

        $this->postJson('/api/dat-thue', [
            'tu_ngay' => $start->addDay()->toDateString(),
            'den_ngay' => $end->addDay()->toDateString(),
            'items' => [['co_trang_phuc_id' => $size->id, 'so_luong' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mau_thue');

        $this->assertDatabaseCount('phieu_thue', 1);
        $this->assertDatabaseCount('chi_tiet_phieu', 1);
    }

    public function test_missing_size_rolls_back_rental_creation(): void
    {
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        $start = CarbonImmutable::today()->addDays(60);
        $end = $start->addDay();

        $this->actingAs($customer)->postJson('/api/dat-thue', [
            'tu_ngay' => $start->toDateString(),
            'den_ngay' => $end->toDateString(),
            'items' => [['co_trang_phuc_id' => 999999, 'so_luong' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('mau_thue');

        $this->assertDatabaseCount('phieu_thue', 0);
        $this->assertDatabaseCount('chi_tiet_phieu', 0);
    }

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
