# Thuê trang phục theo ngày

Website cho thuê trang phục theo ngày (đề LTW23, nhóm 03), viết bằng Laravel 12 và Blade. Cửa hàng cho thuê áo dài, đồ kỷ yếu, vest và trang phục biểu diễn. Khách chọn mẫu, cỡ và khoảng ngày, đặt cọc giữ đồ, nhận đồ tại cửa hàng rồi trả đúng hạn. Cửa hàng quản lý số chiếc theo từng cỡ, lịch thuê, kiểm tra khi trả, phí trễ hạn và hư hỏng.

Bản demo: https://tiemthuedoued.cv

## Chạy cục bộ

Cần PHP 8.2 trở lên và Composer. Mặc định dùng SQLite.

```powershell
composer setup
New-Item -ItemType File database\database.sqlite
php artisan migrate --seed
php artisan serve
```

Mở http://127.0.0.1:8000. Seeder tạo danh mục, mẫu trang phục kèm ảnh, các cỡ và ba tài khoản thử, tất cả dùng mật khẩu `password`:

| Email | Vai trò |
| --- | --- |
| `admin@ltw23.test` | Quản trị viên |
| `staff@ltw23.test` | Nhân viên cửa hàng |
| `customer@ltw23.test` | Khách hàng |

Trên máy chủ thật, hãy đổi mật khẩu các tài khoản này.

Chạy test:

```powershell
composer test
```

Ứng dụng dùng múi giờ `Asia/Ho_Chi_Minh` và thông báo kiểm tra dữ liệu bằng tiếng Việt (`lang/vi`).

## Vai trò và trang chính

| Vai trò | Trang |
| --- | --- |
| Khách vãng lai | `/` danh mục, `/trang-phuc/{slug}` chi tiết mẫu kèm lịch kín, gợi ý cỡ và ưu đãi lớp, `/lich-thue` tìm đồ còn trống, `/gio-hang` giỏ thuê |
| Khách hàng | `/phieu-thue` phiếu của tôi (hủy phiếu chờ cọc, đặt cọc payOS, xem phí trễ và phí hư hỏng), `/lich-thu-do` đặt lịch thử đồ |
| Nhân viên | `/nhan-vien/giao-nhan`: xác nhận cọc, giao đồ, nhận trả và kiểm tra tình trạng, xác nhận lịch thử đồ, xem khoản cọc payOS cần đối soát |
| Quản trị viên | `/quan-tri` thống kê, `/quan-tri/kho` danh mục, mẫu, ảnh, cỡ và số chiếc, cùng các trang của nhân viên |

## Dữ liệu

| Bảng | Nội dung |
| --- | --- |
| `danh_muc`, `mau_trang_phuc`, `anh_mau` | Nhóm trang phục, mẫu và ảnh của mẫu |
| `co_trang_phuc` | Cỡ, số chiếc thật, giá thuê theo ngày và tiền cọc mỗi chiếc |
| `phieu_thue` | Khách hàng, khoảng ngày thuê, trạng thái, tiền cọc, thời điểm giao, trả, hủy |
| `chi_tiet_phieu` | Cỡ và số lượng của từng dòng, kèm giá thuê và tiền cọc tại lúc đặt |
| `kiem_tra_tra_do` | Nhân viên nhận trả, tình trạng, số chiếc, số ngày trễ, phí trễ và phí hư hỏng |
| `lich_thu_do` | Lịch hẹn thử đồ tại cửa hàng |
| `thanh_toan_coc` | Giao dịch đặt cọc qua payOS |
| `users` | Tài khoản khách hàng, nhân viên hoặc quản trị viên |

Trạng thái phiếu: `cho_coc` → `da_coc` → `dang_thue` → `da_tra`, `tra_tre` hoặc `mat_hong`. Khách tự hủy được phiếu `cho_coc` (`da_huy`).

## Quy tắc giữ đồ

- Hai khoảng ngày `[a, b]` và `[c, d]` chồng lấn khi `a <= d` và `c <= b`. Sau mỗi lượt thuê, cửa hàng chừa một ngày giặt, nên lượt thuê giữ chiếc từ ngày thuê đến ngày trả cộng một ngày.
- Số chiếc đang giữ được cộng theo từng ngày. Không ngày nào được vượt `co_trang_phuc.so_chiec`. Hai phiếu rời nhau không bị cộng dồn.
- Đồ quá hạn mà chưa trả vẫn bị giữ đến hôm nay. Phiếu trả muộn tính ngày giặt từ ngày trả thực tế. Phiếu trả sớm vẫn giữ đến hết hạn đã thuê.
- Chiếc khai mất khi trả bị trừ khỏi số chiếc của cỡ. Quản trị không giảm được số chiếc xuống dưới số đã nhận đặt.
- Đặt thuê chạy trong transaction: khóa các dòng `co_trang_phuc` bằng `SELECT ... FOR UPDATE`, đếm lại số chiếc đã giữ, đủ chỗ mới tạo phiếu, nếu không thì rollback toàn bộ. Nhiều khách cùng đặt một cỡ chỉ có một chiếc thì chỉ một phiếu được tạo.
- Mỗi phiếu thuê tối đa 60 ngày, đặt trước tối đa 365 ngày.
- Nhân viên chỉ giao đồ trong khoảng ngày thuê và khi cửa hàng thật sự còn đủ chiếc (lượt trước đã trả và giặt xong).

