<?php

namespace Database\Seeders;

use App\Models\CoTrangPhuc;
use App\Models\DanhMuc;
use App\Models\MauTrangPhuc;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Quản trị viên',
            'email' => 'admin@ltw23.test',
            'vai_tro' => 'quan_tri',
        ]);

        User::factory()->create([
            'name' => 'Nhân viên cửa hàng',
            'email' => 'staff@ltw23.test',
            'vai_tro' => 'nhan_vien',
        ]);

        User::factory()->create([
            'name' => 'Khách hàng mẫu',
            'email' => 'customer@ltw23.test',
            'vai_tro' => 'khach_hang',
        ]);

        $aoDai = DanhMuc::create(['ten' => 'Áo dài', 'slug' => 'ao-dai']);
        $kyYeu = DanhMuc::create(['ten' => 'Đồ kỷ yếu', 'slug' => 'do-ky-yeu']);
        $vest = DanhMuc::create(['ten' => 'Vest', 'slug' => 'vest']);
        $bieuDien = DanhMuc::create(['ten' => 'Trang phục biểu diễn', 'slug' => 'trang-phuc-bieu-dien']);

        $samples = [
            [
                'danh_muc_id' => $aoDai->id,
                'ten' => 'Áo dài trắng lụa tơ tằm',
                'slug' => 'ao-dai-trang-lua-to-tam',
                'mo_ta' => 'Áo dài truyền thống kèm quần lụa, phù hợp chụp ảnh kỷ yếu và sự kiện.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 8, 'gia_thue_ngay' => 150000, 'tien_coc' => 250000],
                    ['co' => 'M', 'so_chiec' => 12, 'gia_thue_ngay' => 150000, 'tien_coc' => 250000],
                    ['co' => 'L', 'so_chiec' => 6, 'gia_thue_ngay' => 150000, 'tien_coc' => 250000],
                ],
            ],
            [
                'danh_muc_id' => $kyYeu->id,
                'ten' => 'Bộ cử nhân tốt nghiệp đại học',
                'slug' => 'bo-cu-nhan-tot-nghiep',
                'mo_ta' => 'Gồm áo choàng, mũ cử nhân và dải vắt vai nhiều màu.',
                'sizes' => [
                    ['co' => 'M', 'so_chiec' => 30, 'gia_thue_ngay' => 80000, 'tien_coc' => 150000],
                    ['co' => 'L', 'so_chiec' => 25, 'gia_thue_ngay' => 80000, 'tien_coc' => 150000],
                ],
            ],
            [
                'danh_muc_id' => $vest->id,
                'ten' => 'Vest nam xanh than slimfit',
                'slug' => 'vest-nam-xanh-than',
                'mo_ta' => 'Áo vest, quần âu kèm cà vạt đồng bộ.',
                'sizes' => [
                    ['co' => 'M', 'so_chiec' => 5, 'gia_thue_ngay' => 220000, 'tien_coc' => 400000],
                    ['co' => 'L', 'so_chiec' => 7, 'gia_thue_ngay' => 220000, 'tien_coc' => 400000],
                    ['co' => 'XL', 'so_chiec' => 4, 'gia_thue_ngay' => 240000, 'tien_coc' => 400000],
                ],
            ],
            [
                'danh_muc_id' => $bieuDien->id,
                'ten' => 'Trang phục múa dân gian Tây Bắc',
                'slug' => 'trang-phuc-mua-tay-bac',
                'mo_ta' => 'Váy xòe thổ cẩm kèm phụ kiện vòng cổ và khăn đội đầu.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 10, 'gia_thue_ngay' => 180000, 'tien_coc' => 300000],
                    ['co' => 'M', 'so_chiec' => 10, 'gia_thue_ngay' => 180000, 'tien_coc' => 300000],
                ],
            ],
        ];

        foreach ($samples as $sample) {
            $sizes = $sample['sizes'];
            unset($sample['sizes']);
            $costume = MauTrangPhuc::create($sample);
            foreach ($sizes as $size) {
                CoTrangPhuc::create($size + ['mau_trang_phuc_id' => $costume->id]);
            }
        }
    }
}
