<?php
/**
 * Lịch Sử Đặt Sân của Khách Hàng
 * Dự án: BongDa16h
 * Tương thích: PHP 7.4 / 8.x trên Localhost (XAMPP) & Hosting InfinityFree
 */
$pageTitle = 'Lịch Sử Đặt Sân';

// Chế độ debug an toàn (tắt mặc định trên production, chỉ bật khi có ?debug=1 hoặc chạy ở Localhost)
$debugParam  = (isset($_GET['debug']) && $_GET['debug'] === '1');
$httpHostRaw = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$hostNoPort  = preg_replace('/:\d+$/', '', $httpHostRaw);
$isLocalEnv  = in_array($hostNoPort, ['localhost', '127.0.0.1'], true) || (php_sapi_name() === 'cli');

if ($debugParam) {
    @ini_set('display_errors', '0');
    @ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    register_shutdown_function(function () {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            $msg = (string)$err['message'];
            if (defined('DB_PASS') && DB_PASS !== '') {
                $msg = str_replace(DB_PASS, '***MASKED***', $msg);
            }
            if (defined('DB_USER') && DB_USER !== '' && strlen(DB_USER) >= 4) {
                $msg = str_replace(DB_USER, '***MASKED***', $msg);
            }
            $msg = preg_replace('/(password|passwd|pwd|pass)\s*[:=]\s*[^\s;,&\'"\)]+/i', '$1=***MASKED***', $msg);
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=utf-8');
            }
            echo '<div style="font-family:sans-serif;max-width:720px;margin:30px auto;padding:20px;border:2px solid #dc2626;border-radius:10px;background:#fef2f2;color:#991b1b;">';
            echo '<h3 style="margin-top:0;">[DEBUG] Fatal Error trên pages/lich-su-dat-san.php</h3>';
            echo '<p><strong>File:</strong> ' . htmlspecialchars(basename((string)$err['file']), ENT_QUOTES, 'UTF-8') . ' (dòng ' . (int)$err['line'] . ')</p>';
            echo '<pre style="white-space:pre-wrap;word-break:break-word;background:#fff;padding:12px;border-radius:6px;border:1px solid #fecaca;">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</pre>';
            echo '</div>';
        }
    });
}

$pageErrors = [];
$maskSecrets = function ($text) {
    $str = (string)$text;
    if (function_exists('bongdaLogMaskSecrets')) {
        return bongdaLogMaskSecrets($str);
    }
    if (defined('DB_PASS') && DB_PASS !== '') {
        $str = str_replace(DB_PASS, '***MASKED***', $str);
    }
    if (defined('DB_USER') && DB_USER !== '' && strlen(DB_USER) >= 4) {
        $str = str_replace(DB_USER, '***MASKED***', $str);
    }
    return preg_replace('/(password|passwd|pwd|pass)\s*[:=]\s*[^\s;,&\'"\)]+/i', '$1=***MASKED***', $str);
};

$logHistoryError = function ($tag, $msg, $line = 0) use (&$pageErrors, $maskSecrets) {
    $safeMsg = $maskSecrets($msg);
    if (function_exists('bongdaLogError')) {
        $refId = bongdaLogError($tag, $safeMsg, __FILE__, $line);
    } else {
        @error_log("[{$tag}] {$safeMsg} in " . __FILE__ . ":{$line}");
        $refId = 'ERR-' . date('Ymd') . '-HIS';
    }
    $pageErrors[] = [
        'ref'  => $refId,
        'tag'  => $tag,
        'line' => (int)$line,
        'msg'  => $safeMsg
    ];
    return $refId;
};

