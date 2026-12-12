# Bao cao do an - He thong thue trang phuc LTW23

## 1. Muc tieu

Xay dung ung dung quan ly thue trang phuc voi danh muc, mau, cỡ, anh, phieu thue, chi tiet thue va kiem tra tra do. Ung dung ho tro khach vãng lai xem, khach hang dat thue, nhan vien giao nhan va quan tri vien quan ly du lieu.

## 2. CSDL

He thong dung 7 bang nghiep vu: `danh_muc`, `mau_trang_phuc`, `co_trang_phuc`, `anh_mau`, `phieu_thue`, `chi_tiet_phieu`, `kiem_tra_tra_do`, ket hop bang `users` cua Laravel cho tai khoan.

Migration co the khoi tao bang va du lieu mau bang:

```powershell
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
```

File SQL mau cho MySQL/MariaDB nam tai `database/khoi-tao_ltweb23.sql`.

## 3. Xac thuc va phan quyen

- Khách: xem danh muc cong khai ma khong can tai khoan.
- Khach hang: xem va dat thue, xem lich su va huy phieu cho coc.
- Nhân vien: giao/nhand, xác nhan coc, tra do va lich thu do.
- Quan tri vien: kho, danh muc, mau, co, anh va bao cao.

API dang ky va dang nhap dung phien Laravel; viec dang ky chi gan vai tro `khach_hang`.

## 4. Tim trang trong

API nhan khoang `tu_ngay`, `den_ngay` va co tuy chon. He thong cong so luong da dat tren cac phieu dang giu lich trong khoang overlap, co tinh ngay giat mot ngay, roi so sanh voi so chiec cua tung co.

## 5. Dat thue dong thoi

API dat thue cua chay trong transaction va khoa cac dong `co_trang_phuc` bang `lockForUpdate`. Truoc khi tao phieu, ung dung tong hop lai cac dong dang giu lich trong khoang ngay va tu choi neu tong yeu cau vuot ton kho. Neu mot trong nhieu cỡ het cho, toan bo giao dich rollback.

## 6. Kiem thu

Bo test hien co ca ca kiem thu giao dien, kho, cac ca tra do, phan quyen va API dat thue. Chay:

```powershell
php artisan test
```

## 7. Ket luan

Khung source da hoan thien cac lop CSDL, controller, service, route va giao dien. API chinh thuc bao gom xac thuc, tim trang trong va dat thue transaction an toan dong thoi.
