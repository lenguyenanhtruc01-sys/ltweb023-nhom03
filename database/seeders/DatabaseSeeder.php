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
        User::updateOrCreate(['email' => 'admin@ltw23.test'], [
            'name' => 'Quản trị viên',
            'password' => 'password',
            'vai_tro' => 'quan_tri',
        ]);

        User::updateOrCreate(['email' => 'staff@ltw23.test'], [
            'name' => 'Nhân viên cửa hàng',
            'password' => 'password',
            'vai_tro' => 'nhan_vien',
        ]);

        User::updateOrCreate(['email' => 'customer@ltw23.test'], [
            'name' => 'Khách hàng mẫu',
            'password' => 'password',
            'vai_tro' => 'khach_hang',
        ]);

        $aoDai = DanhMuc::updateOrCreate(['slug' => 'ao-dai'], ['ten' => 'Áo dài']);
        $kyYeu = DanhMuc::updateOrCreate(['slug' => 'do-ky-yeu'], ['ten' => 'Đồ kỷ yếu']);
        $vest = DanhMuc::updateOrCreate(['slug' => 'vest'], ['ten' => 'Vest']);
        $bieuDien = DanhMuc::updateOrCreate(['slug' => 'trang-phuc-bieu-dien'], ['ten' => 'Trang phục biểu diễn']);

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
            [
                'danh_muc_id' => $aoDai->id,
                'ten' => 'Áo dài đỏ họa tiết thêu',
                'slug' => 'ao-dai-do-hoa-tiet-theu',
                'mo_ta' => 'Áo dài đỏ với họa tiết thêu nổi, phù hợp lễ hội và chụp ảnh cưới.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 6, 'gia_thue_ngay' => 170000, 'tien_coc' => 280000],
                    ['co' => 'M', 'so_chiec' => 9, 'gia_thue_ngay' => 170000, 'tien_coc' => 280000],
                    ['co' => 'L', 'so_chiec' => 5, 'gia_thue_ngay' => 170000, 'tien_coc' => 280000],
                ],
            ],
            [
                'danh_muc_id' => $aoDai->id,
                'ten' => 'Áo dài xanh ngọc truyền thống',
                'slug' => 'ao-dai-xanh-ngoc-truyen-thong',
                'mo_ta' => 'Áo dài xanh ngọc thanh lịch kèm quần trắng.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 7, 'gia_thue_ngay' => 160000, 'tien_coc' => 260000],
                    ['co' => 'M', 'so_chiec' => 10, 'gia_thue_ngay' => 160000, 'tien_coc' => 260000],
                ],
            ],
            [
                'danh_muc_id' => $kyYeu->id,
                'ten' => 'Áo sơ mi trắng kỷ yếu',
                'slug' => 'ao-so-mi-trang-ky-yeu',
                'mo_ta' => 'Áo sơ mi trắng đồng phục, phù hợp concept chụp ảnh kỷ yếu.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 20, 'gia_thue_ngay' => 50000, 'tien_coc' => 100000],
                    ['co' => 'M', 'so_chiec' => 25, 'gia_thue_ngay' => 50000, 'tien_coc' => 100000],
                    ['co' => 'L', 'so_chiec' => 15, 'gia_thue_ngay' => 50000, 'tien_coc' => 100000],
                ],
            ],
            [
                'danh_muc_id' => $vest->id,
                'ten' => 'Vest nam ghi sáng',
                'slug' => 'vest-nam-ghi-sang',
                'mo_ta' => 'Vest nam màu ghi sáng, áo gile và quần âu đồng bộ.',
                'sizes' => [
                    ['co' => 'M', 'so_chiec' => 6, 'gia_thue_ngay' => 230000, 'tien_coc' => 420000],
                    ['co' => 'L', 'so_chiec' => 8, 'gia_thue_ngay' => 230000, 'tien_coc' => 420000],
                    ['co' => 'XL', 'so_chiec' => 4, 'gia_thue_ngay' => 250000, 'tien_coc' => 420000],
                ],
            ],
            [
                'danh_muc_id' => $vest->id,
                'ten' => 'Vest nữ công sở',
                'slug' => 'vest-nu-cong-so',
                'mo_ta' => 'Bộ vest nữ hiện đại gồm áo blazer và quần âu.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 5, 'gia_thue_ngay' => 200000, 'tien_coc' => 350000],
                    ['co' => 'M', 'so_chiec' => 7, 'gia_thue_ngay' => 200000, 'tien_coc' => 350000],
                    ['co' => 'L', 'so_chiec' => 4, 'gia_thue_ngay' => 200000, 'tien_coc' => 350000],
                ],
            ],
            [
                'danh_muc_id' => $bieuDien->id,
                'ten' => 'Trang phục múa ba lê',
                'slug' => 'trang-phuc-mua-ba-le',
                'mo_ta' => 'Váy múa ba lê nhiều tầng kèm phụ kiện tóc và giày múa.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 8, 'gia_thue_ngay' => 200000, 'tien_coc' => 320000],
                    ['co' => 'M', 'so_chiec' => 8, 'gia_thue_ngay' => 200000, 'tien_coc' => 320000],
                ],
            ],
        ];

        foreach ($samples as $sample) {
            $sizes = $sample['sizes'];
            unset($sample['sizes']);
            $costume = MauTrangPhuc::updateOrCreate(
                ['slug' => $sample['slug']],
                $sample
            );
            foreach ($sizes as $size) {
                CoTrangPhuc::updateOrCreate(
                    [
                        'mau_trang_phuc_id' => $costume->id,
                        'co' => strtoupper($size['co']),
                    ],
                    [
                        'so_chiec' => $size['so_chiec'],
                        'gia_thue_ngay' => $size['gia_thue_ngay'],
                        'tien_coc' => $size['tien_coc'],
                    ]
                );
            }
        }
    }
}
