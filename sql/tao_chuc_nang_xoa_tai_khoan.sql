-- ==============================================================================
-- DỰ ÁN BONGDA16H - CẬP NHẬT DATABASE CHO CHỨC NĂNG XÓA / ẨN DANH TÀI KHOẢN
-- Môi trường: Hosting InfinityFree (MariaDB 10.4+) & Localhost XAMPP
-- Database: if0_43184594_datsan / bongda16h
-- Đặc điểm: An toàn, không xóa dữ liệu hiện có, bảo toàn lịch sử đối soát
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

-- 1. Bổ sung cột trạng thái & thời điểm xóa vào bảng nguoi_dung (nếu chưa có)
ALTER TABLE `nguoi_dung`
  ADD COLUMN IF NOT EXISTS `trang_thai` ENUM('Hoạt động', 'Chờ xóa', 'Đã xóa') NOT NULL DEFAULT 'Hoạt động' AFTER `mat_khau`,
  ADD COLUMN IF NOT EXISTS `deleted_at` TIMESTAMP NULL DEFAULT NULL AFTER `created_at`;

-- 2. Tạo bảng quản lý yêu cầu & nhật ký xóa tài khoản (yeu_cau_xoa_tai_khoan)
CREATE TABLE IF NOT EXISTS `yeu_cau_xoa_tai_khoan` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT(11) DEFAULT NULL COMMENT 'Liên kết nguoi_dung (NULL nếu đã xóa vĩnh viễn)',
  `user_id_goc` INT(11) NOT NULL COMMENT 'ID gốc của tài khoản để đối chiếu lịch sử',
  `thong_tin_an_danh` VARCHAR(150) DEFAULT NULL COMMENT 'Nhãn nhận diện ẩn danh / trạng thái tóm tắt',
  `ly_do` TEXT DEFAULT NULL COMMENT 'Lý do khách hàng cung cấp (tùy chọn)',
  `so_don_dat_san` INT(11) NOT NULL DEFAULT 0 COMMENT 'Tổng số đơn tại thời điểm yêu cầu',
  `so_don_hoat_dong` INT(11) NOT NULL DEFAULT 0 COMMENT 'Số đơn đang chờ xác nhận hoặc đang/sắp diễn ra',
  `hinh_thuc` ENUM('Tự xóa ngay', 'Chờ Admin duyệt', 'Admin xóa trực tiếp') NOT NULL DEFAULT 'Tự xóa ngay',
  `trang_thai` ENUM('Chờ duyệt', 'Đã hoàn thành', 'Đã từ chối') NOT NULL DEFAULT 'Chờ duyệt',
  `ghi_chu_xu_ly` TEXT DEFAULT NULL COMMENT 'Ghi chú xử lý từ hệ thống hoặc Admin',
  `nguoi_xu_ly_id` INT(11) DEFAULT NULL COMMENT 'ID Admin xử lý nếu qua duyệt thủ công',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Thời điểm khách hàng gửi yêu cầu',
  `processed_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Thời điểm xử lý hoàn tất',
  PRIMARY KEY (`id`),
  KEY `idx_ycx_nguoi_dung` (`nguoi_dung_id`),
  KEY `idx_ycx_trang_thai` (`trang_thai`),
  CONSTRAINT `fk_ycx_nguoi_dung` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

