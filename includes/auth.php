<?php
/**
 * Quản lý phiên làm việc, xác thực và phân quyền người dùng
 * Dự án: BongDa16h
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Kiểm tra & đồng bộ phiên đăng nhập với CSDL (tự động đăng xuất nếu tài khoản đã bị xóa/ẩn danh)
 */
function validateActiveUserSession($pdo = null) {
    static $checked = false;
    if ($checked || empty($_SESSION['user']['id'])) {
        return;
    }
    $checked = true;

    try {
        if (!$pdo) {
            $pdo = getDBConnection();
        }
        $stmt = $pdo->prepare("
            SELECT u.*, r.ten_vai_tro
            FROM nguoi_dung u
            LEFT JOIN vai_tro r ON u.vai_tro_id = r.id
            WHERE u.id = ?
            LIMIT 1
        ");
        $stmt->execute([(int)$_SESSION['user']['id']]);
        $row = $stmt->fetch();

        if (!$row || (isset($row['trang_thai']) && $row['trang_thai'] === 'Đã xóa')) {
            logoutUser(true);
            setFlash('warning', 'Tài khoản của bạn đã được xóa hoặc vô hiệu hóa khỏi hệ thống.');
            return;
        }

        $_SESSION['user']['ho_ten']        = $row['ho_ten'];
        $_SESSION['user']['email']         = $row['email'];
        $_SESSION['user']['so_dien_thoai'] = $row['so_dien_thoai'];
        $_SESSION['user']['vai_tro_id']    = (int)$row['vai_tro_id'];
        $_SESSION['user']['ten_vai_tro']   = $row['ten_vai_tro'] ?? ($_SESSION['user']['ten_vai_tro'] ?? 'Khách hàng');
    } catch (Throwable $e) {
        // Bỏ qua an toàn nếu lỗi kết nối tạm thời
    }
}

/**
 * Kiểm tra xem người dùng đã đăng nhập chưa
 */
function isLoggedIn() {
    validateActiveUserSession();
    return !empty($_SESSION['user']['id']);
}

/**
 * Lấy thông tin người dùng hiện tại
 */
function getCurrentUser() {
    validateActiveUserSession();
    return $_SESSION['user'] ?? null;
}

/**
 * Kiểm tra quyền Quản trị viên (vai_tro_id = 1)
 */
function isAdmin() {
    return isLoggedIn() && (int)$_SESSION['user']['vai_tro_id'] === 1;
}

/**
 * Kiểm tra quyền Chủ sân (vai_tro_id = 4)
 */
function isOwner() {
    return isLoggedIn() && (int)$_SESSION['user']['vai_tro_id'] === 4;
}

/**
 * Kiểm tra quyền Chủ sân hoặc Quản trị viên (vai_tro_id = 1 hoặc 4)
 */
function isOwnerOrAdmin() {
    if (!isLoggedIn()) return false;
    $roleId = (int)$_SESSION['user']['vai_tro_id'];
    return ($roleId === 1 || $roleId === 4);
}

/**
 * Kiểm tra quyền Nhân viên hoặc Quản trị viên (vai_tro_id = 1 hoặc 2)
 */
function isStaffOrAdmin() {
    if (!isLoggedIn()) return false;
    $roleId = (int)$_SESSION['user']['vai_tro_id'];
    return ($roleId === 1 || $roleId === 2);
}

/**
 * Bắt buộc phải đăng nhập
 */
function requireLogin($redirectUrl = null) {
    if (!isLoggedIn()) {
        $target = $redirectUrl ?? $_SERVER['REQUEST_URI'];
        $_SESSION['redirect_after_login'] = $target;
        if (empty($_SESSION['flash'])) {
            setFlash('warning', 'Vui lòng đăng nhập để tiếp tục thao tác!');
        }
        header('Location: ' . BASE_URL . '/pages/dang-nhap.php');
        exit;
    }
}

/**
 * Bắt buộc quyền Quản trị viên (Admin)
 */
function requireAdmin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        setFlash('warning', 'Vui lòng đăng nhập tài khoản Quản trị viên!');
        header('Location: ' . BASE_URL . '/pages/dang-nhap.php');
        exit;
    }

    if (!isAdmin()) {
        setFlash('danger', 'Bạn không có quyền truy cập trang quản trị!');
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

/**
 * Bắt buộc quyền Nhân viên hoặc Quản trị viên
 */
function requireStaffOrAdmin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        setFlash('warning', 'Vui lòng đăng nhập để vào khu vực quản lý!');
        header('Location: ' . BASE_URL . '/pages/dang-nhap.php');
        exit;
    }

    if (!isStaffOrAdmin()) {
        setFlash('danger', 'Bạn không có quyền truy cập khu vực này!');
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

/**
 * Bắt buộc quyền Chủ sân hoặc Quản trị viên
 */
function requireOwnerOrAdmin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        setFlash('warning', 'Vui lòng đăng nhập tài khoản Chủ sân hoặc Quản trị viên!');
        header('Location: ' . BASE_URL . '/pages/dang-nhap.php');
        exit;
    }

    if (!isOwnerOrAdmin()) {
        setFlash('danger', 'Bạn không có quyền truy cập khu vực doanh thu chủ sân!');
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

/**
 * Lưu thông tin đăng nhập vào Session
 */
function loginUser($userRow) {
    // Tái tạo session ID để chống Session Fixation
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'            => (int)$userRow['id'],
        'ho_ten'        => $userRow['ho_ten'],
        'email'         => $userRow['email'],
        'so_dien_thoai' => $userRow['so_dien_thoai'],
        'vai_tro_id'    => (int)$userRow['vai_tro_id'],
        'ten_vai_tro'   => $userRow['ten_vai_tro'] ?? 'Khách hàng'
    ];
}

/**
 * Đăng xuất người dùng, xóa sạch session & cookie xác thực
 */
function logoutUser($restartSessionForFlash = true) {
    $_SESSION = [];

    if (!headers_sent()) {
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                $params['secure'] ?? false,
                $params['httponly'] ?? true
            );
        }

        // Xóa các cookie xác thực nếu có trên trình duyệt
        foreach (['remember_token', 'auth_token', 'bongda16h_auth', 'user_id'] as $cookieName) {
            if (isset($_COOKIE[$cookieName])) {
                setcookie($cookieName, '', time() - 3600, '/');
            }
        }
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }

    // Tạo lại session trống mới hoàn toàn để giữ được flash message khi chuyển trang
    if ($restartSessionForFlash && !headers_sent() && session_status() === PHP_SESSION_NONE) {
        session_start();
        session_regenerate_id(true);
    }
}

/**
 * Tìm người dùng theo số điện thoại hoặc email
 */
function findUserByIdentifier($identifier, $pdo = null) {
    if (!$pdo) {
        $pdo = getDBConnection();
    }

    $stmt = $pdo->prepare("
        SELECT u.*, r.ten_vai_tro 
        FROM nguoi_dung u
        LEFT JOIN vai_tro r ON u.vai_tro_id = r.id
        WHERE u.email = :id1 OR u.so_dien_thoai = :id2
        LIMIT 1
    ");
    $stmt->execute([
        ':id1' => $identifier,
        ':id2' => $identifier
    ]);

    return $stmt->fetch();
}

