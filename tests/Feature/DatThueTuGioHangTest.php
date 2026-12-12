<?php

namespace Tests\Feature;

use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatThueTuGioHangTest extends TestCase
{
    use RefreshDatabase;

    public function test_khach_dang_nhap_web_dat_thue_tu_gio_hang(): void
    {
        $danhMuc = DanhMuc::create(['ten' => 'Ao dai', 'slug' => 'ao-dai-gio']);
        $mau = MauTrangPhuc::create(['danh_muc_id' => $danhMuc->id, 'ten' => 'Ao dai gio', 'slug' => 'ao-dai-gio']);
        $co = CoTrangPhuc::create(['mau_trang_phuc_id' => $mau->id, 'co' => 'M', 'so_chiec' => 1, 'gia_thue_ngay' => 150000, 'tien_coc' => 250000]);
        $khach = User::factory()->create(['vai_tro' => 'khach_hang']);
        $donHang = ['tu_ngay' => '2026-12-20', 'den_ngay' => '2026-12-21', 'items' => [['co_trang_phuc_id' => $co->id, 'so_luong' => 1]]];

        $this->get(route('cart.index'))->assertOk()->assertSee('dat-thue', false)->assertDontSee('đang chờ kết nối máy chủ');

        $this->postJson(route('rentals.store'), $donHang)->assertUnauthorized();

        $this->actingAs(User::factory()->create(['vai_tro' => 'nhan_vien']))
            ->postJson(route('rentals.store'), $donHang)->assertForbidden();

        $this->actingAs($khach)->postJson(route('rentals.store'), $donHang)->assertCreated();
        $this->assertDatabaseHas('phieu_thue', ['khach_hang_id' => $khach->id, 'trang_thai' => 'cho_coc']);

        // Chỉ có 1 chiếc: đặt trùng ngày phải bị từ chối kèm lỗi để giỏ hàng hiện ra.
        $this->postJson(route('rentals.store'), $donHang)->assertUnprocessable()->assertJsonStructure(['errors']);
    }
}
