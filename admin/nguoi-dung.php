<?php
/**
 * Quản Lý Người Dùng & Phân Quyền - Admin
 * Dự án: BongDa16h
 */
$pageTitle = 'Quản Lý Người Dùng & Vai Trò';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_deletion.php';
require_once __DIR__ . '/../includes/revenue_commission.php';
require_once __DIR__ . '/auth_check.php';

// Chỉ quản trị viên cấp cao nhất (vai_tro_id = 1) mới được quản lý tài khoản
requireAdmin();

$pdo = getDBConnection();
$currentUser = getCurrentUser();
ensureAccountDeletionSchema($pdo);
ensureRevenueCommissionSchema($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Yêu cầu không hợp lệ!');
        header('Location: ' . BASE_URL . '/admin/nguoi-dung.php');
        exit;
    }

    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'add') {
        $hoTen       = sanitize($_POST['ho_ten'] ?? '');
        $soDienThoai = sanitize($_POST['so_dien_thoai'] ?? '');
        $email       = sanitize($_POST['email'] ?? '');
        $matKhau     = $_POST['mat_khau'] ?? '';
        $vaiTroId    = (int)($_POST['vai_tro_id'] ?? 3);

        if (empty($hoTen) || empty($soDienThoai) || empty($matKhau)) {
            setFlash('danger', 'Vui lòng nhập đầy đủ các trường bắt buộc!');
        } elseif (!preg_match('/^(0[3|5|7|8|9])[0-9]{8}$/', $soDienThoai)) {
            setFlash('danger', 'Số điện thoại không đúng định dạng 10 chữ số!');
        } else {
            try {
                // Kiểm tra trùng SĐT
                $chk = $pdo->prepare("SELECT id FROM nguoi_dung WHERE so_dien_thoai = ?");
                $chk->execute([$soDienThoai]);
                if ($chk->fetch()) {
                    setFlash('danger', 'Số điện thoại này đã tồn tại trong hệ thống!');
                } else {
                    $hashed = password_hash($matKhau, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        INSERT INTO nguoi_dung (vai_tro_id, ho_ten, email, so_dien_thoai, mat_khau)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$vaiTroId, $hoTen, !empty($email) ? $email : null, $soDienThoai, $hashed]);
                    setFlash('success', 'Thêm tài khoản thành công!');
                }
            } catch (Exception $e) {
                setFlash('danger', 'Lỗi thêm tài khoản: ' . $e->getMessage());
            }
        }
    } elseif ($action === 'edit_role') {
        $id       = (int)($_POST['id'] ?? 0);
        $vaiTroId = (int)($_POST['vai_tro_id'] ?? 3);

        $chkUser = $pdo->prepare("SELECT id, vai_tro_id, trang_thai FROM nguoi_dung WHERE id = ? LIMIT 1");
        $chkUser->execute([$id]);
        $editTarget = $chkUser->fetch();

        if (!$editTarget || ($editTarget['trang_thai'] ?? 'Hoạt động') === 'Đã xóa') {
            setFlash('danger', 'Tài khoản không tồn tại hoặc đã bị xóa, không thể phân quyền!');
        } elseif ($id === (int)$currentUser['id'] && $vaiTroId !== 1) {
            setFlash('danger', 'Bạn không thể tự hạ quyền Quản trị viên của chính mình!');
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE nguoi_dung SET vai_tro_id = ? WHERE id = ?");
                $stmt->execute([$vaiTroId, $id]);
                setFlash('success', "Cập nhật vai trò cho người dùng #{$id} thành công!");
            } catch (Exception $e) {
                setFlash('danger', 'Lỗi cập nhật vai trò: ' . $e->getMessage());
            }
        }
    } elseif ($action === 'reset_password') {
        $id      = (int)($_POST['id'] ?? 0);
        $newPass = $_POST['mat_khau_moi'] ?? '';

        $chkUser = $pdo->prepare("SELECT id, trang_thai FROM nguoi_dung WHERE id = ? LIMIT 1");
        $chkUser->execute([$id]);
        $resetTarget = $chkUser->fetch();

        if (!$resetTarget || ($resetTarget['trang_thai'] ?? 'Hoạt động') === 'Đã xóa') {
            setFlash('danger', 'Không thể đặt lại mật khẩu cho tài khoản đã bị xóa!');
        } elseif (strlen($newPass) < 6) {
            setFlash('danger', 'Mật khẩu mới phải có ít nhất 6 ký tự!');
        } else {
            try {
                $hashed = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?");
                $stmt->execute([$hashed, $id]);
                setFlash('success', "Đổi mật khẩu tài khoản #{$id} thành công!");
            } catch (Exception $e) {
                setFlash('danger', 'Lỗi đổi mật khẩu: ' . $e->getMessage());
            }
        }
    } elseif ($action === 'delete') {
        $id            = (int)($_POST['id'] ?? 0);
        $confirmPhone  = sanitize($_POST['confirm_phone'] ?? '');
        $lyDo          = sanitize($_POST['ly_do'] ?? '');
        $allowActive   = !empty($_POST['confirm_active_override']);

        $targetStmt = $pdo->prepare("SELECT * FROM nguoi_dung WHERE id = ? LIMIT 1");
        $targetStmt->execute([$id]);
        $targetUserRow = $targetStmt->fetch();

        if ($id <= 0 || !$targetUserRow) {
            setFlash('danger', 'Không tìm thấy tài khoản cần xóa trong hệ thống (hoặc đã được xóa trước đó)!');
        } elseif ($id === (int)$currentUser['id']) {
            setFlash('danger', 'Bạn không thể tự xóa tài khoản Quản trị viên của chính mình!');
        } elseif ((int)$targetUserRow['vai_tro_id'] === 1) {
            setFlash('danger', 'Không cho phép xóa tài khoản Quản trị viên hệ thống!');
        } elseif (($targetUserRow['trang_thai'] ?? 'Hoạt động') === 'Đã xóa') {
            setFlash('warning', 'Tài khoản này đã được xóa / vô hiệu hóa trước đó.');
        } elseif ($confirmPhone === '' || $targetUserRow['so_dien_thoai'] !== $confirmPhone) {
            setFlash('danger', 'Số điện thoại đối chiếu không khớp với tài khoản #' . $id . '. Thao tác đã bị hủy để tránh xóa nhầm khách hàng!');
        } else {
            $summary = getUserBookingSummary($pdo, $id);
            if ($summary['active_count'] > 0 && !$allowActive) {
                setFlash('warning', "Khách hàng hiện còn {$summary['active_count']} đơn đặt sân đang chờ xác nhận hoặc đang/sắp diễn ra. Vui lòng tích xác nhận kiểm tra đơn trong hộp thoại xóa.");
            } else {
                $res = executeAccountDeletionOrAnonymization($pdo, $targetUserRow, [
                    'initiated_by'      => 'admin',
                    'admin_id'          => (int)$currentUser['id'],
                    'confirm_phone'     => $confirmPhone,
                    'ly_do'             => $lyDo,
                    'ghi_chu'           => 'Admin xóa khách hàng ' . ($targetUserRow['ho_ten'] ?? '') . ' (' . $confirmPhone . ')',
                    'allow_with_active' => true,
                    'hinh_thuc'         => 'Admin xóa trực tiếp'
                ]);

                if (!empty($res['success'])) {
                    $customerLabel = e($targetUserRow['ho_ten']) . ' (' . e($confirmPhone) . ')';
                    if ($res['mode'] === 'ANONYMIZED') {
                        setFlash('success', "Đã xóa khách hàng {$customerLabel} thành công! Tài khoản đã bị vô hiệu hóa & ẩn danh thông tin cá nhân; {$res['total_bookings']} đơn đặt sân và dữ liệu đối soát liên quan vẫn được bảo toàn.");
                    } else {
                        setFlash('success', "Đã xóa khách hàng {$customerLabel} khỏi hệ thống thành công!");
                    }
                } else {
                    setFlash('danger', $res['message'] ?? 'Không thể xóa tài khoản khách hàng!');
                }
            }
        }
    }

    // Giữ lại bộ lọc khi redirect sau POST (nếu có)
    $redirectQuery = [];
    if (!empty($_GET['kw'])) $redirectQuery['kw'] = $_GET['kw'];
    if (!empty($_GET['role_id'])) $redirectQuery['role_id'] = $_GET['role_id'];
    if (!empty($_GET['view'])) $redirectQuery['view'] = $_GET['view'];
    $qs = !empty($redirectQuery) ? '?' . http_build_query($redirectQuery) : '';
    header('Location: ' . BASE_URL . '/admin/nguoi-dung.php' . $qs);
    exit;
}