// Nạp an toàn các file phụ thuộc
$depFiles = [
    'database'  => __DIR__ . '/../config/database.php',
    'functions' => __DIR__ . '/../includes/functions.php',
    'auth'      => __DIR__ . '/../includes/auth.php'
];
foreach ($depFiles as $depKey => $depPath) {
    if (!file_exists($depPath)) {
        $logHistoryError('MISSING_DEP_' . strtoupper($depKey), 'Không tìm thấy file: ' . basename($depPath), __LINE__);
        continue;
    }
    try {
        require_once $depPath;
    } catch (Throwable $e) {
        $logHistoryError('REQ_' . strtoupper($depKey), $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')', __LINE__);
    }
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

$baseUrl      = defined('BASE_URL') ? BASE_URL : '';
$isLocalEnv   = isset($isLocal) ? (bool)$isLocal : $isLocalEnv;
$canShowDebug = $isLocalEnv || $debugParam;

// Các hàm fallback an toàn tránh Fatal Error nếu thiếu helper trên hosting
$safeE = function ($val) {
    return function_exists('e') ? e($val) : htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
};
$safeSanitize = function ($val) {
    return function_exists('sanitize') ? sanitize($val) : trim(strip_tags((string)$val));
};
$safeCurrency = function ($val) {
    if (function_exists('formatCurrency')) {
        return formatCurrency($val);
    }
    return number_format((float)$val, 0, ',', '.') . ' đ';
};
$safeDate = function ($val) {
    if (empty($val)) return '';
    if (function_exists('formatDate')) {
        return formatDate($val);
    }
    $ts = @strtotime((string)$val);
    return $ts ? date('d/m/Y', $ts) : '';
};
$safeTime = function ($val) {
    if ($val === null || $val === '') return '';
    if (function_exists('formatTime')) {
        return formatTime($val);
    }
    return substr((string)$val, 0, 5);
};
$safeBookingBadge = function ($status) use ($safeE) {
    if (function_exists('renderBookingStatusBadge')) {
        return renderBookingStatusBadge($status);
    }
    return '<span class="badge bg-secondary">' . $safeE($status) . '</span>';
};
$safePaymentBadge = function ($status) use ($safeE) {
    if (function_exists('renderPaymentStatusBadge')) {
        return renderPaymentStatusBadge($status);
    }
    return '<span class="badge bg-secondary">' . $safeE($status) . '</span>';
};
$safeCsrfField = function () {
    return function_exists('getCsrfField') ? getCsrfField() : '';
};

// Kiểm tra đăng nhập an toàn
if (function_exists('requireLogin')) {
    requireLogin();
} else {
    if (empty($_SESSION['user']['id'])) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? ($baseUrl . '/pages/lich-su-dat-san.php');
        header('Location: ' . $baseUrl . '/pages/dang-nhap.php');
        exit;
    }
}

$currentUser = function_exists('getCurrentUser') ? getCurrentUser() : ($_SESSION['user'] ?? null);
$userId      = (int)($currentUser['id'] ?? 0);

if ($userId <= 0) {
    header('Location: ' . $baseUrl . '/pages/dang-nhap.php');
    exit;
}

// Danh sách trạng thái hợp lệ để lọc
$allowedStatuses = ['Chờ xác nhận', 'Đã xác nhận', 'Đã hoàn thành', 'Đã hủy'];
$filterStatusRaw = $safeSanitize($_GET['status'] ?? '');
$filterStatus    = in_array($filterStatusRaw, $allowedStatuses, true) ? $filterStatusRaw : '';

// Truy vấn lịch sử đặt sân của chính tài khoản đang đăng nhập
$bookings = [];
$dbQueryNotice = '';

