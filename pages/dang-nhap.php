<?php
/**
 * Trang Đăng Nhập
 * Dự án: BongDa16h
 */
$pageTitle = 'Đăng Nhập';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Nếu đã đăng nhập, chuyển hướng phù hợp
if (isLoggedIn()) {
    if (isStaffOrAdmin()) {
        header('Location: ' . BASE_URL . '/admin/index.php');
    } elseif (isOwner()) {
        header('Location: ' . BASE_URL . '/admin/doanh-thu-chu-san.php');
    } else {
        header('Location: ' . BASE_URL . '/index.php');
    }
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
                        <h3 class="fw-bold text-white mb-3">Chào mừng trở lại sân cỏ!</h3>
                        <p class="text-light text-opacity-75 small" style="line-height: 1.7;">
                            Đăng nhập để đặt sân siêu tốc, theo dõi lịch sử giao dịch minh bạch, hủy/đổi lịch linh hoạt và kết nối kèo giao lưu cùng cộng đồng.
                        </p>
                    </div>
                    <div class="small text-light text-opacity-75 pt-4 border-top border-white border-opacity-10">
                        <div class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Khóa khung giờ thực tế, chống trùng 100%</div>
                        <div class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Quản lý hóa đơn &amp; thanh toán VietQR nhanh</div>
                        <div><i class="bi bi-check-circle-fill text-success me-2"></i>Dành cho Khách hàng, Chủ sân &amp; Quản trị viên</div>
                    </div>
                </div>

                <div class="col-md-7 p-4 p-md-5 bg-white">
                    <div class="mb-4">
                        <span class="section-badge mb-2"><i class="bi bi-shield-lock"></i> Đăng nhập thành viên</span>
                        <h3 class="fw-bold text-navy mb-1">Đăng Nhập Tài Khoản</h3>
                        <p class="text-muted small mb-0">Sử dụng số điện thoại hoặc email đã đăng ký với BongDa16h</p>
                    </div>

                    <form action="<?php echo BASE_URL; ?>/actions/process_login.php" method="POST">
                        <?php echo getCsrfField(); ?>

                        <div class="mb-3">
                            <label for="identifier" class="form-label fw-semibold small">Số điện thoại hoặc Email <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-success"></i></span>
                                <input type="text" name="identifier" id="identifier" class="form-control border-start-0 py-2" placeholder="0981122334 hoặc email@example.com" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="mat_khau" class="form-label fw-semibold small">Mật khẩu <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-success"></i></span>
                                <input type="password" name="mat_khau" id="mat_khau" class="form-control border-start-0 border-end-0 py-2" placeholder="Nhập mật khẩu..." required>
                                <button type="button" class="btn btn-light border border-start-0 toggle-password-btn" data-target="mat_khau" aria-label="Hiện/ẩn mật khẩu">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-pitch w-100 py-2 fs-6 mb-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập ngay
                        </button>

                        <div class="text-center pt-2 border-top">
                            <span class="text-muted small">Chưa có tài khoản? </span>
                            <a href="<?php echo BASE_URL; ?>/pages/dang-ky.php" class="fw-bold text-success text-decoration-none">Đăng ký thành viên miễn phí</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (isset($_GET['account_deleted']) && $_GET['account_deleted'] === '1'): ?>
<script>
    try {
        localStorage.clear();
        sessionStorage.clear();
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', window.location.pathname);
        }
    } catch (e) {}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