// Bộ lọc & tìm kiếm khách hàng (theo tên, SĐT, email hoặc mã ID)
$kw         = sanitize($_GET['kw'] ?? '');
$roleFilter = (int)($_GET['role_id'] ?? 0);
$viewMode   = sanitize($_GET['view'] ?? 'active'); // 'active' | 'deleted'
if (!in_array($viewMode, ['active', 'deleted'], true)) {
    $viewMode = 'active';
}

// Thống kê số lượng tài khoản & khách hàng chính xác (an toàn chống lỗi HTTP 500)
$statTotalActive = 0;
$statCustomers   = 0;
$statStaffAdmin  = 0;
$statDeleted     = 0;
$users           = [];
$roles           = [];
$userPageWarning = null;

try {
    $statTotalActive = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung WHERE trang_thai IS NULL OR trang_thai != 'Đã xóa'")->fetchColumn();
    $statCustomers   = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro_id = 3 AND (trang_thai IS NULL OR trang_thai != 'Đã xóa')")->fetchColumn();
    $statStaffAdmin  = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro_id IN (1, 2) AND (trang_thai IS NULL OR trang_thai != 'Đã xóa')")->fetchColumn();
    $statDeleted     = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung WHERE trang_thai = 'Đã xóa'")->fetchColumn();
} catch (Throwable $e) {
    if (function_exists('bongdaLogError')) {
        bongdaLogError('SQL_USERS', $e->getMessage(), __FILE__, __LINE__);
    }
    try {
        $statTotalActive = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung")->fetchColumn();
        $statCustomers   = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro_id = 3")->fetchColumn();
        $statStaffAdmin  = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro_id IN (1, 2)")->fetchColumn();
    } catch (Throwable $e2) {}
}

