-- LTW23: khoi tao du lieu mau cho MySQL/MariaDB
-- Cach dung: mysql -u root -p < database/khoi-tao_ltweb23.sql

CREATE DATABASE IF NOT EXISTS ltweb23
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ltweb23;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  email_verified_at TIMESTAMP NULL,
  password VARCHAR(255) NOT NULL,
  remember_token VARCHAR(100) NULL,
  vai_tro ENUM('khach_hang','nhan_vien','quan_tri') NOT NULL DEFAULT 'khach_hang',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS danh_muc (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS mau_trang_phuc (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  danh_muc_id BIGINT UNSIGNED NOT NULL,
  ten VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  mo_ta TEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_mau_danh_muc FOREIGN KEY (danh_muc_id) REFERENCES danh_muc(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS co_trang_phuc (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mau_trang_phuc_id BIGINT UNSIGNED NOT NULL,
  co VARCHAR(20) NOT NULL,
  so_chiec INT UNSIGNED NOT NULL,
  gia_thue_ngay BIGINT UNSIGNED NOT NULL,
  tien_coc BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_mau_co (mau_trang_phuc_id, co),
  CONSTRAINT fk_co_mau FOREIGN KEY (mau_trang_phuc_id) REFERENCES mau_trang_phuc(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS anh_mau (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mau_trang_phuc_id BIGINT UNSIGNED NOT NULL,
  duong_dan VARCHAR(255) NOT NULL,
  mo_ta_anh VARCHAR(255) NULL,
  thu_tu INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_anh_mau FOREIGN KEY (mau_trang_phuc_id) REFERENCES mau_trang_phuc(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS phieu_thue (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  khach_hang_id BIGINT UNSIGNED NOT NULL,
  nhan_vien_giao_id BIGINT UNSIGNED NULL,
  tu_ngay DATE NOT NULL,
  den_ngay DATE NOT NULL,
  trang_thai ENUM('cho_coc','da_coc','dang_thue','da_tra','tra_tre','mat_hong','da_huy') NOT NULL DEFAULT 'cho_coc',
  giao_luc TIMESTAMP NULL,
  coc_luc TIMESTAMP NULL,
  huy_luc TIMESTAMP NULL,
  tra_luc TIMESTAMP NULL,
  tien_coc_da_nhan BIGINT UNSIGNED NOT NULL DEFAULT 0,
  tong_phi BIGINT UNSIGNED NOT NULL DEFAULT 0,
  tien_hoan_coc BIGINT UNSIGNED NOT NULL DEFAULT 0,
  tien_thu_them BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_phieu_khach FOREIGN KEY (khach_hang_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_phieu_nhan_vien FOREIGN KEY (nhan_vien_giao_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS chi_tiet_phieu (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phieu_thue_id BIGINT UNSIGNED NOT NULL,
  co_trang_phuc_id BIGINT UNSIGNED NOT NULL,
  so_luong INT UNSIGNED NOT NULL,
  gia_thue_ngay BIGINT UNSIGNED NOT NULL,
  tien_coc_moi_chiec BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_phieu_co (phieu_thue_id, co_trang_phuc_id),
  CONSTRAINT fk_ct_phieu FOREIGN KEY (phieu_thue_id) REFERENCES phieu_thue(id) ON DELETE CASCADE,
  CONSTRAINT fk_ct_co FOREIGN KEY (co_trang_phuc_id) REFERENCES co_trang_phuc(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS kiem_tra_tra_do (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chi_tiet_phieu_id BIGINT UNSIGNED NOT NULL,
  nhan_vien_id BIGINT UNSIGNED NOT NULL,
  nhan_tra_luc TIMESTAMP NOT NULL,
  tinh_trang VARCHAR(30) NOT NULL,
  so_luong INT UNSIGNED NOT NULL,
  so_ngay_tre INT UNSIGNED NOT NULL DEFAULT 0,
  phi_tre BIGINT UNSIGNED NOT NULL DEFAULT 0,
  phi_hu_hong BIGINT UNSIGNED NOT NULL DEFAULT 0,
  ghi_chu TEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_kiem_ct FOREIGN KEY (chi_tiet_phieu_id) REFERENCES chi_tiet_phieu(id) ON DELETE RESTRICT,
  CONSTRAINT fk_kiem_nv FOREIGN KEY (nhan_vien_id) REFERENCES users(id) ON DELETE RESTRICT
);

INSERT INTO danh_muc (ten, slug) VALUES
('Ao dai','ao-dai'), ('Do ky yeu','do-ky-yeu'), ('Vest','vest')
ON DUPLICATE KEY UPDATE ten=VALUES(ten);

INSERT INTO mau_trang_phuc (danh_muc_id, ten, slug, mo_ta)
SELECT d.id, 'Ao dai trang lua', 'ao-dai-trang-lua', 'Ao dai mau trang mau du lieu'
FROM danh_muc d WHERE d.slug='ao-dai'
ON DUPLICATE KEY UPDATE ten=VALUES(ten);

INSERT INTO co_trang_phuc (mau_trang_phuc_id, co, so_chiec, gia_thue_ngay, tien_coc)
SELECT m.id, 'M', 5, 150000, 250000
FROM mau_trang_phuc m WHERE m.slug='ao-dai-trang-lua'
ON DUPLICATE KEY UPDATE so_chiec=VALUES(so_chiec);
