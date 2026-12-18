<?php
/**
 * Trang Đăng Ký Tài Khoản Khách Hàng
 * Dự án: BongDa16h
 */
$pageTitle = 'Đăng Ký Tài Khoản';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-xl-9 col-lg-10">
            <div class="auth-shell row g-0">
                <div class="col-md-5 auth-visual-panel d-none d-md-flex">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-4">
                            <span class="brand-icon"><i class="bi bi-dribbble"></i></span>
                            <span class="fs-4 fw-bold text-white font-display">BongDa<span class="text-success">16h</span></span>
                        </div>
                        <h3 class="fw-bold text-white mb-3">Tham gia cộng đồng sân cỏ BongDa16h</h3>
                        <p class="text-light text-opacity-75 small" style="line-height: 1.7;">
                            Chỉ mất 30 giây tạo tài khoản để đặt sân trực tuyến, lưu lịch sử trận đấu, chọn nhanh dịch vụ và đăng tin tìm đối giao lưu.
                        </p>
                    </div>
                    <div class="small text-light text-opacity-75 pt-4 border-top border-white border-opacity-10">
                        <div class="mb-2"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Đặt sân không cần gọi điện chờ đợi</div>
                        <div class="mb-2"><i class="bi bi-shield-check text-success me-2"></i>Bảo mật mật khẩu chuẩn mã hóa hiện đại</div>
                        <div><i class="bi bi-people-fill text-info me-2"></i>Kết nối hàng chục đội bóng phong trào</div>
                    </div>
                </div>

                <div class="col-md-7 p-4 p-md-5 bg-white">
                    <div class="mb-4">
                        <span class="section-badge mb-2"><i class="bi bi-person-plus"></i> Thành viên mới</span>
                        <h3 class="fw-bold text-navy mb-1">Tạo Tài Khoản Mới</h3>
                        <p class="text-muted small mb-0">Điền thông tin cá nhân để bắt đầu đặt sân ngay hôm nay</p>
                    </div>

                    <form action="<?php echo BASE_URL; ?>/actions/process_register.php" method="POST">
                        <?php echo getCsrfField(); ?>

                        <div class="mb-3">
                            <label for="ho_ten" class="form-label fw-semibold small">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" name="ho_ten" id="ho_ten" class="form-control py-2" placeholder="Ví dụ: Nguyễn Văn An" required autofocus>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="so_dien_thoai" class="form-label fw-semibold small">Số điện thoại <span class="text-danger">*</span></label>
                                <input type="tel" name="so_dien_thoai" id="so_dien_thoai" class="form-control py-2" placeholder="Ví dụ: 0912345678" pattern="[0-9]{10}" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label fw-semibold small">Email (tùy chọn)</label>
                                <input type="email" name="email" id="email" class="form-control py-2" placeholder="name@example.com">
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="mat_khau" class="form-label fw-semibold small">Mật khẩu <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="mat_khau" id="mat_khau" class="form-control py-2 border-end-0" placeholder="Tối thiểu 6 ký tự" minlength="6" required>
                                    <button type="button" class="btn btn-light border border-start-0 toggle-password-btn" data-target="mat_khau" aria-label="Hiện/ẩn mật khẩu">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="mat_khau_xac_nhan" class="form-label fw-semibold small">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" name="mat_khau_xac_nhan" id="mat_khau_xac_nhan" class="form-control py-2 border-end-0" placeholder="Nhập lại mật khẩu" minlength="6" required>
                                    <button type="button" class="btn btn-light border border-start-0 toggle-password-btn" data-target="mat_khau_xac_nhan" aria-label="Hiện/ẩn mật khẩu">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-pitch w-100 py-2 fs-6 mb-3">
                            <i class="bi bi-person-plus me-1"></i> Đăng ký tài khoản
                        </button>

                        <div class="text-center pt-2 border-top">
                            <span class="text-muted small">Đã có tài khoản? </span>
                            <a href="<?php echo BASE_URL; ?>/pages/dang-nhap.php" class="fw-bold text-success text-decoration-none">Đăng nhập tại đây</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