$conditions = [];
$params     = [];

if ($viewMode === 'deleted') {
    $conditions[] = "u.trang_thai = 'Đã xóa'";
} else {
    $conditions[] = "(u.trang_thai IS NULL OR u.trang_thai != 'Đã xóa')";
}

if ($roleFilter > 0) {
    $conditions[] = "u.vai_tro_id = :role_id";
    $params[':role_id'] = $roleFilter;
}

if ($kw !== '') {
    $cleanIdKw = ltrim($kw, '#');
    $kwId = ctype_digit($cleanIdKw) ? (int)$cleanIdKw : 0;
    if ($kwId > 0) {
        $conditions[] = "(u.ho_ten LIKE :kw OR u.so_dien_thoai LIKE :kw OR u.email LIKE :kw OR u.id = :kw_id)";
        $params[':kw']    = '%' . $kw . '%';
        $params[':kw_id'] = $kwId;
    } else {
        $conditions[] = "(u.ho_ten LIKE :kw OR u.so_dien_thoai LIKE :kw OR u.email LIKE :kw)";
        $params[':kw'] = '%' . $kw . '%';
    }
}

$whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Lấy danh sách người dùng kèm tổng đơn đặt sân (dùng scalar subquery tuân thủ chặt ONLY_FULL_GROUP_BY)
try {
    $listSql = "
        SELECT u.*,
               r.ten_vai_tro,
               (SELECT COUNT(*) FROM dat_san d WHERE d.nguoi_dung_id = u.id) AS total_bookings
        FROM nguoi_dung u
        LEFT JOIN vai_tro r ON u.vai_tro_id = r.id
        {$whereSql}
        ORDER BY u.id ASC
    ";
    $listStmt = $pdo->prepare($listSql);
    $listStmt->execute($params);
    $users = $listStmt->fetchAll();

    // Bổ sung số đơn đang hoạt động cho các tài khoản đang hiển thị
    foreach ($users as &$usr) {
        $usr['active_bookings'] = 0;
        if (($usr['trang_thai'] ?? 'Hoạt động') !== 'Đã xóa' && (int)$usr['total_bookings'] > 0) {
            $sum = getUserBookingSummary($pdo, (int)$usr['id']);
            $usr['active_bookings'] = $sum['active_count'];
        }
    }
    unset($usr);
} catch (Throwable $e) {
    $userPageWarning = 'Lỗi tải danh sách người dùng: ' . $e->getMessage();
    if (function_exists('bongdaLogError')) {
        bongdaLogError('SQL_USERS', $e->getMessage(), __FILE__, __LINE__);
    }
}

