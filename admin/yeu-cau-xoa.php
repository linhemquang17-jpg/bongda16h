<?php
/**
 * Quản Lý Yêu Cầu & Nhật Ký Xóa Tài Khoản - Admin
 * Dự án: BongDa16h
 */
$pageTitle = 'Yêu Cầu Xóa Tài Khoản';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_deletion.php';
require_once __DIR__ . '/auth_check.php';

// Chỉ Quản trị viên cấp cao (Admin) mới được phép truy cập
requireAdmin();

$pdo = getDBConnection();
$currentUser = getCurrentUser();
$adminId = (int)$currentUser['id'];

ensureAccountDeletionSchema($pdo);

// Xử lý Duyệt / Từ chối yêu cầu xóa tài khoản
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn!');
        header('Location: ' . BASE_URL . '/admin/yeu-cau-xoa.php');
        exit;
    }

    $action = sanitize($_POST['action'] ?? '');
    $requestId = (int)($_POST['request_id'] ?? 0);
    $adminNote = sanitize($_POST['ghi_chu_xu_ly'] ?? '');

    if ($requestId <= 0) {
        setFlash('danger', 'Mã yêu cầu không hợp lệ!');
        header('Location: ' . BASE_URL . '/admin/yeu-cau-xoa.php');
        exit;
    }

    try {
        $reqStmt = $pdo->prepare("SELECT * FROM yeu_cau_xoa_tai_khoan WHERE id = ? LIMIT 1");
        $reqStmt->execute([$requestId]);
        $reqRow = $reqStmt->fetch();

        if (!$reqRow || $reqRow['trang_thai'] !== 'Chờ duyệt') {
            setFlash('warning', 'Yêu cầu này không tồn tại hoặc đã được xử lý trước đó!');
            header('Location: ' . BASE_URL . '/admin/yeu-cau-xoa.php');
            exit;
        }

        $targetUserId = (int)($reqRow['nguoi_dung_id'] ?? $reqRow['user_id_goc'] ?? 0);
        $uStmt = $pdo->prepare("SELECT * FROM nguoi_dung WHERE id = ? LIMIT 1");
        $uStmt->execute([$targetUserId]);
        $targetUser = $uStmt->fetch();

        if ($action === 'approve_request') {
            if (!$targetUser) {
                setFlash('warning', 'Tài khoản liên quan không còn tồn tại trong cơ sở dữ liệu.');
                header('Location: ' . BASE_URL . '/admin/yeu-cau-xoa.php');
                exit;
            }

            // BẢO VỆ TUYỆT ĐỐI: Không bao giờ cho phép xóa tài khoản Quản trị viên qua chức năng này
            if ((int)$targetUser['vai_tro_id'] === 1 || (int)$targetUser['id'] === $adminId) {
                setFlash('danger', 'Cảnh báo bảo mật: Không cho phép xóa tài khoản Quản trị viên hệ thống thông qua chức năng này!');
                header('Location: ' . BASE_URL . '/admin/yeu-cau-xoa.php');
                exit;
            }

            $bookingSummary = getUserBookingSummary($pdo, (int)$targetUser['id']);
            $allowActive = !empty($_POST['confirm_active_override']);

            if ($bookingSummary['active_count'] > 0 && !$allowActive) {
                setFlash('warning', "Tài khoản vẫn còn {$bookingSummary['active_count']} đơn đặt sân đang chờ hoặc đang diễn ra. Vui lòng tích xác nhận đã kiểm tra đơn hàng trong hộp thoại duyệt.");
                header('Location: ' . BASE_URL . '/admin/yeu-cau-xoa.php');
                exit;
            }

            $result = executeAccountDeletionOrAnonymization($pdo, $targetUser, [
                'ly_do'             => $reqRow['ly_do'] ?? '',
                'initiated_by'      => 'admin',
                'admin_id'          => $adminId,
                'request_id'        => $requestId,
                'ghi_chu'           => $adminNote !== '' ? $adminNote : 'Admin đã duyệt xử lý yêu cầu',
                'allow_with_active' => true
            ]);

            if (!empty($result['success'])) {
                $modeText = $result['mode'] === 'ANONYMIZED'
                    ? 'Đã duyệt ẩn danh hóa thông tin khách hàng và bảo toàn toàn bộ dữ liệu đặt sân / thanh toán.'
                    : 'Đã duyệt và xóa vĩnh viễn tài khoản khỏi hệ thống.';
                setFlash('success', "Xử lý yêu cầu #YC{$requestId} thành công! {$modeText}");
            } else {
                setFlash('danger', $result['message'] ?? 'Không thể xử lý yêu cầu!');
            }
        } elseif ($action === 'reject_request') {
            $pdo->beginTransaction();
            $nowStr = date('Y-m-d H:i:s');
            $finalNote = $adminNote !== '' ? $adminNote : 'Quản trị viên từ chối yêu cầu xóa tài khoản.';

            $pdo->prepare("
                UPDATE yeu_cau_xoa_tai_khoan
                SET trang_thai = 'Đã từ chối',
                    ghi_chu_xu_ly = ?,
                    nguoi_xu_ly_id = ?,
                    processed_at = ?
                WHERE id = ? AND trang_thai = 'Chờ duyệt'
            ")->execute([$finalNote, $adminId, $nowStr, $requestId]);

            if ($targetUser && (int)$targetUser['vai_tro_id'] !== 1 && ($targetUser['trang_thai'] ?? '') === 'Chờ xóa') {
                $pdo->prepare("UPDATE nguoi_dung SET trang_thai = 'Hoạt động' WHERE id = ? AND vai_tro_id != 1")
                    ->execute([(int)$targetUser['id']]);
            }

            $pdo->commit();
            setFlash('info', "Đã từ chối yêu cầu #YC{$requestId} và khôi phục trạng thái hoạt động cho tài khoản.");
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Lỗi xử lý yêu cầu: ' . $e->getMessage());
    }

    header('Location: ' . BASE_URL . '/admin/yeu-cau-xoa.php');
    exit;
}

// Lọc & thống kê
$statusFilter = sanitize($_GET['status'] ?? '');
$stats = ['total' => 0, 'pending' => 0, 'completed' => 0, 'rejected' => 0];
$requests = [];

try {
    $stats['total']     = (int)$pdo->query("SELECT COUNT(*) FROM yeu_cau_xoa_tai_khoan")->fetchColumn();
    $stats['pending']   = (int)$pdo->query("SELECT COUNT(*) FROM yeu_cau_xoa_tai_khoan WHERE trang_thai = 'Chờ duyệt'")->fetchColumn();
    $stats['completed'] = (int)$pdo->query("SELECT COUNT(*) FROM yeu_cau_xoa_tai_khoan WHERE trang_thai = 'Đã hoàn thành'")->fetchColumn();
    $stats['rejected']  = (int)$pdo->query("SELECT COUNT(*) FROM yeu_cau_xoa_tai_khoan WHERE trang_thai = 'Đã từ chối'")->fetchColumn();

    $sql = "
        SELECT r.*,
               u.ho_ten AS user_name, u.so_dien_thoai AS user_phone, u.email AS user_email, u.vai_tro_id AS user_role_id, u.trang_thai AS user_status,
               vt.ten_vai_tro AS user_role_name,
               adm.ho_ten AS admin_name
        FROM yeu_cau_xoa_tai_khoan r
        LEFT JOIN nguoi_dung u ON r.nguoi_dung_id = u.id
        LEFT JOIN vai_tro vt ON u.vai_tro_id = vt.id
        LEFT JOIN nguoi_dung adm ON r.nguoi_xu_ly_id = adm.id
        WHERE 1=1
    ";
    $params = [];
    if (!empty($statusFilter) && in_array($statusFilter, ['Chờ duyệt', 'Đã hoàn thành', 'Đã từ chối'], true)) {
        $sql .= " AND r.trang_thai = ?";
        $params[] = $statusFilter;
    }
    $sql .= " ORDER BY (r.trang_thai = 'Chờ duyệt') DESC, r.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $requests = $stmt->fetchAll();

    // Bổ sung số đơn hoạt động hiện tại cho từng yêu cầu Chờ duyệt
    foreach ($requests as &$reqItem) {
        $reqItem['live_active_bookings'] = 0;
        $reqItem['live_active_list'] = [];
        if ($reqItem['trang_thai'] === 'Chờ duyệt' && !empty($reqItem['nguoi_dung_id'])) {
            $sum = getUserBookingSummary($pdo, (int)$reqItem['nguoi_dung_id']);
            $reqItem['live_active_bookings'] = $sum['active_count'];
            $reqItem['live_active_list'] = $sum['active_bookings'];
        }
    }
    unset($reqItem);
} catch (Throwable $e) {
    setFlash('warning', 'Cảnh báo tải danh sách yêu cầu: ' . $e->getMessage());
}

require_once __DIR__ . '/header.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-navy mb-1">Yêu Cầu & Nhật Ký Xóa Tài Khoản</h3>
        <p class="text-muted mb-0">Theo dõi thời điểm yêu cầu, trạng thái xử lý và duyệt đóng tài khoản có đơn đặt sân liên quan</p>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>/admin/nguoi-dung.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-people me-1"></i> Danh sách người dùng
        </a>
    </div>
</div>

<!-- STAT CARDS -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-journal-text"></i></div>
            <div>
                <div class="stat-value"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Tổng lượt yêu cầu</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stat-value text-warning"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">Đang chờ Admin duyệt</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-check2-circle"></i></div>
            <div>
                <div class="stat-value text-success"><?php echo $stats['completed']; ?></div>
                <div class="stat-label">Đã xóa / ẩn danh</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="stat-icon purple"><i class="bi bi-x-circle"></i></div>
            <div>
                <div class="stat-value text-secondary"><?php echo $stats['rejected']; ?></div>
                <div class="stat-label">Đã từ chối / Đã hủy</div>
            </div>
        </div>
    </div>
</div>

<!-- BỘ LỌC TRẠNG THÁI -->
<div class="admin-card mb-4">
    <div class="admin-card-body py-3 d-flex flex-wrap gap-2">
        <a href="<?php echo BASE_URL; ?>/admin/yeu-cau-xoa.php" class="btn btn-sm <?php echo empty($statusFilter) ? 'btn-primary' : 'btn-outline-secondary'; ?> rounded-pill px-3">
            Tất cả (<?php echo $stats['total']; ?>)
        </a>
        <a href="<?php echo BASE_URL; ?>/admin/yeu-cau-xoa.php?status=Chờ duyệt" class="btn btn-sm <?php echo $statusFilter === 'Chờ duyệt' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark'; ?> rounded-pill px-3">
            Chờ duyệt (<?php echo $stats['pending']; ?>)
        </a>
        <a href="<?php echo BASE_URL; ?>/admin/yeu-cau-xoa.php?status=Đã hoàn thành" class="btn btn-sm <?php echo $statusFilter === 'Đã hoàn thành' ? 'btn-success' : 'btn-outline-success'; ?> rounded-pill px-3">
            Đã hoàn thành (<?php echo $stats['completed']; ?>)
        </a>
        <a href="<?php echo BASE_URL; ?>/admin/yeu-cau-xoa.php?status=Đã từ chối" class="btn btn-sm <?php echo $statusFilter === 'Đã từ chối' ? 'btn-secondary' : 'btn-outline-secondary'; ?> rounded-pill px-3">
            Đã từ chối / Đã hủy (<?php echo $stats['rejected']; ?>)
        </a>
    </div>
</div>

<!-- BẢNG DANH SÁCH YÊU CẦU -->
<div class="admin-card">
    <div class="admin-card-header">
        <span>Danh sách yêu cầu & nhật ký xử lý (<?php echo count($requests); ?> bản ghi)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>Mã YC</th>
                    <th>Tài khoản</th>
                    <th>Đơn đặt sân</th>
                    <th>Hình thức & Lý do</th>
                    <th>Thời điểm yêu cầu</th>
                    <th>Trạng thái xử lý</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            Chưa có yêu cầu xóa tài khoản nào.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $req): ?>
                        <?php
                            $isTargetAdmin = ((int)($req['user_role_id'] ?? 0) === 1);
                            $isPending = ($req['trang_thai'] === 'Chờ duyệt');
                        ?>
                        <tr>
                            <td>
                                <strong>#YC<?php echo (int)$req['id']; ?></strong>
                                <small class="text-muted d-block">UID #<?php echo (int)$req['user_id_goc']; ?></small>
                            </td>
                            <td>
                                <?php if (!empty($req['user_name']) && ($req['user_status'] ?? '') !== 'Đã xóa'): ?>
                                    <div class="fw-bold text-navy"><?php echo e($req['user_name']); ?></div>
                                    <small class="text-muted d-block">
                                        <i class="bi bi-telephone me-1"></i><?php echo e($req['user_phone']); ?>
                                    </small>
                                    <?php if (!empty($req['user_email'])): ?>
                                        <small class="text-muted d-block"><?php echo e($req['user_email']); ?></small>
                                    <?php endif; ?>
                                    <span class="badge <?php echo $isTargetAdmin ? 'bg-danger' : 'bg-success-subtle text-success'; ?> mt-1">
                                        <?php echo e($req['user_role_name'] ?? 'Khách hàng'); ?>
                                    </span>
                                <?php else: ?>
                                    <div class="fw-semibold text-muted fst-italic">
                                        <?php echo e($req['thong_tin_an_danh'] ?: ('Tài khoản đã ẩn danh #' . (int)$req['user_id_goc'])); ?>
                                    </div>
                                    <small class="text-muted">Thông tin cá nhân đã được bảo mật / xóa</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    Tổng: <?php echo (int)$req['so_don_dat_san']; ?> đơn
                                </span>
                                <?php if ($isPending && $req['live_active_bookings'] > 0): ?>
                                    <div class="mt-1">
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                            Còn <?php echo (int)$req['live_active_bookings']; ?> đơn hoạt động
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="max-width: 240px;">
                                <?php
                                    $typeBadgeCls = 'bg-info-subtle text-dark';
                                    if ($req['hinh_thuc'] === 'Chờ Admin duyệt') $typeBadgeCls = 'bg-warning-subtle text-dark border border-warning';
                                    elseif ($req['hinh_thuc'] === 'Admin xóa trực tiếp') $typeBadgeCls = 'bg-danger-subtle text-danger border border-danger';
                                ?>
                                <span class="badge <?php echo $typeBadgeCls; ?> mb-1">
                                    <?php echo e($req['hinh_thuc']); ?>
                                </span>
                                <div class="small text-muted">
                                    <?php echo !empty($req['ly_do']) ? e($req['ly_do']) : '<span class="fst-italic">Không ghi lý do</span>'; ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?php echo formatDateTime($req['created_at']); ?></div>
                            </td>
                            <td style="max-width: 260px;">
                                <?php if ($req['trang_thai'] === 'Chờ duyệt'): ?>
                                    <span class="badge bg-warning text-dark mb-1"><i class="bi bi-clock me-1"></i>Chờ duyệt</span>
                                <?php elseif ($req['trang_thai'] === 'Đã hoàn thành'): ?>
                                    <span class="badge bg-success mb-1"><i class="bi bi-check-circle me-1"></i>Đã hoàn thành</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary mb-1"><i class="bi bi-x-circle me-1"></i>Đã từ chối</span>
                                <?php endif; ?>

                                <?php if (!empty($req['processed_at'])): ?>
                                    <small class="text-muted d-block">Xử lý: <?php echo formatDateTime($req['processed_at']); ?></small>
                                <?php endif; ?>
                                <?php if (!empty($req['admin_name'])): ?>
                                    <small class="text-primary d-block">Bởi: <?php echo e($req['admin_name']); ?></small>
                                <?php endif; ?>
                                <?php if (!empty($req['ghi_chu_xu_ly'])): ?>
                                    <small class="text-muted d-block"><?php echo e($req['ghi_chu_xu_ly']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($isPending): ?>
                                    <?php if ($isTargetAdmin): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger">
                                            <i class="bi bi-shield-lock me-1"></i>Admin được bảo vệ
                                        </span>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger me-1"
                                                data-bs-toggle="modal" data-bs-target="#approveDeleteModal<?php echo (int)$req['id']; ?>">
                                            <i class="bi bi-check2 me-1"></i> Duyệt xóa
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                                data-bs-toggle="modal" data-bs-target="#rejectDeleteModal<?php echo (int)$req['id']; ?>">
                                            <i class="bi bi-x me-1"></i> Từ chối
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php if ($isPending && !$isTargetAdmin): ?>
                        <!-- MODAL DUYỆT XÓA -->
                        <div class="modal fade" id="approveDeleteModal<?php echo (int)$req['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <form method="POST">
                                        <?php echo getCsrfField(); ?>
                                        <input type="hidden" name="action" value="approve_request">
                                        <input type="hidden" name="request_id" value="<?php echo (int)$req['id']; ?>">

                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title fw-bold">Duyệt Yêu Cầu Xóa #YC<?php echo (int)$req['id']; ?></h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="small mb-2">
                                                Tài khoản: <strong><?php echo e($req['user_name']); ?></strong> (<?php echo e($req['user_phone']); ?>)
                                            </p>
                                            <p class="small text-muted mb-3">
                                                Hệ thống sẽ bảo toàn toàn bộ đơn đặt sân và thanh toán đối soát, đồng thời ẩn danh hóa (hoặc xóa vĩnh viễn nếu chưa từng đặt sân) tài khoản này.
                                            </p>

                                            <?php if ($req['live_active_bookings'] > 0): ?>
                                                <div class="alert alert-warning small">
                                                    <strong>Cảnh báo:</strong> Khách hàng này vẫn còn <strong><?php echo (int)$req['live_active_bookings']; ?></strong> đơn đặt sân đang chờ hoặc sắp/đang diễn ra:
                                                    <ul class="mb-2 mt-1 ps-3">
                                                        <?php foreach ($req['live_active_list'] as $ab): ?>
                                                            <li>#BD16H<?php echo (int)$ab['id']; ?> - <?php echo formatDate($ab['ngay_dat']); ?> (<?php echo e($ab['trang_thai_dat']); ?>)</li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="confirm_active_override" value="1" id="chkActive<?php echo (int)$req['id']; ?>" required>
                                                        <label class="form-check-label fw-semibold" for="chkActive<?php echo (int)$req['id']; ?>">
                                                            Tôi đã kiểm tra và vẫn xác nhận duyệt ẩn danh tài khoản này.
                                                        </label>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <div class="mb-2">
                                                <label class="form-label small fw-semibold">Ghi chú xử lý</label>
                                                <textarea name="ghi_chu_xu_ly" class="form-control form-control-sm" rows="2" placeholder="Nhập ghi chú xử lý của Admin..."></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                                            <button type="submit" class="btn btn-danger btn-sm fw-semibold">Xác nhận duyệt xóa</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- MODAL TỪ CHỐI -->
                        <div class="modal fade" id="rejectDeleteModal<?php echo (int)$req['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <form method="POST">
                                        <?php echo getCsrfField(); ?>
                                        <input type="hidden" name="action" value="reject_request">
                                        <input type="hidden" name="request_id" value="<?php echo (int)$req['id']; ?>">

                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Từ Chối Yêu Cầu #YC<?php echo (int)$req['id']; ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="small text-muted">Tài khoản <strong><?php echo e($req['user_name']); ?></strong> sẽ được khôi phục về trạng thái Hoạt động bình thường.</p>
                                            <div class="mb-2">
                                                <label class="form-label small fw-semibold">Lý do từ chối</label>
                                                <textarea name="ghi_chu_xu_ly" class="form-control form-control-sm" rows="2" placeholder="Ví dụ: Khách hàng cần hoàn tất hoặc hủy đơn đặt sân #BD16H... trước khi đóng tài khoản." required></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                                            <button type="submit" class="btn btn-primary btn-sm">Xác nhận từ chối</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

