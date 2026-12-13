<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RentalOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_checks_both_cleaning_boundaries_without_combining_disjoint_days(): void
    {
        [$small, $medium] = $this->createInventory();
        $customer = User::factory()->create();
        foreach (['2026-04-30', '2026-05-03', '2026-06-01'] as $date) {
            $this->addLine($this->createRental($customer, $date, $date), $small);
        }
        foreach (['2026-05-10', '2026-05-12'] as $date) {
            $this->addLine($this->createRental($customer, $date, $date), $medium);
        }
        $rental = $this->createRental($customer, '2026-05-20', '2026-05-20');
        $this->addLine($rental, $small);
        $this->addLine($rental, $medium, 2);

        $this->get('/api/trang-phuc/ao-dai/lich-kin?thang=2026-05')
            ->assertOk()
            ->assertJsonPath('ngay_kin', ['2026-05-19', '2026-05-20', '2026-05-21'])
            ->assertJsonPath('theo_co.0.ngay_kin', [
                '2026-05-01', '2026-05-02', '2026-05-03', '2026-05-04',
                '2026-05-19', '2026-05-20', '2026-05-21', '2026-05-31',
            ])
            ->assertJsonPath('theo_co.1.ngay_kin', ['2026-05-19', '2026-05-20', '2026-05-21']);

        $this->get('/api/trang-phuc/ao-dai/lich-kin?thang=2026-13')->assertUnprocessable()->assertJsonValidationErrors('thang');
        $this->get('/api/trang-phuc/khong-co/lich-kin?thang=2026-05')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_admin_report_counts_each_completed_rental_once_and_groups_by_its_last_return(): void
    {
        [$small, $medium] = $this->createInventory();
        $customer = User::factory()->create();
        $admin = User::factory()->create(['vai_tro' => 'quan_tri']);

        $late = $this->createRental($customer, '2026-05-29', '2026-05-30', 'mat_hong');
        $smallLine = $this->addLine($late, $small);
        $mediumLine = $this->addLine($late, $medium, 2);
        DB::table('kiem_tra_tra_do')->insert([
            ['chi_tiet_phieu_id' => $smallLine, 'nhan_vien_id' => $admin->id, 'nhan_tra_luc' => '2026-05-30 10:00:00', 'tinh_trang' => 'tot', 'so_luong' => 1, 'so_ngay_tre' => 0],
            ['chi_tiet_phieu_id' => $mediumLine, 'nhan_vien_id' => $admin->id, 'nhan_tra_luc' => '2026-06-01 10:00:00', 'tinh_trang' => 'hong', 'so_luong' => 2, 'so_ngay_tre' => 2],
        ]);
        $onTime = $this->createRental($customer, '2026-06-02', '2026-06-02', 'da_tra');
        $this->addLine($onTime, $small);
        $this->addLine($this->createRental($customer, '2026-06-02', '2026-06-02'), $medium);

        $dashboard = $this->actingAs($admin)->get('/quan-tri?thang=2026-06&nhom=ngay');
        $dashboard->assertOk()
            ->assertSee('700.000')
            ->assertViewHas('completedCount', 2)
            ->assertViewHas('lateCount', 1)
            ->assertViewHas('topCostumes.0.quantity', 4);
        $this->assertEquals(50, $dashboard->viewData('lateRate'));
        $this->assertSame(600000, $dashboard->viewData('revenue')['01/06']);
        $this->assertSame(100000, $dashboard->viewData('revenue')['02/06']);

        $yearly = $this->get('/quan-tri?thang=2026-06&nhom=thang')->assertOk();
        $this->assertSame(0, $yearly->viewData('revenue')['05/2026']);
        $this->assertSame(700000, $yearly->viewData('revenue')['06/2026']);
    }

    public function test_operations_views_require_the_assigned_role(): void
    {
        $this->get('/quan-tri')->assertRedirect(route('login'));
        $this->get('/nhan-vien/giao-nhan')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['vai_tro' => 'khach_hang']));
        $this->get('/quan-tri/kho')->assertForbidden();
        $this->get('/nhan-vien/giao-nhan')->assertForbidden();

        $this->actingAs(User::factory()->create(['vai_tro' => 'nhan_vien']));
        $this->get('/quan-tri')->assertForbidden();
        $this->get('/nhan-vien/giao-nhan')->assertOk()->assertSee('Phiếu cần giao')->assertSee('Phiếu đến hạn trả');

        $this->createInventory();
        $this->actingAs(User::factory()->create(['vai_tro' => 'quan_tri']));
        $this->get('/quan-tri/kho')->assertOk()->assertSee('Áo dài');
        $this->get('/nhan-vien/giao-nhan')->assertOk();
    }

    private function createInventory(): array
    {
        $category = DB::table('danh_muc')->insertGetId(['ten' => 'Áo dài', 'slug' => 'ao-dai']);
        $costume = DB::table('mau_trang_phuc')->insertGetId([
            'danh_muc_id' => $category, 'ten' => 'Áo dài trắng', 'slug' => 'ao-dai',
        ]);
        $size = ['mau_trang_phuc_id' => $costume, 'gia_thue_ngay' => 150000, 'tien_coc' => 200000];

        return [
            DB::table('co_trang_phuc')->insertGetId($size + ['co' => 'S', 'so_chiec' => 1]),
            DB::table('co_trang_phuc')->insertGetId($size + ['co' => 'M', 'so_chiec' => 2]),
        ];
    }

    private function createRental(User $customer, string $start, string $end, string $status = 'cho_coc'): int
    {
        return DB::table('phieu_thue')->insertGetId([
            'khach_hang_id' => $customer->id,
            'tu_ngay' => $start,
            'den_ngay' => $end,
            'trang_thai' => $status,
            'updated_at' => $end.' 12:00:00',
        ]);
    }

    private function addLine(int $rental, int $size, int $quantity = 1): int
    {
        return DB::table('chi_tiet_phieu')->insertGetId([
            'phieu_thue_id' => $rental,
            'co_trang_phuc_id' => $size,
            'so_luong' => $quantity,
            'gia_thue_ngay' => 100000,
            'tien_coc_moi_chiec' => 150000,
        ]);
    }
}