try {
    $pdo = function_exists('getDBConnection') ? getDBConnection() : null;
    if (!$pdo) {
        throw new RuntimeException('Không khởi tạo được kết nối cơ sở dữ liệu.');
    }

    // Dùng LEFT JOIN để không làm mất đơn đặt sân nếu thiếu bản ghi phụ (sân/cụm/loại/thanh toán)
    $sql = "
        SELECT d.*,
               s.ten_san, s.gia_theo_gio, s.dia_chi AS dia_chi_san,
               c.ten_cum_san, c.dia_chi AS dia_chi_cum,
               l.ten_loai,
               t.phuong_thuc_thanh_toan, t.trang_thai_thanh_toan
        FROM dat_san d
        LEFT JOIN san_bong s ON d.san_bong_id = s.id
        LEFT JOIN cum_san c ON s.cum_san_id = c.id
        LEFT JOIN loai_san l ON s.loai_san_id = l.id
        LEFT JOIN thanh_toan t ON d.id = t.dat_san_id
        WHERE d.nguoi_dung_id = ?
    ";
    $params = [$userId];

    if ($filterStatus !== '') {
        $sql .= " AND d.trang_thai_dat = ?";
        $params[] = $filterStatus;
    }

    $sql .= " ORDER BY d.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
} catch (Throwable $e) {
    $logHistoryError('SQL_BOOKING_HISTORY', $e->getMessage(), __LINE__);

    // Truy vấn dự phòng đơn giản hơn phòng trường hợp thiếu cột hoặc bảng phụ trên hosting
    try {
        if (isset($pdo) && $pdo) {
            $fallbackSql = "SELECT * FROM dat_san WHERE nguoi_dung_id = ?";
            $fallbackParams = [$userId];
            if ($filterStatus !== '') {
                $fallbackSql .= " AND trang_thai_dat = ?";
                $fallbackParams[] = $filterStatus;
            }
            $fallbackSql .= " ORDER BY id DESC";
            $fbStmt = $pdo->prepare($fallbackSql);
            $fbStmt->execute($fallbackParams);
            $bookings = $fbStmt->fetchAll();
        }
    } catch (Throwable $e2) {
        $refId = $logHistoryError('SQL_BOOKING_HISTORY_FALLBACK', $e2->getMessage(), __LINE__);
        $bookings = [];
        $dbQueryNotice = 'Hiện chưa thể tải dữ liệu lịch sử đặt sân. Vui lòng thử lại sau ít phút. (Mã lỗi: ' . $refId . ')';
    }
}

$totalBookingsCount = count($bookings);

$headerPath = __DIR__ . '/../includes/header.php';
if (file_exists($headerPath)) {
    require_once $headerPath;
} else {
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>' . $safeE($pageTitle) . '</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"></head><body class="bg-light">';
}
?>

<section class="page-hero-bar">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?php echo $baseUrl; ?>/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Lịch sử đặt sân</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="fw-bold text-white mb-1"><i class="bi bi-clock-history text-success me-2"></i>LỊCH SỬ ĐẶT SÂN</h2>
                <p class="text-light text-opacity-75 small mb-0">Theo dõi chi tiết mã đơn #BD16H, trạng thái xác nhận, thông tin thanh toán và lịch thi đấu của bạn</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-white bg-opacity-10 border border-light border-opacity-25 text-white px-3 py-2 rounded-pill">
                    <i class="bi bi-receipt me-1 text-success"></i><?php echo $totalBookingsCount; ?> đơn
                </span>
                <a href="<?php echo $baseUrl; ?>/pages/dat-san.php" class="btn btn-primary-pitch">
                    <i class="bi bi-plus-circle me-1"></i> Đặt sân mới
                </a>
            </div>
        </div>
    </div>
</section>

