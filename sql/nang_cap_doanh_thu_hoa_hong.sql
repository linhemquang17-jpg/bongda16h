-- ==============================================================================
-- DỰ ÁN BONGDA16H - NÂNG CẤP DATABASE: KHU VỰC, CHỦ SÂN, DOANH THU & HOA HỒNG 2%
-- Môi trường: Hosting InfinityFree (MariaDB 10.4+) & Localhost XAMPP
-- Đặc điểm: An toàn tuyệt đối, không DROP/TRUNCATE, bảo toàn 100% dữ liệu hiện có
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

-- 1. Bổ sung vai trò Chủ sân (id = 4) nếu chưa tồn tại
INSERT IGNORE INTO `vai_tro` (`id`, `ten_vai_tro`) VALUES (4, 'Chủ sân');

-- 2. Bổ sung cột khu_vuc, tinh_thanh, chu_san_id vào bảng cum_san
ALTER TABLE `cum_san`
  ADD COLUMN IF NOT EXISTS `khu_vuc` VARCHAR(100) DEFAULT NULL AFTER `dia_chi`,
  ADD COLUMN IF NOT EXISTS `tinh_thanh` VARCHAR(100) DEFAULT NULL AFTER `khu_vuc`,
  ADD COLUMN IF NOT EXISTS `chu_san_id` INT(11) DEFAULT NULL AFTER `hinh_anh_dai_dien`;

-- 3. Bổ sung cột chu_san_id vào bảng san_bong (tùy chọn ghi đè chủ sân cho từng sân con)
ALTER TABLE `san_bong`
  ADD COLUMN IF NOT EXISTS `chu_san_id` INT(11) DEFAULT NULL AFTER `cum_san_id`;

-- 4. Bổ sung cột tien_thue_san vào bảng dat_san (tách bạch tiền thuê sân để tính hoa hồng 2%)
ALTER TABLE `dat_san`
  ADD COLUMN IF NOT EXISTS `tien_thue_san` DECIMAL(12,2) DEFAULT NULL AFTER `gio_ket_thuc`;

-- 5. Nâng cấp bảng thanh_toan lưu đầy đủ tỷ lệ hoa hồng, tiền hoa hồng, tiền chủ sân nhận & hoàn tiền
ALTER TABLE `thanh_toan`
  MODIFY COLUMN `trang_thai_thanh_toan` ENUM('Chưa thanh toán','Đã đặt cọc','Đã thanh toán đủ','Đã hoàn tiền') NOT NULL DEFAULT 'Chưa thanh toán',
  ADD COLUMN IF NOT EXISTS `tien_thue_san` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `so_tien`,
  ADD COLUMN IF NOT EXISTS `ty_le_hoa_hong` DECIMAL(5,2) NOT NULL DEFAULT 2.00 AFTER `tien_thue_san`,
  ADD COLUMN IF NOT EXISTS `so_tien_hoa_hong` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `ty_le_hoa_hong`,
  ADD COLUMN IF NOT EXISTS `tien_chu_san_nhan` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `so_tien_hoa_hong`,
  ADD COLUMN IF NOT EXISTS `hoa_hong_da_tinh` TINYINT(1) NOT NULL DEFAULT 0 AFTER `tien_chu_san_nhan`,
  ADD COLUMN IF NOT EXISTS `thoi_gian_tinh_hoa_hong` TIMESTAMP NULL DEFAULT NULL AFTER `hoa_hong_da_tinh`,
  ADD COLUMN IF NOT EXISTS `trang_thai_hoan_tien` ENUM('Không','Đã hoàn tiền') NOT NULL DEFAULT 'Không' AFTER `trang_thai_thanh_toan`,
  ADD COLUMN IF NOT EXISTS `so_tien_hoan` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `trang_thai_hoan_tien`,
  ADD COLUMN IF NOT EXISTS `ngay_hoan_tien` TIMESTAMP NULL DEFAULT NULL AFTER `so_tien_hoan`,
  ADD COLUMN IF NOT EXISTS `ly_do_hoan_tien` VARCHAR(255) DEFAULT NULL AFTER `ngay_hoan_tien`;

-- 6. Tạo bảng lịch sử giao dịch & đối soát hoa hồng (lich_su_giao_dich)
CREATE TABLE IF NOT EXISTS `lich_su_giao_dich` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `dat_san_id` INT(11) NOT NULL,
  `thanh_toan_id` INT(11) DEFAULT NULL,
  `san_bong_id` INT(11) DEFAULT NULL,
  `chu_san_id` INT(11) DEFAULT NULL,
  `loai_giao_dich` ENUM('THANH_TOAN','HOAN_TIEN','HUY_DON','DIEU_CHINH') NOT NULL DEFAULT 'THANH_TOAN',
  `tong_tien` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tien_thue_san` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `ty_le_hoa_hong` DECIMAL(5,2) NOT NULL DEFAULT 2.00,
  `so_tien_hoa_hong` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tien_chu_san_nhan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `ghi_chu` VARCHAR(255) DEFAULT NULL,
  `nguoi_thuc_hien_id` INT(11) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lsgd_dat_san` (`dat_san_id`),
  KEY `idx_lsgd_chu_san` (`chu_san_id`),
  KEY `idx_lsgd_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Bổ sung chỉ mục tăng tốc kiểm tra trùng khung giờ trên dat_san
ALTER TABLE `dat_san`
  ADD INDEX IF NOT EXISTS `idx_dat_san_slot` (`san_bong_id`, `ngay_dat`, `trang_thai_dat`, `gio_bat_dau`, `gio_ket_thuc`);

SET FOREIGN_KEY_CHECKS = 1;
