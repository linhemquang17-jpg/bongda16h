<?php
/**
 * Quản lý Hồ Sơ & Đổi Mật Khẩu
 * Dự án: BongDa16h
 */
$pageTitle = 'Tài Khoản Của Tôi';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_deletion.php';

requireLogin();

$currentUser = getCurrentUser();
$userId = (int)$currentUser['id'];
$pdo = getDBConnection();

ensureAccountDeletionSchema($pdo);

$stmt = $pdo->prepare("SELECT u.*, r.ten_vai_tro FROM nguoi_dung u LEFT JOIN vai_tro r ON u.vai_tro_id = r.id WHERE u.id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || (isset($user['trang_thai']) && $user['trang_thai'] === 'Đã xóa')) {
    logoutUser(true);
    setFlash('warning', 'Tài khoản không tồn tại hoặc đã bị xóa.');
    header('Location: ' . BASE_URL . '/pages/dang-nhap.php');
    exit;
}

$bookingSummary = getUserBookingSummary($pdo, $userId);
$pendingDeleteRequest = null;
try {
    $reqStmt = $pdo->prepare("SELECT * FROM yeu_cau_xoa_tai_khoan WHERE nguoi_dung_id = ? AND trang_thai = 'Chờ duyệt' ORDER BY id DESC LIMIT 1");
    $reqStmt->execute([$userId]);
    $pendingDeleteRequest = $reqStmt->fetch();
} catch (Throwable $e) {}

$latestRejectedRequest = null;
if (!$pendingDeleteRequest) {
    try {
        $rejStmt = $pdo->prepare("SELECT * FROM yeu_cau_xoa_tai_khoan WHERE nguoi_dung_id = ? AND trang_thai = 'Đã từ chối' ORDER BY id DESC LIMIT 1");
        $rejStmt->execute([$userId]);
        $latestRejectedRequest = $rejStmt->fetch();
    } catch (Throwable $e) {}
}

$isCustomerAccount = ((int)($user['vai_tro_id'] ?? 0) === 3);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-hero-bar">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Hồ sơ cá nhân</li>
            </ol>
        </nav>
        <h2 class="fw-bold text-white mb-1"><i class="bi bi-person-badge-fill text-success me-2"></i>Tài Khoản &amp; Cài Đặt Cá Nhân</h2>
        <p class="text-light text-opacity-75 small mb-0">Cập nhật thông tin liên hệ, bảo mật mật khẩu và quản lý quyền riêng tư tài khoản BongDa16h</p>
    </div>
</section>