## Phí khi trả đồ

Máy chủ tính phí khi nhân viên ghi nhận trả (cấu hình trong `config/rentals.php`):

- Phí trễ mỗi ngày mỗi chiếc bằng giá thuê một ngày của chiếc đó.
- Phí hư hỏng theo tỷ lệ tiền cọc: hỏng nhẹ 30%, hỏng nặng 70%, mất 100%.
- Tổng phí trừ vào tiền cọc. Phần dư hoàn lại khách, phần thiếu thu thêm. Số ngày trễ và từng khoản phí được lưu trong `kiem_tra_tra_do`.

## Ưu đãi thuê theo lớp

Tổng số bộ trong một phiếu từ 10 được giảm 10% tiền thuê, từ 20 giảm 15%, từ 35 giảm 20%. Tiền cọc không giảm. Giá sau giảm được lưu vào từng dòng phiếu, nên phí trễ và thống kê doanh thu dùng giá này.

## API

Các API trả JSON. API dùng chung phiên đăng nhập với website. Request có cookie đăng nhập và thay đổi dữ liệu (POST) phải gửi token CSRF qua header `X-XSRF-TOKEN`, lấy từ cookie `XSRF-TOKEN` mà máy chủ trả về ở lần gọi trước.

| Phương thức | Đường dẫn | Mô tả |
| --- | --- | --- |
| POST | `/api/dang-ky`, `/api/dang-nhap`, `/api/dang-xuat` | Đăng ký, đăng nhập, đăng xuất |
| GET | `/api/tai-khoan` | Tài khoản đang đăng nhập |
| GET | `/api/tim-trang-trong?tu_ngay=2026-12-20&den_ngay=2026-12-21&so_luong=2&co=M&danh_muc=ao-dai` | Các cỡ còn đủ số chiếc trong khoảng ngày (tối đa 60 ngày) |
| GET | `/api/trang-phuc/{slug}/lich-kin?thang=2026-12` | Ngày đã kín của mẫu và của từng cỡ |
| POST | `/api/dat-thue` | Khách hàng đặt nhiều mẫu, cỡ trong một phiếu |
| GET | `/api/goi-y-co?chieu_cao=160&can_nang=50&mau_slug=...` | Gợi ý cỡ theo số đo |
| GET | `/api/uu-dai-lop?so_luong=20&gia_thue_ngay=100000&so_ngay=2` | Báo giá ưu đãi thuê theo lớp |
| POST | `/api/payos/webhook` | payOS báo kết quả chuyển khoản (xác minh bằng chữ ký) |

Lịch kín: `ngay_kin` của mẫu gồm các ngày mà mọi cỡ đều hết chỗ. Sau khi chọn cỡ, dùng `theo_co[].ngay_kin`. Một ngày bị kín khi cỡ đó không còn chỗ cho cả ngày thuê lẫn ngày giặt sau nó. Trình duyệt tô lịch từ API này, và máy chủ vẫn kiểm tra lại khi đặt.

## Đặt cọc qua QR payOS

1. Điền `PAYOS_CLIENT_ID`, `PAYOS_API_KEY` và `PAYOS_CHECKSUM_KEY` của kênh thanh toán vào `.env`. Nếu đang cache cấu hình, chạy `php artisan config:clear`.
2. Đặt `APP_URL` thành URL HTTPS của ứng dụng và khai báo webhook `/api/payos/webhook` trên my.payos.vn.
3. Khách đặt thuê từ giỏ thì được chuyển thẳng đến mã QR. Có thể mở lại từ **Phiếu thuê → Đặt cọc qua QR payOS**. Mã có hiệu lực 15 phút. Trang tự cập nhật khi payOS xác nhận.

Khoản chuyển sai số tiền, đến sau khi phiếu đã hủy, hoặc chuyển lần hai vào cùng một mã sẽ được đưa vào mục **Tiền cọc payOS cần đối soát** ở trang Giao nhận. Khi chưa cấu hình payOS, khách đặt cọc tại cửa hàng và nhân viên xác nhận cọc trên trang Giao nhận. Tài liệu: [payOS API](https://payos.vn/docs/api/).

## Triển khai bản demo

Bản demo chạy trên một VPS Ubuntu với Nginx, PHP 8.3-FPM và MariaDB. Cập nhật bằng `deploy.sh` trên máy chủ: kéo nhánh `main`, cài gói Composer, chạy migration và tối ưu cache. Cấu hình `.env` và các khóa payOS chỉ nằm trên máy chủ.

Với MySQL hoặc MariaDB cũ (ví dụ bản XAMPP), hãy chạy đủ migration. Migration `2026_12_13_000003` bỏ việc tự cập nhật cột thời gian, vốn làm ghi đè hạn mã payOS và giờ nhận trả.
