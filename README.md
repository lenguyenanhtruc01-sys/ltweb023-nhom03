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

Các trang danh mục công khai hiện dùng dữ liệu minh họa. API lịch kín và báo cáo quản trị đọc từ cơ sở dữ liệu Laravel đã chạy migration.

## API lịch kín

`GET /api/trang-phuc/{slug}/lich-kin?thang=2026-05` dùng slug trong bảng `mau_trang_phuc`. API công khai trả JSON. Tháng sai hoặc thiếu trả 422, slug không tồn tại trả 404.

```json
{
  "mau_trang_phuc_id": 1,
  "slug": "ao-dai-trang",
  "thang": "2026-05",
  "ngay_kin": ["2026-05-03"],
  "theo_co": [
    {"co_trang_phuc_id": 1, "co": "S", "ngay_kin": ["2026-05-03", "2026-05-04"]},
    {"co_trang_phuc_id": 2, "co": "M", "ngay_kin": ["2026-05-03"]}
  ]
}
```

- `ngay_kin` cấp mẫu gồm các ngày mà mọi cỡ đều hết chỗ. Sau khi chọn cỡ, dùng `theo_co[].ngay_kin` tương ứng.
- Mỗi ngày là ngày bắt đầu được kiểm tra cho một lượt thuê một ngày. Lượt thuê và ngày giặt phải có cùng một cỡ còn đủ chỗ ở cả hai ngày. Ví dụ, nếu tất cả đồ cỡ S được thuê từ ngày 3 đến ngày 5 thì cỡ S kín cho lượt thuê một ngày bắt đầu từ ngày 2 đến ngày 6.
- Số chiếc được cộng theo từng ngày và từng cỡ. Ngày giặt có thể rơi vào tháng liền kề. Mẫu không có cỡ hoặc chỉ có cỡ với tồn kho bằng 0 sẽ kín cả tháng.
- Luồng đặt thuê có thể dùng chung `PhieuThue::query()->overlappingRental($start, $end)` với hai ngày thuê kiểu `CarbonImmutable`. Phạm vi này lọc phiếu giữ lịch theo khoảng `[từ ngày, đến ngày + 1]`. Đặt nhiều ngày hoặc nhiều chiếc vẫn cần kiểm tra tồn theo số lượng và toàn bộ khoảng thuê khi tạo phiếu.

## Giao diện vận hành

- `/quan-tri` hiển thị doanh thu từng ngày trong tháng hoặc từng tháng trong năm, top 5 mẫu theo số chiếc thuê và tỷ lệ phiếu hoàn tất bị trả trễ. Doanh thu ở đây là tiền thuê theo số ngày đã đặt (tính cả hai đầu), số chiếc và đơn giá lưu trên phiếu. Báo cáo ghi nhận vào ngày kiểm tra trả cuối cùng, dùng ngày cập nhật phiếu nếu chưa có bản ghi kiểm tra. Tiền cọc và phí phát sinh nằm ngoài chỉ số doanh thu tiền thuê.
- `/quan-tri/kho` hiển thị danh mục, mẫu và tồn kho theo cỡ. Duy có thể nối thao tác quản lý vào phần `inventory-table`.
- `/nhan-vien/giao-nhan` dùng chung bố cục vận hành và hiển thị phiếu chờ cọc, cần giao, đến hạn trả hoặc quá hạn, cùng lịch thử đồ theo ngày.
- Quyền truy cập dùng tài khoản Laravel hiện tại. Vai trò `quan_tri` xem được thống kê, kho và giao nhận. Vai trò `nhan_vien` xem được giao nhận. Các trang cần phiên đăng nhập từ phần xác thực của nhóm.

## API xác thực và đặt thuê

- `POST /api/dang-ky` tạo tài khoản khách hàng.
- `POST /api/dang-nhap` đăng nhập bằng email và mật khẩu.
- `GET /api/me` trả vai trò tài khoản đang đăng nhập.
- `GET /api/tim-trang-trong?tu_ngay=2026-12-20&den_ngay=2026-12-21&co=M` tìm cỡ còn trống.
- `POST /api/dat-thue` đặt nhiều mẫu trong một transaction.

Luồng đặt thuê khóa các dòng `co_trang_phuc` bằng `SELECT ... FOR UPDATE`, kiểm tra lại tồn kho trong khoảng ngày và rollback toàn bộ nếu vượt số lượng.

## Đặt cọc qua QR payOS

1. Chạy `php artisan migrate` để tạo bảng giao dịch. Điền `PAYOS_CLIENT_ID`, `PAYOS_API_KEY` và `PAYOS_CHECKSUM_KEY` của kênh thanh toán vào `.env`. Nếu ứng dụng đang lưu cache cấu hình, chạy `php artisan config:clear`.
2. Đặt `APP_URL` thành URL HTTPS của ứng dụng và cấu hình webhook trên my.payos.vn tại đường dẫn `/api/payos/webhook`. Khi chạy local, URL HTTPS công khai của tunnel phải trỏ đến cổng Laravel đang chạy.
3. Đăng nhập trên website, đặt thuê rồi mở **Phiếu thuê → Đặt cọc qua QR**. Trang đặt cọc hiển thị QR do payOS cấp và tự cập nhật khi webhook xác nhận số tiền. Mã có hiệu lực trong 15 phút.

Khi cấu hình đủ ba khóa, payOS thay thế VNPay sandbox và QR giả lập cho các lần đặt cọc mới. Các kết quả VNPay đã phát sinh vẫn được xử lý. Nhân viên xem giao dịch cần đối soát tại **Giao nhận**, bao gồm khoản chuyển sai số tiền hoặc đến sau khi phiếu đã hủy. Tài liệu tích hợp tại [payOS API](https://payos.vn/docs/api/).
