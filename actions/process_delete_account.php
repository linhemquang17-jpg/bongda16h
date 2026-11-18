<?php
/**
 * Xử lý yêu cầu Khách hàng tự xóa tài khoản cá nhân
 * Dự án: BongDa16h
 * Bảo mật: Bắt buộc đăng nhập, xác thực CSRF, chỉ xử lý $_SESSION['user']['id'], xác minh password_verify()
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_deletion.php';

// 1. Bắt buộc đã đăng nhập
requireLogin();

// 2. Chỉ chấp nhận phương thức POST
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ' . BASE_URL . '/pages/tai-khoan.php');
    exit;
}

// 3. Kiểm tra CSRF token
$csrfToken = $_POST['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
    setFlash('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn! Vui lòng thử lại.');
    header('Location: ' . BASE_URL . '/pages/tai-khoan.php#quan-ly-tai-khoan');
    exit;
}

// 4. Chỉ lấy ID từ Session phía server (tuyệt đối không tin ID gửi từ trình duyệt)
$currentUser = getCurrentUser();
$userId = (int)($currentUser['id'] ?? 0);
if ($userId <= 0) {
    requireLogin();
}

$pdo = getDBConnection();
ensureAccountDeletionSchema($pdo);

$action = sanitize($_POST['action'] ?? 'delete_account');

if ($action === 'cancel_delete_request') {
    try {
        $pdo->beginTransaction();
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("
            UPDATE yeu_cau_xoa_tai_khoan
            SET trang_thai = 'Đã từ chối',
                ghi_chu_xu_ly = 'Khách hàng chủ động hủy yêu cầu xóa tài khoản',
                processed_at = ?
            WHERE nguoi_dung_id = ? AND trang_thai = 'Chờ duyệt'
        ")->execute([$nowStr, $userId]);

        $pdo->prepare("
            UPDATE nguoi_dung
            SET trang_thai = 'Hoạt động'
            WHERE id = ? AND trang_thai = 'Chờ xóa'
        ")->execute([$userId]);

        $pdo->commit();
        setFlash('success', 'Đã hủy yêu cầu xóa tài khoản. Tài khoản của bạn tiếp tục hoạt động bình thường.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Không thể hủy yêu cầu: ' . $e->getMessage());
    }

    header('Location: ' . BASE_URL . '/pages/tai-khoan.php#quan-ly-tai-khoan');
    exit;
}

if ($action !== 'delete_account') {
    header('Location: ' . BASE_URL . '/pages/tai-khoan.php');
    exit;
}

try {
    // 5. Truy vấn dữ liệu người dùng mới nhất từ DB
    $stmt = $pdo->prepare("SELECT * FROM nguoi_dung WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || (isset($user['trang_thai']) && $user['trang_thai'] === 'Đã xóa')) {
        logoutUser(true);
        setFlash('warning', 'Tài khoản không tồn tại hoặc đã được xóa trước đó.');
        header('Location: ' . BASE_URL . '/pages/dang-nhap.php');
        exit;
    }

    // 6. Không cho phép xóa tài khoản Quản trị viên / Nhân viên qua luồng tự xóa khách hàng
    $roleId = (int)($user['vai_tro_id'] ?? 0);
    if ($roleId === 1 || $roleId !== 3) {
        setFlash('danger', 'Tài khoản Quản trị viên hoặc Nhân viên không được phép tự xóa để đảm bảo an toàn hệ thống.');
        header('Location: ' . BASE_URL . '/pages/tai-khoan.php#quan-ly-tai-khoan');
        exit;
    }

    // 7. Xác minh mật khẩu hiện tại bằng password_verify()
    $currentPassword = (string)($_POST['mat_khau_hien_tai'] ?? '');
    if ($currentPassword === '' || !password_verify($currentPassword, $user['mat_khau'])) {
        setFlash('danger', 'Mật khẩu hiện tại không chính xác! Không thể thực hiện xóa tài khoản.');
        header('Location: ' . BASE_URL . '/pages/tai-khoan.php#quan-ly-tai-khoan');
        exit;
    }

    $lyDo = sanitize($_POST['ly_do'] ?? '');

    // 8. Thực thi kiểm tra đơn đang hoạt động & xóa hoặc ẩn danh hóa trong Transaction
    $result = executeAccountDeletionOrAnonymization($pdo, $user, [
        'ly_do'             => $lyDo,
        'initiated_by'      => 'customer',
        'allow_with_active' => false
    ]);

    if (empty($result['success'])) {
        setFlash('danger', $result['message'] ?? 'Đã xảy ra lỗi khi xử lý yêu cầu xóa tài khoản.');
        header('Location: ' . BASE_URL . '/pages/tai-khoan.php#quan-ly-tai-khoan');
        exit;
    }

    if ($result['mode'] === 'PENDING_APPROVAL') {
        $activeCount = (int)($result['active_count'] ?? 0);
        setFlash(
            'warning',
            "Bạn đang có {$activeCount} đơn đặt sân chờ xác nhận hoặc đang/sắp diễn ra nên chưa thể xóa tài khoản ngay. Yêu cầu xóa tài khoản của bạn đã được gửi ở trạng thái Chờ Quản trị viên duyệt."
        );
        header('Location: ' . BASE_URL . '/pages/tai-khoan.php#quan-ly-tai-khoan');
        exit;
    }

    // 9. Xóa / ẩn danh thành công -> Đăng xuất ngay, xóa session & cookie, chuyển về trang đăng nhập
    logoutUser(true);
    setFlash('success', 'Tài khoản của bạn đã được xóa thành công.');
    header('Location: ' . BASE_URL . '/pages/dang-nhap.php?account_deleted=1');
    exit;

} catch (Throwable $e) {
    setFlash('danger', 'Lỗi hệ thống khi xử lý xóa tài khoản: ' . $e->getMessage());
    header('Location: ' . BASE_URL . '/pages/tai-khoan.php#quan-ly-tai-khoan');
    exit;
}