try {
    $roles = $pdo->query("SELECT * FROM vai_tro ORDER BY id ASC")->fetchAll();
} catch (Throwable $e) {
    $roles = [];
}

require_once __DIR__ . '/header.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-navy mb-1">Quản Lý Khách Hàng & Người Dùng</h3>
        <p class="text-muted mb-0">Tìm kiếm, phân quyền và quản lý xóa tài khoản khách hàng an toàn trên hệ thống</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo BASE_URL; ?>/admin/yeu-cau-xoa.php" class="btn btn-outline-danger">
            <i class="bi bi-journal-x me-1"></i> Nhật ký & Yêu cầu xóa
            <?php if (!empty($pendingDeleteCount)): ?>
                <span class="badge bg-danger ms-1"><?php echo (int)$pendingDeleteCount; ?></span>
            <?php endif; ?>
        </a>
        <button type="button" class="btn btn-primary-pitch" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus me-1"></i> Thêm Tài Khoản Mới
        </button>
    </div>
</div>

<?php if (!empty($userPageWarning)): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo e($userPageWarning); ?>
    </div>
<?php endif; ?>

<!-- THỐNG KÊ NHANH -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
            <div>
                <div class="stat-value"><?php echo $statTotalActive; ?></div>
                <div class="stat-label">Tài khoản đang hoạt động</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-person-check-fill"></i></div>
            <div>
                <div class="stat-value text-success"><?php echo $statCustomers; ?></div>
                <div class="stat-label">Khách hàng hoạt động</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="stat-icon purple"><i class="bi bi-shield-lock-fill"></i></div>
            <div>
                <div class="stat-value text-primary"><?php echo $statStaffAdmin; ?></div>
                <div class="stat-label">Quản trị & Nhân viên</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="bi bi-person-dash-fill"></i></div>
            <div>
                <div class="stat-value text-secondary"><?php echo $statDeleted; ?></div>
                <div class="stat-label">Đã ẩn danh (lưu đối soát)</div>
            </div>
        </div>
    </div>
</div>