<div class="container pb-5">

    <div class="row g-4">
        <!-- CỘT THÔNG TIN TỔNG QUAN -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center mb-4">
                <div class="mx-auto mb-3" style="width: 80px; height: 80px; background: #e0f2fe; color: #0284c7; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.5rem;">
                    <i class="bi bi-person-fill"></i>
                </div>
                <h4 class="fw-bold text-navy mb-1"><?php echo e($user['ho_ten']); ?></h4>
                <p class="text-muted small mb-2"><i class="bi bi-telephone me-1"></i> <?php echo e($user['so_dien_thoai']); ?></p>
                <div>
                    <span class="badge bg-success-subtle text-success border border-success px-3 py-1 rounded-pill">
                        <?php echo e($user['ten_vai_tro'] ?? 'Khách hàng'); ?>
                    </span>
                </div>
                <hr class="my-3">
                <div class="text-start small text-muted">
                    <div class="mb-2"><i class="bi bi-envelope me-2"></i> <?php echo e($user['email'] ?? 'Chưa cập nhật email'); ?></div>
                    <div><i class="bi bi-calendar-event me-2"></i> Tham gia: <?php echo formatDate($user['created_at']); ?></div>
                </div>
            </div>

            <div class="list-group rounded-4 shadow-sm border-0">
                <a href="<?php echo BASE_URL; ?>/pages/lich-su-dat-san.php" class="list-group-item list-group-item-action py-3">
                    <i class="bi bi-clock-history me-2 text-success"></i> Xem lịch sử đặt sân của tôi
                </a>
                <a href="#quan-ly-tai-khoan" class="list-group-item list-group-item-action py-3">
                    <i class="bi bi-gear me-2 text-secondary"></i> Cài đặt tài khoản
                </a>
                <?php if (isStaffOrAdmin()): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/index.php" class="list-group-item list-group-item-action py-3 text-primary fw-semibold">
                        <i class="bi bi-speedometer2 me-2"></i> Quản trị hệ thống
                    </a>
                <?php elseif (isOwner()): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/doanh-thu-chu-san.php" class="list-group-item list-group-item-action py-3 text-success fw-semibold">
                        <i class="bi bi-graph-up-arrow me-2"></i> Doanh thu sân của tôi
                    </a>
                <?php endif; ?>
                <a href="<?php echo BASE_URL; ?>/pages/dang-xuat.php" class="list-group-item list-group-item-action py-3 text-danger">
                    <i class="bi bi-box-arrow-right me-2"></i> Đăng xuất
                </a>
            </div>
        </div>

        <!-- CỘT FORM CẬP NHẬT -->
        <div class="col-lg-8">
            <!-- Form cập nhật thông tin cá nhân -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h5 class="fw-bold text-navy mb-3"><i class="bi bi-person-gear text-success me-2"></i> Cập Nhật Thông Tin Cá Nhân</h5>
                <form action="<?php echo BASE_URL; ?>/actions/process_profile.php" method="POST">
                    <?php echo getCsrfField(); ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Số điện thoại (định danh duy nhất)</label>
                            <input type="text" class="form-control" value="<?php echo e($user['so_dien_thoai']); ?>" disabled>
                            <small class="text-muted">Số điện thoại không thể thay đổi</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Vai trò tài khoản</label>
                            <input type="text" class="form-control" value="<?php echo e($user['ten_vai_tro']); ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label for="ho_ten" class="form-label small fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" name="ho_ten" id="ho_ten" class="form-control" value="<?php echo e($user['ho_ten']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-semibold">Địa chỉ Email</label>
                            <input type="email" name="email" id="email" class="form-control" value="<?php echo e($user['email'] ?? ''); ?>" placeholder="name@example.com">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary-pitch px-4">
                        <i class="bi bi-check2 me-1"></i> Lưu thay đổi
                    </button>
                </form>
            </div>

            <!-- Form đổi mật khẩu -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h5 class="fw-bold text-navy mb-3"><i class="bi bi-key text-warning me-2"></i> Đổi Mật Khẩu</h5>
                <form action="<?php echo BASE_URL; ?>/actions/process_profile.php" method="POST">
                    <?php echo getCsrfField(); ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label for="mat_khau_hien_tai" class="form-label small fw-semibold">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                        <input type="password" name="mat_khau_hien_tai" id="mat_khau_hien_tai" class="form-control" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="mat_khau_moi" class="form-label small fw-semibold">Mật khẩu mới <span class="text-danger">*</span></label>
                            <input type="password" name="mat_khau_moi" id="mat_khau_moi" class="form-control" minlength="6" required>
                        </div>
                        <div class="col-md-6">
                            <label for="xac_nhan_mat_khau" class="form-label small fw-semibold">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                            <input type="password" name="xac_nhan_mat_khau" id="xac_nhan_mat_khau" class="form-control" minlength="6" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-outline-pitch px-4">
                        <i class="bi bi-lock me-1"></i> Cập nhật mật khẩu
                    </button>
                </form>
            </div>

            <!-- Cài đặt & Quản lý tài khoản / Xóa tài khoản -->
            <div class="card border-danger border-opacity-25 shadow-sm rounded-4 p-4" id="quan-ly-tai-khoan">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h5 class="fw-bold text-danger mb-0">
                        <i class="bi bi-gear-fill me-2"></i> Cài Đặt & Quản Lý Tài Khoản
                    </h5>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">
                        Vùng thao tác nhạy cảm
                    </span>
                </div>

                <?php if (!$isCustomerAccount): ?>
                    <div class="alert alert-info border-0 mb-0 small">
                        <i class="bi bi-shield-lock-fill me-2"></i>
                        Tài khoản <strong><?php echo e($user['ten_vai_tro'] ?? 'Quản trị / Nhân viên'); ?></strong> được bảo vệ để đảm bảo an toàn vận hành hệ thống, không thể tự xóa trực tiếp tại đây.
                    </div>
                <?php else: ?>
                    <?php if ($pendingDeleteRequest): ?>
                        <div class="alert alert-warning border border-warning rounded-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div>
                                    <h6 class="fw-bold mb-1">
                                        <i class="bi bi-hourglass-split me-1"></i> Yêu cầu xóa tài khoản đang chờ duyệt
                                    </h6>
                                    <div class="small mb-1">
                                        <strong>Thời điểm gửi:</strong> <?php echo formatDateTime($pendingDeleteRequest['created_at']); ?>
                                        &nbsp;|&nbsp;
                                        <strong>Trạng thái:</strong> <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                    </div>
                                    <?php if (!empty($pendingDeleteRequest['ghi_chu_xu_ly'])): ?>
                                        <p class="small mb-0 text-dark"><?php echo e($pendingDeleteRequest['ghi_chu_xu_ly']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <form action="<?php echo BASE_URL; ?>/actions/process_delete_account.php" method="POST" onsubmit="return confirm('Bạn muốn hủy yêu cầu xóa tài khoản này?');">
                                    <?php echo getCsrfField(); ?>
                                    <input type="hidden" name="action" value="cancel_delete_request">
                                    <button type="submit" class="btn btn-sm btn-outline-dark">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Hủy yêu cầu xóa
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php elseif ($latestRejectedRequest): ?>
                        <div class="alert alert-secondary border-0 small mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Yêu cầu xóa gần nhất lúc <?php echo formatDateTime($latestRejectedRequest['created_at']); ?> đã đóng:
                            <strong><?php echo e($latestRejectedRequest['ghi_chu_xu_ly'] ?? 'Đã từ chối / Đã hủy'); ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if ($bookingSummary['active_count'] > 0): ?>
                        <div class="alert alert-warning border-0 bg-warning-subtle rounded-3 mb-3 small">
                            <div class="fw-bold text-dark mb-1">
                                <i class="bi bi-calendar-exclamation me-1"></i>
                                Tài khoản hiện có <?php echo (int)$bookingSummary['active_count']; ?> đơn đặt sân đang chờ xác nhận hoặc sắp / đang diễn ra:
                            </div>
                            <ul class="mb-2 ps-3">
                                <?php foreach (array_slice($bookingSummary['active_bookings'], 0, 5) as $ab): ?>
                                    <li>
                                        <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-don.php?id=<?php echo (int)$ab['id']; ?>" class="fw-semibold text-decoration-none">
                                            #BD16H<?php echo (int)$ab['id']; ?>
                                        </a>
                                        - <?php echo e($ab['ten_san'] ?? 'Sân bóng'); ?>
                                        (<?php echo formatDate($ab['ngay_dat']); ?>, <?php echo substr($ab['gio_bat_dau'], 0, 5); ?> - <?php echo substr($ab['gio_ket_thuc'], 0, 5); ?>)
                                        - <strong><?php echo e($ab['trang_thai_dat']); ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="<?php echo BASE_URL; ?>/pages/lich-su-dat-san.php" class="btn btn-sm btn-outline-dark">
                                <i class="bi bi-clock-history me-1"></i> Kiểm tra / Hủy đơn chờ xác nhận
                            </a>
                        </div>
                    <?php endif; ?>

                    <p class="text-muted small mb-3">
                        Khi xóa tài khoản, bạn sẽ không thể đăng nhập lại vào hệ thống BongDa16h:
                    </p>
                    <ul class="text-muted small mb-4 ps-3">
                        <li>Nếu tài khoản chưa có lịch sử đặt sân, thông tin tài khoản sẽ được xóa khỏi hệ thống.</li>
                        <li>Nếu tài khoản đã có đơn đặt sân hoặc giao dịch thanh toán, thông tin cá nhân (họ tên, SĐT, email) sẽ được <strong>ẩn danh hóa</strong> và lịch sử giao dịch được giữ lại để phục vụ đối soát.</li>
                    </ul>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-3 border-top">
                        <div class="small text-muted">
                            <i class="bi bi-exclamation-circle text-danger me-1"></i>
                            Thao tác yêu cầu xác minh bằng mật khẩu hiện tại.
                        </div>
                        <?php if ($pendingDeleteRequest): ?>
                            <button type="button" class="btn btn-danger px-4" disabled>
                                <i class="bi bi-trash3 me-1"></i> Xóa tài khoản (Đang chờ duyệt)
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-danger px-4" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                                <i class="bi bi-trash3 me-1"></i> Xóa tài khoản
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($isCustomerAccount && !$pendingDeleteRequest): ?>
<!-- MODAL XÁC NHẬN XÓA TÀI KHOẢN -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <form action="<?php echo BASE_URL; ?>/actions/process_delete_account.php" method="POST" autocomplete="off">
                <?php echo getCsrfField(); ?>
                <input type="hidden" name="action" value="delete_account">

                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="deleteAccountModalLabel">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Xác Nhận Xóa Tài Khoản
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="alert alert-danger border-0 bg-danger-subtle text-danger-emphasis small mb-3">
                        <i class="bi bi-shield-exclamation me-1 fs-6 align-middle"></i>
                        <strong>Cảnh báo:</strong> Bạn có chắc chắn muốn xóa tài khoản? Thao tác này có thể khiến bạn mất quyền truy cập vào tài khoản và dữ liệu cá nhân liên quan.
                    </div>

                    <?php if ($bookingSummary['active_count'] > 0): ?>
                        <div class="alert alert-warning border-0 small mb-3">
                            <strong>Lưu ý quan trọng:</strong> Tài khoản của bạn đang có <strong><?php echo (int)$bookingSummary['active_count']; ?></strong> đơn đặt sân chờ xác nhận hoặc đang / sắp diễn ra. Khi bấm xác nhận, yêu cầu sẽ được gửi tới <strong>Quản trị viên duyệt</strong> (hoặc bạn có thể bấm Hủy để hủy đơn chờ xác nhận trước khi xóa ngay).
                        </div>
                    <?php elseif ($bookingSummary['total_bookings'] > 0): ?>
                        <div class="alert alert-light border small text-muted mb-3">
                            Tài khoản có <strong><?php echo (int)$bookingSummary['total_bookings']; ?></strong> đơn đặt sân lịch sử. Dữ liệu cá nhân sẽ được ẩn danh hóa và hóa đơn đối soát vẫn được bảo toàn theo quy định.
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="ly_do_xoa" class="form-label small fw-semibold">Lý do xóa tài khoản <span class="text-muted fw-normal">(không bắt buộc)</span></label>
                        <textarea name="ly_do" id="ly_do_xoa" class="form-control form-control-sm" rows="2" maxlength="500" placeholder="Chia sẻ lý do giúp BongDa16h cải thiện dịch vụ..."></textarea>
                    </div>

                    <div class="mb-1">
                        <label for="delete_mat_khau_hien_tai" class="form-label small fw-semibold">
                            Nhập mật khẩu hiện tại để xác minh <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                            <input type="password" name="mat_khau_hien_tai" id="delete_mat_khau_hien_tai" class="form-control" placeholder="Nhập mật khẩu hiện tại..." autocomplete="off" required>
                            <button class="btn btn-outline-secondary" type="button" id="toggleDeletePassBtn" aria-label="Hiện/ẩn mật khẩu">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light border-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger px-4 fw-semibold">
                        <i class="bi bi-trash3 me-1"></i> Xác nhận xóa tài khoản
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('toggleDeletePassBtn');
    const passInput = document.getElementById('delete_mat_khau_hien_tai');
    if (toggleBtn && passInput) {
        toggleBtn.addEventListener('click', function () {
            const isHidden = passInput.type === 'password';
            passInput.type = isHidden ? 'text' : 'password';
            this.innerHTML = isHidden ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });
    }

    const modalEl = document.getElementById('deleteAccountModal');
    if (modalEl && passInput) {
        modalEl.addEventListener('shown.bs.modal', function () {
            passInput.value = '';
            passInput.focus();
        });
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

