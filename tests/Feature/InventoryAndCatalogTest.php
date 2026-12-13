<?php

namespace Tests\Feature;

use App\Models\AnhMau;
use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_returns_all_seeded_costumes_on_first_page(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/trang-phuc');

        $response->assertOk();
        $response->assertViewHas('costumes', function ($costumes): bool {
            return $costumes->count() === 19
                && $costumes->total() === 19
                && $costumes->hasPages() === false;
        });

        $response->assertSee('Áo dài trắng thanh lịch');
        $response->assertSee('Áo dài đỏ truyền thống');
        $response->assertSee('Áo choàng tốt nghiệp');
        $response->assertSee('Đồng phục học sinh');
        $response->assertSee('Vest nam lịch lãm');
        $response->assertSee('Vest nữ công sở');
        $response->assertSee('Áo dài hoa nhí');
        $response->assertSee('Trang phục biểu diễn ánh bạc');
        $response->assertSee('Bộ bà ba truyền thống');
        $response->assertSee('Đầm dạ hội pastel');
    }

    public function test_database_seeder_is_idempotent_and_adds_requested_costumes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $slugs = [
            'ao-dai-trang-thanh-lich',
            'ao-dai-do-truyen-thong',
            'ao-choang-tot-nghiep',
            'dong-phuc-hoc-sinh',
            'vest-nam-lich-lam',
            'vest-nu-cong-so',
            'ao-dai-hoa-nhi',
            'trang-phuc-bieu-dien-anh-bac',
            'bo-ba-ba-truyen-thong',
            'dam-da-hoi-pastel',
        ];

        foreach ($slugs as $slug) {
            $costume = MauTrangPhuc::where('slug', $slug)->firstOrFail();
            $this->assertTrue($costume->cacCo()->exists());
            $this->assertTrue($costume->anh()->exists());

            $imagePath = public_path($costume->anh()->firstOrFail()->duong_dan);
            $this->assertFileExists($imagePath);
        }

        $this->assertSame(10, MauTrangPhuc::whereIn('slug', $slugs)->count());
        $this->assertDatabaseHas('co_trang_phuc', [
            'co' => 'XL',
            'gia_thue_ngay' => 150000,
            'tien_coc' => 250000,
        ]);
        $this->assertDatabaseHas('co_trang_phuc', [
            'co' => 'S',
            'gia_thue_ngay' => 280000,
            'tien_coc' => 500000,
        ]);
    }

    public function test_admin_can_crud_categories_and_cannot_delete_non_empty_category(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri']);
        $staff = User::factory()->create(['vai_tro' => 'nhan_vien']);

        $this->actingAs($staff)
            ->post('/quan-tri/danh-muc', ['ten' => 'Áo dài'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post('/quan-tri/danh-muc', ['ten' => 'Áo dài'])
            ->assertRedirect();

        $category = DanhMuc::where('slug', 'ao-dai')->firstOrFail();

        $this->put('/quan-tri/danh-muc/'.$category->id, ['ten' => 'Áo dài truyền thống', 'slug' => 'ao-dai-truyen-thong'])
            ->assertRedirect();

        $this->assertDatabaseHas('danh_muc', [
            'id' => $category->id,
            'ten' => 'Áo dài truyền thống',
            'slug' => 'ao-dai-truyen-thong',
        ]);

        MauTrangPhuc::create([
            'danh_muc_id' => $category->id,
            'ten' => 'Áo dài trắng',
            'slug' => 'ao-dai-trang',
        ]);

        $this->delete('/quan-tri/danh-muc/'.$category->id)
            ->assertSessionHasErrors('danh_muc');

        $emptyCategory = DanhMuc::create(['ten' => 'Danh mục rỗng', 'slug' => 'danh-muc-rong']);
        $this->delete('/quan-tri/danh-muc/'.$emptyCategory->id)->assertRedirect();
        $this->assertDatabaseMissing('danh_muc', ['id' => $emptyCategory->id]);
    }

    public function test_admin_can_crud_costumes_sizes_and_upload_delete_images(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['vai_tro' => 'quan_tri']);
        $category = DanhMuc::create(['ten' => 'Vest', 'slug' => 'vest']);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->actingAs($admin)->post('/quan-tri/mau-trang-phuc', [
            'danh_muc_id' => $category->id,
            'ten' => 'Vest đen cổ điển',
            'mo_ta' => 'Vest 2 nút kèm quần âu',
            'anh' => [
                UploadedFile::fake()->createWithContent('vest-1.png', $pngBytes),
                UploadedFile::fake()->createWithContent('vest-2.png', $pngBytes),
            ],
        ])->assertRedirect();

        $costume = MauTrangPhuc::where('slug', 'vest-den-co-dien')->firstOrFail();
        $this->assertCount(2, $costume->anh);
        foreach ($costume->anh as $image) {
            Storage::disk('public')->assertExists($image->duong_dan);
        }

        // Thêm cỡ và kiểm tra chặn trùng cỡ
        $this->post('/quan-tri/mau-trang-phuc/'.$costume->id.'/co', [
            'co' => 'm',
            'so_chiec' => 5,
            'gia_thue_ngay' => 200000,
            'tien_coc' => 400000,
        ])->assertRedirect();

        $this->post('/quan-tri/mau-trang-phuc/'.$costume->id.'/co', [
            'co' => 'M',
            'so_chiec' => 2,
            'gia_thue_ngay' => 200000,
            'tien_coc' => 400000,
        ])->assertSessionHasErrors('co');

        $size = CoTrangPhuc::where('mau_trang_phuc_id', $costume->id)->where('co', 'M')->firstOrFail();
        $this->put('/quan-tri/co-trang-phuc/'.$size->id, [
            'co' => 'M',
            'so_chiec' => 9,
            'gia_thue_ngay' => 220000,
            'tien_coc' => 450000,
        ])->assertRedirect();
        $this->assertDatabaseHas('co_trang_phuc', ['id' => $size->id, 'so_chiec' => 9, 'gia_thue_ngay' => 220000]);

        // Xóa 1 ảnh -> file biến mất khỏi storage
        $firstImage = AnhMau::where('mau_trang_phuc_id', $costume->id)->firstOrFail();
        $deletedPath = $firstImage->duong_dan;
        $this->delete('/quan-tri/anh-mau/'.$firstImage->id)->assertRedirect();
        Storage::disk('public')->assertMissing($deletedPath);
        $this->assertDatabaseMissing('anh_mau', ['id' => $firstImage->id]);

        // Nếu cỡ chưa có phiếu thuê thì xóa được cỡ và xóa được mẫu
        $this->delete('/quan-tri/co-trang-phuc/'.$size->id)->assertRedirect();
        $this->delete('/quan-tri/mau-trang-phuc/'.$costume->id)->assertRedirect();
        $this->assertDatabaseMissing('mau_trang_phuc', ['id' => $costume->id]);
    }

    public function test_cannot_delete_size_or_costume_referenced_in_rental_orders(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'quan_tri']);
        $customer = User::factory()->create(['vai_tro' => 'khach_hang']);
        $category = DanhMuc::create(['ten' => 'Áo dài', 'slug' => 'ao-dai']);
        $costume = MauTrangPhuc::create(['danh_muc_id' => $category->id, 'ten' => 'Áo dài đỏ', 'slug' => 'ao-dai-do']);
        $size = CoTrangPhuc::create([
            'mau_trang_phuc_id' => $costume->id,
            'co' => 'S',
            'so_chiec' => 3,
            'gia_thue_ngay' => 150000,
            'tien_coc' => 250000,
        ]);

        $phieuId = DB::table('phieu_thue')->insertGetId([
            'khach_hang_id' => $customer->id,
            'tu_ngay' => '2026-12-20',
            'den_ngay' => '2026-12-21',
            'trang_thai' => 'cho_coc',
        ]);
        DB::table('chi_tiet_phieu')->insert([
            'phieu_thue_id' => $phieuId,
            'co_trang_phuc_id' => $size->id,
            'so_luong' => 1,
            'gia_thue_ngay' => 150000,
            'tien_coc_moi_chiec' => 250000,
        ]);

        $this->actingAs($admin)
            ->delete('/quan-tri/co-trang-phuc/'.$size->id)
            ->assertSessionHasErrors('co_trang_phuc');

        $this->delete('/quan-tri/mau-trang-phuc/'.$costume->id)
            ->assertSessionHasErrors('mau_trang_phuc');
    }

    public function test_catalog_filters_and_detail_page_read_from_database(): void
    {
        $aoDai = DanhMuc::create(['ten' => 'Áo dài', 'slug' => 'ao-dai']);
        $vest = DanhMuc::create(['ten' => 'Vest', 'slug' => 'vest']);

        $mauAoDai = MauTrangPhuc::create(['danh_muc_id' => $aoDai->id, 'ten' => 'Áo dài gấm', 'slug' => 'ao-dai-gam']);
        CoTrangPhuc::create(['mau_trang_phuc_id' => $mauAoDai->id, 'co' => 'S', 'so_chiec' => 4, 'gia_thue_ngay' => 150000, 'tien_coc' => 200000]);

        $mauVest = MauTrangPhuc::create(['danh_muc_id' => $vest->id, 'ten' => 'Vest xám', 'slug' => 'vest-xam']);
        CoTrangPhuc::create(['mau_trang_phuc_id' => $mauVest->id, 'co' => 'XL', 'so_chiec' => 2, 'gia_thue_ngay' => 300000, 'tien_coc' => 500000]);

        $this->get('/trang-phuc?danh_muc=ao-dai')
            ->assertOk()
            ->assertSee('Áo dài gấm')
            ->assertDontSee('Vest xám');

        $this->get('/trang-phuc?co=XL&gia_tu=250000&gia_den=350000')
            ->assertOk()
            ->assertSee('Vest xám')
            ->assertDontSee('Áo dài gấm');

        $this->get('/trang-phuc?q=gấm')
            ->assertOk()
            ->assertSee('Áo dài gấm')
            ->assertDontSee('Vest xám');

        $this->get('/trang-phuc/ao-dai-gam')
            ->assertOk()
            ->assertSee('Áo dài gấm')
            ->assertSee('150.000');
    }

    public function test_size_recommendation_and_class_rental_discount_apis(): void
    {
        $aoDai = DanhMuc::create(['ten' => 'Áo dài', 'slug' => 'ao-dai']);
        $mau = MauTrangPhuc::create(['danh_muc_id' => $aoDai->id, 'ten' => 'Áo dài kỷ yếu', 'slug' => 'ao-dai-ky-yeu']);
        CoTrangPhuc::create(['mau_trang_phuc_id' => $mau->id, 'co' => 'M', 'so_chiec' => 15, 'gia_thue_ngay' => 100000, 'tien_coc' => 150000]);

        $this->getJson('/api/goi-y-co?chieu_cao=160&can_nang=50&mau_slug=ao-dai-ky-yeu')
            ->assertOk()
            ->assertJsonPath('co_goi_y', 'M')
            ->assertJsonPath('co_kha_dung', true);

        $this->getJson('/api/uu-dai-lop?so_luong=5&gia_thue_ngay=100000&so_ngay=1')
            ->assertOk()
            ->assertJsonPath('phan_tram_giam', 0)
            ->assertJsonPath('tong_sau_giam', 500000);

        $this->getJson('/api/uu-dai-lop?so_luong=20&gia_thue_ngay=100000&so_ngay=2')
            ->assertOk()
            ->assertJsonPath('phan_tram_giam', 15)
            ->assertJsonPath('tong_goc', 4000000)
            ->assertJsonPath('tien_giam', 600000)
            ->assertJsonPath('tong_sau_giam', 3400000);
    }
}
