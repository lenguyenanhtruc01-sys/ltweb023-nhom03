<?php

namespace Database\Seeders;

use App\Models\AnhMau;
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
        $truyenThong = DanhMuc::updateOrCreate(['slug' => 'truyen-thong'], ['ten' => 'Truyền thống']);
        $daHoi = DanhMuc::updateOrCreate(['slug' => 'da-hoi'], ['ten' => 'Dạ hội']);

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
                'mo_ta' => 'Vest nữ công sở với áo blazer vừa vặn, kiểu dáng thanh lịch và quần âu đồng bộ.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 5, 'gia_thue_ngay' => 220000, 'tien_coc' => 350000],
                    ['co' => 'M', 'so_chiec' => 7, 'gia_thue_ngay' => 220000, 'tien_coc' => 350000],
                    ['co' => 'L', 'so_chiec' => 4, 'gia_thue_ngay' => 220000, 'tien_coc' => 350000],
                ],
                'image' => 'images/costumes/vest-nu-cong-so.jpg',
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
            [
                'danh_muc_id' => $aoDai->id,
                'ten' => 'Áo dài trắng thanh lịch',
                'slug' => 'ao-dai-trang-thanh-lich',
                'mo_ta' => 'Áo dài trắng tối giản, chất liệu nhẹ và thanh lịch, phù hợp chụp kỷ yếu, lễ tốt nghiệp và các dịp trang trọng.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 8, 'gia_thue_ngay' => 120000, 'tien_coc' => 200000],
                    ['co' => 'M', 'so_chiec' => 10, 'gia_thue_ngay' => 120000, 'tien_coc' => 200000],
                    ['co' => 'L', 'so_chiec' => 7, 'gia_thue_ngay' => 120000, 'tien_coc' => 200000],
                ],
                'image' => 'images/costumes/ao-dai-trang-thanh-lich.jpg',
            ],
            [
                'danh_muc_id' => $aoDai->id,
                'ten' => 'Áo dài đỏ truyền thống',
                'slug' => 'ao-dai-do-truyen-thong',
                'mo_ta' => 'Áo dài đỏ truyền thống mang sắc đỏ may mắn, trang nhã và nổi bật trong lễ tết, đám hỏi hoặc chụp ảnh kỷ niệm.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 6, 'gia_thue_ngay' => 150000, 'tien_coc' => 250000],
                    ['co' => 'M', 'so_chiec' => 8, 'gia_thue_ngay' => 150000, 'tien_coc' => 250000],
                    ['co' => 'L', 'so_chiec' => 6, 'gia_thue_ngay' => 150000, 'tien_coc' => 250000],
                    ['co' => 'XL', 'so_chiec' => 4, 'gia_thue_ngay' => 150000, 'tien_coc' => 250000],
                ],
                'image' => 'images/costumes/ao-dai-do-truyen-thong.jpg',
            ],
            [
                'danh_muc_id' => $kyYeu->id,
                'ten' => 'Áo choàng tốt nghiệp',
                'slug' => 'ao-choang-tot-nghiep',
                'mo_ta' => 'Bộ áo choàng tốt nghiệp gồm lễ phục và phụ kiện mũ, phù hợp lễ trưởng thành, tốt nghiệp và chụp hình theo lớp.',
                'sizes' => [
                    ['co' => 'M', 'so_chiec' => 20, 'gia_thue_ngay' => 90000, 'tien_coc' => 150000],
                    ['co' => 'L', 'so_chiec' => 18, 'gia_thue_ngay' => 90000, 'tien_coc' => 150000],
                    ['co' => 'XL', 'so_chiec' => 10, 'gia_thue_ngay' => 90000, 'tien_coc' => 150000],
                ],
                'image' => 'images/costumes/ao-choang-tot-nghiep.jpg',
            ],
            [
                'danh_muc_id' => $kyYeu->id,
                'ten' => 'Đồng phục học sinh',
                'slug' => 'dong-phuc-hoc-sinh',
                'mo_ta' => 'Đồng phục học sinh lịch sự, gọn gàng và dễ mặc, thích hợp quay video, chụp kỷ niệm hoặc diễn kịch.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 12, 'gia_thue_ngay' => 80000, 'tien_coc' => 150000],
                    ['co' => 'M', 'so_chiec' => 15, 'gia_thue_ngay' => 80000, 'tien_coc' => 150000],
                    ['co' => 'L', 'so_chiec' => 10, 'gia_thue_ngay' => 80000, 'tien_coc' => 150000],
                ],
                'image' => 'images/costumes/dong-phuc-hoc-sinh.jpg',
            ],
            [
                'danh_muc_id' => $vest->id,
                'ten' => 'Vest nam lịch lãm',
                'slug' => 'vest-nam-lich-lam',
                'mo_ta' => 'Vest nam lịch lãm với form chuẩn, quần âu đồng bộ và phối áo sơ mi, phù hợp tiệc, sự kiện hoặc chụp ảnh.',
                'sizes' => [
                    ['co' => 'M', 'so_chiec' => 8, 'gia_thue_ngay' => 250000, 'tien_coc' => 400000],
                    ['co' => 'L', 'so_chiec' => 9, 'gia_thue_ngay' => 250000, 'tien_coc' => 400000],
                    ['co' => 'XL', 'so_chiec' => 5, 'gia_thue_ngay' => 250000, 'tien_coc' => 400000],
                ],
                'image' => 'images/costumes/vest-nam-lich-lam.jpg',
            ],
            [
                'danh_muc_id' => $aoDai->id,
                'ten' => 'Áo dài hoa nhí',
                'slug' => 'ao-dai-hoa-nhi',
                'mo_ta' => 'Áo dài họa tiết hoa nhí dịu dàng, trẻ trung và nữ tính, lý tưởng cho du xuân, tiệc nhẹ hoặc chụp ảnh.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 7, 'gia_thue_ngay' => 130000, 'tien_coc' => 200000],
                    ['co' => 'M', 'so_chiec' => 9, 'gia_thue_ngay' => 130000, 'tien_coc' => 200000],
                    ['co' => 'L', 'so_chiec' => 6, 'gia_thue_ngay' => 130000, 'tien_coc' => 200000],
                ],
                'image' => 'images/costumes/ao-dai-hoa-nhi.jpg',
            ],
            [
                'danh_muc_id' => $bieuDien->id,
                'ten' => 'Trang phục biểu diễn ánh bạc',
                'slug' => 'trang-phuc-bieu-dien-anh-bac',
                'mo_ta' => 'Trang phục biểu diễn tone ánh bạc bắt sáng sân khấu, tạo hiệu ứng nổi bật cho vũ đạo và tiết mục hiện đại.',
                'sizes' => [
                    ['co' => 'M', 'so_chiec' => 6, 'gia_thue_ngay' => 180000, 'tien_coc' => 300000],
                    ['co' => 'L', 'so_chiec' => 5, 'gia_thue_ngay' => 180000, 'tien_coc' => 300000],
                ],
                'image' => 'images/costumes/trang-phuc-bieu-dien-bac.jpg',
            ],
            [
                'danh_muc_id' => $truyenThong->id,
                'ten' => 'Bộ bà ba truyền thống',
                'slug' => 'bo-ba-ba-truyen-thong',
                'mo_ta' => 'Bộ bà ba truyền thống với áo gấm, quần dài thoải mái và màu sắc thân thuộc của miền Nam.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 8, 'gia_thue_ngay' => 100000, 'tien_coc' => 180000],
                    ['co' => 'M', 'so_chiec' => 10, 'gia_thue_ngay' => 100000, 'tien_coc' => 180000],
                    ['co' => 'L', 'so_chiec' => 8, 'gia_thue_ngay' => 100000, 'tien_coc' => 180000],
                    ['co' => 'XL', 'so_chiec' => 5, 'gia_thue_ngay' => 100000, 'tien_coc' => 180000],
                ],
                'image' => 'images/costumes/bo-ba-ba-truyen-thong.jpg',
            ],
            [
                'danh_muc_id' => $daHoi->id,
                'ten' => 'Đầm dạ hội pastel',
                'slug' => 'dam-da-hoi-pastel',
                'mo_ta' => 'Đầm dạ hội pastel mềm mại với phom dáng tôn dáng, phù hợp tiệc cưới, sự kiện sang trọng hoặc buổi chụp hình.',
                'sizes' => [
                    ['co' => 'S', 'so_chiec' => 5, 'gia_thue_ngay' => 280000, 'tien_coc' => 500000],
                    ['co' => 'M', 'so_chiec' => 6, 'gia_thue_ngay' => 280000, 'tien_coc' => 500000],
                    ['co' => 'L', 'so_chiec' => 4, 'gia_thue_ngay' => 280000, 'tien_coc' => 500000],
                ],
                'image' => 'images/costumes/dam-da-hoi-pastel.jpg',
            ],
        ];

        foreach ($samples as $sample) {
            $sizes = $sample['sizes'];
            $image = $sample['image'] ?? null;
            unset($sample['sizes']);
            unset($sample['image']);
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

            if ($image !== null) {
                AnhMau::updateOrCreate(
                    [
                        'mau_trang_phuc_id' => $costume->id,
                        'thu_tu' => 1,
                    ],
                    [
                        'duong_dan' => $image,
                        'mo_ta_anh' => $costume->ten,
                    ]
                );
            }
        }
    }
}
