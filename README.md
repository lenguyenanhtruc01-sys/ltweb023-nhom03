# Thuê trang phục

Khung Laravel 12 và Blade cho đề LTW23, cho thuê trang phục theo ngày. Danh mục có dữ liệu mẫu cho áo dài, đồ kỷ yếu, vest và trang phục biểu diễn. Ô ảnh, kích cỡ và giá thuê theo ngày dùng để minh họa giao diện.

## Chạy cục bộ

Cần PHP 8.2 trở lên và Composer.

```powershell
composer setup
php artisan serve
```

Mở http://127.0.0.1:8000. Trang mẫu chạy trực tiếp bằng Blade và CSS tĩnh, không cần cơ sở dữ liệu hay bước build frontend.

## Điểm bắt đầu

- `routes/web.php` khai báo danh mục, chi tiết theo slug và các trang xem trước cho lịch thuê, phiếu thuê, giao nhận và quản trị.
- `config/costumes.php` chứa danh mục mẫu.
- `resources/views/costumes/` chứa giao diện danh mục và chi tiết.
- `resources/views/rentals/` chứa giao diện khung cho các vai trò trong đề bài.
- `public/css/store.css` chứa CSS dùng chung.

## Khung dữ liệu LTW23

| Bảng | Nội dung |
| --- | --- |
| `danh_muc`, `mau_trang_phuc`, `anh_mau` | Nhóm trang phục, mẫu và ảnh của mẫu |
| `co_trang_phuc` | Cỡ, số chiếc, giá thuê theo ngày và tiền cọc cho mỗi chiếc |
| `phieu_thue` | Khách hàng, khoảng ngày thuê, cọc, trạng thái và giao đồ |
| `chi_tiet_phieu` | Cỡ và số lượng của từng dòng, kèm giá và tiền cọc tại thời điểm thuê |
| `kiem_tra_tra_do` | Nhân viên nhận trả, tình trạng, số ngày trễ và phí phát sinh |
| `users` | Tài khoản khách hàng, nhân viên hoặc quản trị viên. Khách vãng lai xem danh mục mà không có tài khoản. |

Quan hệ Eloquent nằm trong `app/Models/`. Khi cần tạo bảng, cấu hình kết nối trong `.env` rồi chạy `php artisan migrate`. Với SQLite mặc định, tạo trước tệp `database/database.sqlite`.

Các trang xem trước dùng dữ liệu mẫu hoặc bảng trống. Tính lịch tồn theo cỡ và khoảng ngày, chừa một ngày giặt, khóa tồn khi tạo phiếu, cập nhật cọc và xử lý trả đồ là phần nghiệp vụ chưa triển khai. Đăng nhập và phân quyền cũng chưa được nối vào các trang xem trước.