<!-- BỘ LỌC & TÌM KIẾM KHÁCH HÀNG -->
<div class="admin-card mb-4">
    <div class="admin-card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="searchKw" class="form-label small fw-semibold">Tìm kiếm khách hàng</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="kw" id="searchKw" value="<?php echo e($kw); ?>" class="form-control"
                           placeholder="Nhập tên, số điện thoại (vd: 0912345678), email hoặc mã KH...">
                </div>
            </div>
            <div class="col-md-3">
                <label for="roleFilter" class="form-label small fw-semibold">Vai trò</label>
                <select name="role_id" id="roleFilter" class="form-select form-select-sm">
                    <option value="0">-- Tất cả vai trò --</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?php echo (int)$r['id']; ?>" <?php echo $roleFilter === (int)$r['id'] ? 'selected' : ''; ?>>
                            <?php echo e($r['ten_vai_tro']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="viewMode" class="form-label small fw-semibold">Danh sách hiển thị</label>
                <select name="view" id="viewMode" class="form-select form-select-sm">
                    <option value="active" <?php echo $viewMode === 'active' ? 'selected' : ''; ?>>Đang hoạt động</option>
                    <option value="deleted" <?php echo $viewMode === 'deleted' ? 'selected' : ''; ?>>Đã xóa / Vô hiệu hóa</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-filter me-1"></i> Lọc
                </button>
                <a href="<?php echo BASE_URL; ?>/admin/nguoi-dung.php" class="btn btn-outline-secondary btn-sm" title="Đặt lại bộ lọc">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>
            <?php echo $viewMode === 'deleted' ? 'Tài khoản đã xóa / vô hiệu hóa' : 'Danh sách khách hàng & người dùng đang hoạt động'; ?>
            (Hiển thị: <?php echo count($users); ?> tài khoản)
        </span>
        <div class="btn-group btn-group-sm" role="group">
            <a href="<?php echo BASE_URL; ?>/admin/nguoi-dung.php?view=active<?php echo $roleFilter ? '&role_id=' . $roleFilter : ''; ?>"
               class="btn <?php echo $viewMode === 'active' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                Đang hoạt động (<?php echo $statTotalActive; ?>)
            </a>
            <a href="<?php echo BASE_URL; ?>/admin/nguoi-dung.php?view=deleted"
               class="btn <?php echo $viewMode === 'deleted' ? 'btn-secondary' : 'btn-outline-secondary'; ?>">
                Đã ẩn danh (<?php echo $statDeleted; ?>)
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Họ và tên</th>
                    <th>Số điện thoại</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Đơn đặt sân</th>
                    <th>Ngày tham gia</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            Không tìm thấy tài khoản nào phù hợp với bộ lọc hiện tại.
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach ($users as $u): ?>
                    <?php
                        $uStatus = $u['trang_thai'] ?? 'Hoạt động';
                        $isDeletedUser = ($uStatus === 'Đã xóa');
                        $isTargetAdmin = ((int)$u['vai_tro_id'] === 1);
                        $isCustomer = ((int)$u['vai_tro_id'] === 3);
                    ?>
                    <tr class="<?php echo $isDeletedUser ? 'opacity-75' : ''; ?>">
                        <td><strong>#<?php echo (int)$u['id']; ?></strong></td>
                        <td class="fw-bold <?php echo $isDeletedUser ? 'text-muted fst-italic' : 'text-navy'; ?>">
                            <?php echo e($u['ho_ten']); ?>
                            <?php if ((int)$u['id'] === (int)$currentUser['id']): ?>
                                <span class="badge bg-secondary-subtle text-secondary ms-1">Bạn</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isDeletedUser || isAnonymizedPhone($u['so_dien_thoai'])): ?>
                                <span class="text-muted fst-italic small">Đã ẩn danh</span>
                            <?php else: ?>
                                <span class="fw-semibold"><?php echo e($u['so_dien_thoai']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo e($u['email'] ?? '—'); ?></td>
                        <td>
                            <?php 
                            $badgeClass = 'bg-secondary';
                            if ($u['vai_tro_id'] == 1) $badgeClass = 'bg-danger';
                            elseif ($u['vai_tro_id'] == 2) $badgeClass = 'bg-primary';
                            elseif ($u['vai_tro_id'] == 4) $badgeClass = 'bg-warning text-dark';
                            else $badgeClass = 'bg-success';
                            ?>
                            <span class="badge <?php echo $badgeClass; ?>"><?php echo e($u['ten_vai_tro'] ?? 'Khách hàng'); ?></span>
                        </td>
                        <td>
                            <?php if ($uStatus === 'Đã xóa'): ?>
                                <span class="badge bg-secondary">Đã xóa (Ẩn danh)</span>
                                <?php if (!empty($u['deleted_at'])): ?>
                                    <small class="text-muted d-block"><?php echo formatDateTime($u['deleted_at']); ?></small>
                                <?php endif; ?>
                            <?php elseif ($uStatus === 'Chờ xóa'): ?>
                                <span class="badge bg-warning text-dark">Chờ duyệt xóa</span>
                            <?php else: ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Hoạt động</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isDeletedUser): ?>
                                <span class="badge bg-light text-dark border" title="Dữ liệu đơn đặt sân được bảo toàn">
                                    <?php echo (int)$u['total_bookings']; ?> đơn
                                </span>
                            <?php else: ?>
                                <a href="<?php echo BASE_URL; ?>/admin/don-dat-san.php?kw=<?php echo urlencode((string)($u['so_dien_thoai'] ?? '')); ?>"
                                   class="badge bg-light text-dark border text-decoration-none" title="Xem đơn đặt sân">
                                    <?php echo (int)$u['total_bookings']; ?> đơn
                                </a>
                            <?php endif; ?>
                            <?php if (!$isDeletedUser && (int)$u['active_bookings'] > 0): ?>
                                <small class="text-warning d-block fw-semibold"><?php echo (int)$u['active_bookings']; ?> đơn đang mở</small>
                            <?php endif; ?>
                        </td>
                        <td><small class="text-muted"><?php echo formatDate($u['created_at']); ?></small></td>
                        <td class="text-end text-nowrap">
                            <?php if ($isDeletedUser): ?>
                                <span class="text-muted small fst-italic">Đã vô hiệu hóa</span>
                            <?php else: ?>
                                <!-- Nút sửa vai trò -->
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editRoleModal<?php echo (int)$u['id']; ?>" title="Đổi vai trò">
                                    <i class="bi bi-person-gear"></i>
                                </button>
                                <!-- Nút reset pass -->
                                <button type="button" class="btn btn-sm btn-outline-warning me-1" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#resetPassModal<?php echo (int)$u['id']; ?>" title="Đổi mật khẩu">
                                    <i class="bi bi-key"></i>
                                </button>
                                <!-- Nút Xóa khách hàng (không cho phép xóa chính mình hoặc Admin) -->
                                <?php if ((int)$u['id'] !== (int)$currentUser['id'] && !$isTargetAdmin): ?>
                                    <button type="button" class="btn btn-sm btn-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteCustomerModal<?php echo (int)$u['id']; ?>"
                                            title="<?php echo $isCustomer ? 'Xóa khách hàng' : 'Xóa tài khoản'; ?>">
                                        <i class="bi bi-trash-fill me-1"></i><?php echo $isCustomer ? 'Xóa khách hàng' : 'Xóa'; ?>
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <?php if (!$isDeletedUser && (int)$u['id'] !== (int)$currentUser['id'] && !$isTargetAdmin): ?>
                    <!-- MODAL XÁC NHẬN XÓA KHÁCH HÀNG -->
                    <div class="modal fade" id="deleteCustomerModal<?php echo (int)$u['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
                                <form method="POST" class="admin-delete-customer-form">
                                    <?php echo getCsrfField(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                    <input type="hidden" name="confirm_phone" value="<?php echo e($u['so_dien_thoai']); ?>">

                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title fw-bold">
                                            <i class="bi bi-exclamation-triangle-fill me-2"></i> Xác Nhận Xóa Khách Hàng
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
                                    </div>

                                    <div class="modal-body p-4 text-start">
                                        <div class="alert alert-danger border-0 bg-danger-subtle text-danger-emphasis small mb-3">
                                            Bạn có chắc chắn muốn xóa khách hàng <strong><?php echo e($u['ho_ten']); ?> – <?php echo e($u['so_dien_thoai']); ?></strong> không? Thao tác này sẽ ảnh hưởng đến dữ liệu tài khoản và lịch sử đặt sân liên quan.
                                        </div>

                                        <div class="p-3 bg-light rounded-3 border small mb-3">
                                            <div class="mb-1"><strong>ID tài khoản đối chiếu:</strong> <code>#<?php echo (int)$u['id']; ?></code></div>
                                            <div class="mb-1"><strong>Số điện thoại:</strong> <code><?php echo e($u['so_dien_thoai']); ?></code></div>
                                            <div><strong>Lịch sử đặt sân:</strong> <?php echo (int)$u['total_bookings']; ?> đơn</div>
                                        </div>

                                        <?php if ((int)$u['active_bookings'] > 0): ?>
                                            <div class="alert alert-warning small mb-3">
                                                <strong>Cảnh báo:</strong> Khách hàng này đang có <strong><?php echo (int)$u['active_bookings']; ?></strong> đơn đặt sân ở trạng thái <em>Chờ xác nhận</em> hoặc <em>sắp/đang diễn ra</em>.
                                                <div class="form-check mt-2">
                                                    <input class="form-check-input" type="checkbox" name="confirm_active_override" value="1" id="chkOverride<?php echo (int)$u['id']; ?>" required>
                                                    <label class="form-check-label fw-semibold" for="chkOverride<?php echo (int)$u['id']; ?>">
                                                        Tôi đã kiểm tra các đơn liên quan và xác nhận ẩn danh/vô hiệu hóa tài khoản này.
                                                    </label>
                                                </div>
                                            </div>
                                        <?php elseif ((int)$u['total_bookings'] > 0): ?>
                                            <div class="alert alert-info border-0 small mb-3">
                                                <i class="bi bi-shield-check me-1"></i>
                                                Khách hàng có <strong><?php echo (int)$u['total_bookings']; ?></strong> đơn lịch sử (đã hủy/hoàn thành). Hệ thống sẽ <strong>xóa mềm &amp; ẩn danh hóa thông tin cá nhân</strong>, vô hiệu hóa đăng nhập và giữ nguyên toàn bộ đơn hàng để phục vụ đối soát.
                                            </div>
                                        <?php else: ?>
                                            <div class="alert alert-secondary border-0 small mb-3">
                                                <i class="bi bi-info-circle me-1"></i>
                                                Khách hàng chưa phát sinh đơn đặt sân nào. Tài khoản sẽ được xóa khỏi danh sách khách hàng.
                                            </div>
                                        <?php endif; ?>

                                        <div class="mb-1">
                                            <label class="form-label small fw-semibold">Ghi chú / Lý do xóa <span class="text-muted fw-normal">(tùy chọn)</span></label>
                                            <input type="text" name="ly_do" class="form-control form-control-sm" maxlength="300" placeholder="Ví dụ: Khách hàng yêu cầu đóng tài khoản...">
                                        </div>
                                    </div>

                                    <div class="modal-footer bg-light border-0">
                                        <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Hủy</button>
                                        <button type="submit" class="btn btn-danger btn-sm px-3 fw-semibold btn-confirm-delete">
                                            <i class="bi bi-trash-fill me-1"></i> Xác nhận xóa
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- MODAL SỬA VAI TRÒ -->
                    <div class="modal fade" id="editRoleModal<?php echo $u['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <?php echo getCsrfField(); ?>
                                    <input type="hidden" name="action" value="edit_role">
                                    <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Phân Quyền Cho: <?php echo e($u['ho_ten']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Chọn vai trò mới</label>
                                            <select name="vai_tro_id" class="form-select">
                                                <?php foreach ($roles as $r): ?>
                                                    <option value="<?php echo $r['id']; ?>" <?php echo $u['vai_tro_id'] == $r['id'] ? 'selected' : ''; ?>>
                                                        <?php echo e($r['ten_vai_tro']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                                        <button type="submit" class="btn btn-primary-pitch btn-sm">Cập Nhật Vai Trò</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- MODAL ĐẶT LẠI MẬT KHẨU -->
                    <div class="modal fade" id="resetPassModal<?php echo $u['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <?php echo getCsrfField(); ?>
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Đặt Lại Mật Khẩu: <?php echo e($u['ho_ten']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Mật khẩu mới (Tối thiểu 6 ký tự) <span class="text-danger">*</span></label>
                                            <input type="password" name="mat_khau_moi" class="form-control" placeholder="Nhập mật khẩu mới..." minlength="6" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                                        <button type="submit" class="btn btn-warning btn-sm">Lưu Mật Khẩu</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL THÊM TÀI KHOẢN MỚI -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo getCsrfField(); ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Thêm Tài Khoản Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" name="ho_ten" class="form-control" placeholder="Ví dụ: Lê Văn Quản Lý" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Số điện thoại <span class="text-danger">*</span></label>
                            <input type="tel" name="so_dien_thoai" class="form-control" placeholder="0912345678" pattern="[0-9]{10}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="staff@example.com">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                            <input type="password" name="mat_khau" class="form-control" placeholder="Tối thiểu 6 ký tự" minlength="6" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Vai trò <span class="text-danger">*</span></label>
                            <select name="vai_tro_id" class="form-select" required>
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?php echo $r['id']; ?>" <?php echo $r['id'] == 2 ? 'selected' : ''; ?>>
                                        <?php echo e($r['ten_vai_tro']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary-pitch btn-sm">Tạo Tài Khoản</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.admin-delete-customer-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            const submitBtn = form.querySelector('.btn-confirm-delete');
            if (submitBtn) {
                if (submitBtn.disabled) {
                    return false;
                }
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Đang xử lý...';
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>