<div class="container py-4 pb-5">

    <?php if ($dbQueryNotice !== ''): ?>
        <div class="alert alert-danger d-flex align-items-center shadow-sm rounded-4 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
            <div><?php echo $safeE($dbQueryNotice); ?></div>
        </div>
    <?php endif; ?>

    <?php if ($canShowDebug && !empty($pageErrors)): ?>
        <div class="alert alert-warning shadow-sm rounded-4 mb-4">
            <div class="fw-bold mb-1"><i class="bi bi-bug-fill me-1"></i>[DEBUG] Nhật ký lỗi trên trang lịch sử đặt sân:</div>
            <ul class="small mb-0 ps-3">
                <?php foreach ($pageErrors as $errItem): ?>
                    <li>
                        <strong><?php echo $safeE($errItem['ref']); ?></strong>
                        [<?php echo $safeE($errItem['tag']); ?> dòng <?php echo (int)$errItem['line']; ?>]:
                        <?php echo $safeE($errItem['msg']); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- TABS LỌC TRẠNG THÁI -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap gap-2">
                <a href="<?php echo $baseUrl; ?>/pages/lich-su-dat-san.php" class="btn btn-sm <?php echo $filterStatus === '' ? 'btn-success' : 'btn-outline-secondary'; ?> rounded-pill px-3">
                    Tất cả đơn
                </a>
                <a href="<?php echo $baseUrl; ?>/pages/lich-su-dat-san.php?status=<?php echo urlencode('Chờ xác nhận'); ?>" class="btn btn-sm <?php echo $filterStatus === 'Chờ xác nhận' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark'; ?> rounded-pill px-3">
                    Chờ xác nhận
                </a>
                <a href="<?php echo $baseUrl; ?>/pages/lich-su-dat-san.php?status=<?php echo urlencode('Đã xác nhận'); ?>" class="btn btn-sm <?php echo $filterStatus === 'Đã xác nhận' ? 'btn-primary' : 'btn-outline-primary'; ?> rounded-pill px-3">
                    Đã xác nhận
                </a>
                <a href="<?php echo $baseUrl; ?>/pages/lich-su-dat-san.php?status=<?php echo urlencode('Đã hoàn thành'); ?>" class="btn btn-sm <?php echo $filterStatus === 'Đã hoàn thành' ? 'btn-success' : 'btn-outline-success'; ?> rounded-pill px-3">
                    Đã hoàn thành
                </a>
                <a href="<?php echo $baseUrl; ?>/pages/lich-su-dat-san.php?status=<?php echo urlencode('Đã hủy'); ?>" class="btn btn-sm <?php echo $filterStatus === 'Đã hủy' ? 'btn-danger' : 'btn-outline-danger'; ?> rounded-pill px-3">
                    Đã hủy
                </a>
            </div>
        </div>
    </div>

    <!-- DANH SÁCH ĐƠN ĐẶT SÂN -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <?php if (empty($bookings)): ?>
            <div class="p-5 text-center">
                <div class="fs-1 text-muted mb-3"><i class="bi bi-calendar-x"></i></div>
                <?php if ($filterStatus === ''): ?>
                    <h5 class="fw-bold text-navy">Bạn chưa có lịch sử đặt sân nào</h5>
                    <p class="text-muted mb-3">Hãy chọn sân bóng yêu thích và đặt lịch thi đấu ngay hôm nay.</p>
                <?php else: ?>
                    <h5 class="fw-bold text-navy">Không có đơn đặt sân ở trạng thái "<?php echo $safeE($filterStatus); ?>"</h5>
                    <p class="text-muted mb-3">Bạn có thể xem lại toàn bộ đơn đặt sân hoặc đặt thêm lịch mới.</p>
                    <a href="<?php echo $baseUrl; ?>/pages/lich-su-dat-san.php" class="btn btn-outline-secondary mt-2 me-2">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Xem tất cả đơn
                    </a>
                <?php endif; ?>
                <a href="<?php echo $baseUrl; ?>/pages/dat-san.php" class="btn btn-primary-pitch mt-2">
                    <i class="bi bi-calendar-plus me-1"></i> Đặt sân ngay
                </a>
            </div>
        <?php else: ?>
            <!-- Bảng hiển thị trên Desktop & Tablet -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Mã đơn</th>
                            <th>Sân bóng &amp; Địa chỉ</th>
                            <th>Ngày &amp; Giờ đá</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái đơn</th>
                            <th>Thanh toán</th>
                            <th class="text-end pe-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b):
                            $bookingId     = (int)($b['id'] ?? 0);
                            $pitchId       = (int)($b['san_bong_id'] ?? 0);
                            $pitchName     = !empty($b['ten_san']) ? $b['ten_san'] : ('Sân bóng #' . $pitchId);
                            $clusterName   = $b['ten_cum_san'] ?? '';
                            $pitchAddress  = !empty($b['dia_chi_san']) ? $b['dia_chi_san'] : ($b['dia_chi_cum'] ?? '');
                            $pitchType     = $b['ten_loai'] ?? '';
                            $bookingStatus = $b['trang_thai_dat'] ?? 'Chờ xác nhận';
                            $paymentStatus = !empty($b['trang_thai_thanh_toan']) ? $b['trang_thai_thanh_toan'] : 'Chưa thanh toán';
                            $paymentMethod = !empty($b['phuong_thuc_thanh_toan']) ? $b['phuong_thuc_thanh_toan'] : 'Tiền mặt';
                            $canCancel     = ($bookingStatus === 'Chờ xác nhận');
                        ?>
                            <tr>
                                <td class="ps-4 text-nowrap">
                                    <strong class="text-navy">#BD16H<?php echo $bookingId; ?></strong>
                                    <?php if (!empty($b['created_at'])): ?>
                                        <small class="text-muted d-block"><?php echo $safeDate($b['created_at']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($pitchId > 0): ?>
                                        <a href="<?php echo $baseUrl; ?>/pages/chi-tiet-san.php?id=<?php echo $pitchId; ?>" class="fw-bold text-decoration-none text-navy">
                                            <?php echo $safeE($pitchName); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="fw-bold text-navy"><?php echo $safeE($pitchName); ?></span>
                                    <?php endif; ?>
                                    <?php if ($pitchType !== ''): ?>
                                        <span class="badge bg-success-subtle text-success ms-1"><?php echo $safeE($pitchType); ?></span>
                                    <?php endif; ?>
                                    <?php if ($clusterName !== ''): ?>
                                        <small class="text-muted d-block"><i class="bi bi-building me-1"></i><?php echo $safeE($clusterName); ?></small>
                                    <?php endif; ?>
                                    <?php if ($pitchAddress !== ''): ?>
                                        <small class="text-muted d-block"><i class="bi bi-geo-alt text-danger me-1"></i><?php echo $safeE($pitchAddress); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <strong class="text-success"><?php echo $safeTime($b['gio_bat_dau'] ?? ''); ?> - <?php echo $safeTime($b['gio_ket_thuc'] ?? ''); ?></strong>
                                    <small class="text-muted d-block"><i class="bi bi-calendar-event me-1"></i><?php echo $safeDate($b['ngay_dat'] ?? ''); ?></small>
                                </td>
                                <td class="text-nowrap">
                                    <span class="fw-bold text-danger"><?php echo $safeCurrency($b['tong_tien'] ?? 0); ?></span>
                                </td>
                                <td class="text-nowrap">
                                    <?php echo $safeBookingBadge($bookingStatus); ?>
                                </td>
                                <td class="text-nowrap">
                                    <?php echo $safePaymentBadge($paymentStatus); ?>
                                    <small class="text-muted d-block"><?php echo $safeE($paymentMethod); ?></small>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <a href="<?php echo $baseUrl; ?>/pages/chi-tiet-don.php?id=<?php echo $bookingId; ?>" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-eye me-1"></i>Chi tiết
                                        </a>
                                        <?php if ($canCancel): ?>
                                            <form method="POST" action="<?php echo $baseUrl; ?>/actions/process_cancel.php" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn hủy đơn #BD16H<?php echo $bookingId; ?> không?');">
                                                <?php echo $safeCsrfField(); ?>
                                                <input type="hidden" name="booking_id" value="<?php echo $bookingId; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                                    <i class="bi bi-x-circle me-1"></i>Hủy đơn
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Giao diện thẻ (Cards) tối ưu cho Điện thoại -->
            <div class="d-md-none p-3">
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($bookings as $b):
                        $bookingId     = (int)($b['id'] ?? 0);
                        $pitchId       = (int)($b['san_bong_id'] ?? 0);
                        $pitchName     = !empty($b['ten_san']) ? $b['ten_san'] : ('Sân bóng #' . $pitchId);
                        $clusterName   = $b['ten_cum_san'] ?? '';
                        $pitchAddress  = !empty($b['dia_chi_san']) ? $b['dia_chi_san'] : ($b['dia_chi_cum'] ?? '');
                        $bookingStatus = $b['trang_thai_dat'] ?? 'Chờ xác nhận';
                        $paymentStatus = !empty($b['trang_thai_thanh_toan']) ? $b['trang_thai_thanh_toan'] : 'Chưa thanh toán';
                        $paymentMethod = !empty($b['phuong_thuc_thanh_toan']) ? $b['phuong_thuc_thanh_toan'] : 'Tiền mặt';
                        $canCancel     = ($bookingStatus === 'Chờ xác nhận');
                    ?>
                        <div class="border rounded-4 p-3 bg-white shadow-sm">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <strong class="text-navy">#BD16H<?php echo $bookingId; ?></strong>
                                    <?php if (!empty($b['created_at'])): ?>
                                        <small class="text-muted ms-1"><?php echo $safeDate($b['created_at']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <?php echo $safeBookingBadge($bookingStatus); ?>
                            </div>

                            <div class="fw-bold text-navy mb-1">
                                <?php if ($pitchId > 0): ?>
                                    <a href="<?php echo $baseUrl; ?>/pages/chi-tiet-san.php?id=<?php echo $pitchId; ?>" class="text-decoration-none text-navy">
                                        <?php echo $safeE($pitchName); ?>
                                    </a>
                                <?php else: ?>
                                    <?php echo $safeE($pitchName); ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($clusterName !== ''): ?>
                                <div class="small text-muted mb-1"><i class="bi bi-building me-1"></i><?php echo $safeE($clusterName); ?></div>
                            <?php endif; ?>
                            <?php if ($pitchAddress !== ''): ?>
                                <div class="small text-muted mb-2"><i class="bi bi-geo-alt text-danger me-1"></i><?php echo $safeE($pitchAddress); ?></div>
                            <?php endif; ?>

                            <div class="d-flex flex-wrap justify-content-between align-items-center bg-light rounded-3 p-2 mb-2 small">
                                <div>
                                    <i class="bi bi-calendar-event text-success me-1"></i><?php echo $safeDate($b['ngay_dat'] ?? ''); ?>
                                    <span class="mx-1">·</span>
                                    <strong class="text-success"><?php echo $safeTime($b['gio_bat_dau'] ?? ''); ?> - <?php echo $safeTime($b['gio_ket_thuc'] ?? ''); ?></strong>
                                </div>
                                <strong class="text-danger"><?php echo $safeCurrency($b['tong_tien'] ?? 0); ?></strong>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3 small">
                                <span class="text-muted">Thanh toán (<?php echo $safeE($paymentMethod); ?>):</span>
                                <?php echo $safePaymentBadge($paymentStatus); ?>
                            </div>

                            <div class="d-flex gap-2">
                                <a href="<?php echo $baseUrl; ?>/pages/chi-tiet-don.php?id=<?php echo $bookingId; ?>" class="btn btn-outline-secondary btn-sm flex-grow-1">
                                    <i class="bi bi-eye me-1"></i>Xem chi tiết
                                </a>
                                <?php if ($canCancel): ?>
                                    <form method="POST" action="<?php echo $baseUrl; ?>/actions/process_cancel.php" class="flex-grow-1" onsubmit="return confirm('Bạn có chắc chắn muốn hủy đơn #BD16H<?php echo $bookingId; ?> không?');">
                                        <?php echo $safeCsrfField(); ?>
                                        <input type="hidden" name="booking_id" value="<?php echo $bookingId; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                            <i class="bi bi-x-circle me-1"></i>Hủy đơn
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$footerPath = __DIR__ . '/../includes/footer.php';
if (file_exists($footerPath)) {
    require_once $footerPath;
} else {
    echo '</body></html>';
}
?>
