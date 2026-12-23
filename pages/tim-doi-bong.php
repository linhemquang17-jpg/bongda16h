<?php
/**
 * Trang Tìm Đối Đá Bóng - Kết nối các đội bóng quanh khu vực sân
 * Dự án: BongDa16h
 * Tương thích: PHP 7.4 / 8.x trên Localhost (XAMPP/Laragon) & Hosting InfinityFree
 */
$pageTitle = 'Tìm Đối Đá Bóng - Kết Nối Đội Bóng Quanh Sân';

// Block debug tạm thời an toàn:
// - Mặc định TẮT hiển thị lỗi trên production (bongda16h.free.nf)
// - Chỉ bật chi tiết lỗi (đã che mật khẩu/DB_USER) khi có ?debug=1 (hoặc ?debug_tim_doi=1) hoặc chạy ở Localhost
$debugParam = (isset($_GET['debug']) && $_GET['debug'] === '1')
    || (isset($_GET['debug_tim_doi']) && $_GET['debug_tim_doi'] === '1');
$httpHostRaw = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$hostNoPort  = preg_replace('/:\d+$/', '', $httpHostRaw);
$isLocalEnv  = in_array($hostNoPort, ['localhost', '127.0.0.1'], true) || (php_sapi_name() === 'cli');

if ($debugParam) {
    @ini_set('display_errors', '0'); // Hiển thị qua hộp debug đã che bí mật, không lộ DB_PASS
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
            echo '<h3 style="margin-top:0;">[DEBUG] Fatal Error trên pages/tim-doi-bong.php</h3>';
            echo '<p><strong>File:</strong> ' . htmlspecialchars(basename((string)$err['file']), ENT_QUOTES, 'UTF-8') . ' (dòng ' . (int)$err['line'] . ')</p>';
            echo '<pre style="white-space:pre-wrap;word-break:break-word;background:#fff;padding:12px;border-radius:6px;border:1px solid #fecaca;">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</pre>';
            echo '</div>';
        }
    });
}

$pageErrors = [];
$pageNotice = '';

/**
 * Che thông tin nhạy cảm (DB_PASS, DB_USER, password=...) trước khi ghi log hoặc hiển thị debug
 */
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

/**
 * Ghi log lỗi an toàn cho trang tìm đối (che thông tin nhạy cảm, trả mã tra cứu)
 */
$logTimDoiError = function ($tag, $msg, $line = 0) use (&$pageErrors, $maskSecrets) {
    $safeMsg = $maskSecrets($msg);
    if (function_exists('bongdaLogError')) {
        $refId = bongdaLogError($tag, $safeMsg, __FILE__, $line);
    } else {
        @error_log("[{$tag}] {$safeMsg} in " . __FILE__ . ":{$line}");
        $refId = 'ERR-' . date('Ymd') . '-LOG';
    }
    $pageErrors[] = [
        'ref'  => $refId,
        'tag'  => $tag,
        'line' => (int)$line,
        'msg'  => $safeMsg
    ];
    return $refId;
};

// Nạp an toàn các file phụ thuộc (kiểm tra file_exists & try/catch tránh trắng trang 500 nếu thiếu file trên hosting)
$depFiles = [
    'database'  => __DIR__ . '/../config/database.php',
    'functions' => __DIR__ . '/../includes/functions.php',
    'auth'      => __DIR__ . '/../includes/auth.php'
];
foreach ($depFiles as $depKey => $depPath) {
    if (!file_exists($depPath)) {
        $logTimDoiError('MISSING_DEP_' . strtoupper($depKey), 'Không tìm thấy file phụ thuộc: ' . basename($depPath), __LINE__);
        continue;
    }
    try {
        require_once $depPath;
    } catch (Throwable $e) {
        $logTimDoiError('REQ_' . strtoupper($depKey), $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')', __LINE__);
    }
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

// Tính lại cờ môi trường sau khi nạp config/database.php
$isLocalEnv = isset($isLocal) ? (bool)$isLocal : $isLocalEnv;
$canShowDebug = $isLocalEnv || $debugParam;

$baseUrl = defined('BASE_URL') ? BASE_URL : '';

// Fallback nội bộ an toàn nếu helper ở includes/functions.php bị thiếu do đồng bộ lệch file
$safeSanitize = function ($val) {
    if (function_exists('sanitize')) {
        return sanitize($val);
    }
    return trim(strip_tags((string)$val));
};

$safeEscape = function ($val) {
    if (function_exists('e')) {
        return e($val);
    }
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
};

$safeFormatDate = function ($dateStr) {
    if (function_exists('formatDate')) {
        return formatDate($dateStr);
    }
    if (empty($dateStr)) {
        return '';
    }
    $ts = strtotime((string)$dateStr);
    return $ts ? date('d/m/Y', $ts) : (string)$dateStr;
};

$safeFormatTime = function ($timeStr) {
    if (function_exists('formatTime')) {
        return formatTime($timeStr);
    }
    $str = (string)($timeStr ?? '');
    return $str !== '' ? substr($str, 0, 5) : '';
};

$safeStartsWithHttp = function ($str) {
    $s = strtolower(ltrim((string)$str));
    return $s !== '' && (strpos($s, 'http://') === 0 || strpos($s, 'https://') === 0);
};

$safeCsrfField = function () use ($safeEscape) {
    if (function_exists('getCsrfField')) {
        return getCsrfField();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . $safeEscape($_SESSION['csrf_token']) . '">';
};

$safeSkillBadge = function ($skill) use ($safeEscape) {
    if (function_exists('renderMatchSkillBadge')) {
        return renderMatchSkillBadge((string)$skill);
    }
    return '<span class="badge bg-success-subtle text-success border border-success px-2 py-1">' . $safeEscape($skill ?: 'Phong trào') . '</span>';
};

$safeStatusBadge = function ($status) use ($safeEscape) {
    if (function_exists('renderMatchStatusBadge')) {
        return renderMatchStatusBadge((string)$status);
    }
    return '<span class="badge bg-primary text-white px-2 py-1">' . $safeEscape($status ?: 'Đang tìm đối') . '</span>';
};

$safeCanManage = function ($post, $user) {
    if (function_exists('canManageMatchPost')) {
        return canManageMatchPost($post, $user);
    }
    if ($user && (int)($user['vai_tro_id'] ?? 0) === 1) {
        return true;
    }
    if ($user && !empty($post['nguoi_dung_id']) && (int)$post['nguoi_dung_id'] === (int)($user['id'] ?? 0)) {
        return true;
    }
    if (!empty($_SESSION['my_posted_match_ids']) && is_array($_SESSION['my_posted_match_ids']) && in_array((int)($post['id'] ?? 0), $_SESSION['my_posted_match_ids'])) {
        return true;
    }
    return false;
};

$safeDistance = function ($lat1, $lon1, $lat2, $lon2) {
    if (function_exists('calculateDistance')) {
        return calculateDistance($lat1, $lon1, $lat2, $lon2);
    }
    return null;
};

// Kết nối DB và lấy phiên người dùng an toàn
$pdo = null;
$currentUser = null;
try {
    if (function_exists('getDBConnection')) {
        $pdo = getDBConnection();
    }
} catch (Throwable $e) {
    $logTimDoiError('DB_TIM_DOI', $e->getMessage(), __LINE__);
}

try {
    if (function_exists('getCurrentUser')) {
        $currentUser = getCurrentUser();
    }
} catch (Throwable $e) {
    $logTimDoiError('AUTH_TIM_DOI', $e->getMessage(), __LINE__);
}

// Tự động bảo đảm bảng tim_doi_bong tồn tại trên hosting (chỉ chạy 1 lần mỗi session, không xóa dữ liệu cũ)
if ($pdo instanceof PDO && empty($_SESSION['_tim_doi_table_ready_v1'])) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            $hasTimDoi = (bool)$pdo->query("SHOW TABLES LIKE 'tim_doi_bong'")->fetchColumn();
            if (!$hasTimDoi) {
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS `tim_doi_bong` (
                      `id` INT(11) NOT NULL AUTO_INCREMENT,
                      `nguoi_dung_id` INT(11) DEFAULT NULL,
                      `cum_san_id` INT(11) DEFAULT NULL,
                      `san_bong_id` INT(11) DEFAULT NULL,
                      `ten_doi` VARCHAR(100) NOT NULL,
                      `anh_dai_dien` VARCHAR(255) DEFAULT NULL,
                      `loai_san` ENUM('Sân 5 người', 'Sân 7 người', 'Sân 11 người') NOT NULL DEFAULT 'Sân 7 người',
                      `khu_vuc` VARCHAR(255) NOT NULL,
                      `kinh_do` DECIMAL(10,8) DEFAULT NULL,
                      `vi_do` DECIMAL(10,8) DEFAULT NULL,
                      `ngay_da` DATE NOT NULL,
                      `gio_da` TIME NOT NULL,
                      `thoi_luong` INT(11) NOT NULL DEFAULT 90,
                      `trinh_do` ENUM('Giao lưu', 'Phong trào', 'Trung bình', 'Khá') NOT NULL DEFAULT 'Phong trào',
                      `mo_ta` TEXT DEFAULT NULL,
                      `nguoi_lien_he` VARCHAR(100) NOT NULL,
                      `so_dien_thoai` VARCHAR(15) NOT NULL,
                      `zalo` VARCHAR(50) DEFAULT NULL,
                      `trang_thai` ENUM('Đang tìm đối', 'Đã tìm được đối', 'Đã hủy') NOT NULL DEFAULT 'Đang tìm đối',
                      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                      `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                      PRIMARY KEY (`id`),
                      KEY `fk_tim_doi_cum_san` (`cum_san_id`),
                      KEY `fk_tim_doi_san_bong` (`san_bong_id`),
                      KEY `fk_tim_doi_nguoi_dung` (`nguoi_dung_id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            }
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_tim_doi_table_ready_v1'] = true;
        }
    } catch (Throwable $e) {
        $logTimDoiError('SCHEMA_TIM_DOI', $e->getMessage(), __LINE__);
    }
}

// Tham số lọc
$sanId     = isset($_GET['san_id']) ? max(0, (int)$_GET['san_id']) : 0;
$cumId     = isset($_GET['cum_id']) ? max(0, (int)$_GET['cum_id']) : 0;
$keyword   = $safeSanitize($_GET['keyword'] ?? '');
$loaiSan   = $safeSanitize($_GET['loai_san'] ?? '');
$trinhDo   = $safeSanitize($_GET['trinh_do'] ?? '');
$ngayDa    = $safeSanitize($_GET['ngay_da'] ?? '');
$trangThai = $safeSanitize($_GET['trang_thai'] ?? 'Đang tìm đối'); // Mặc định chỉ lấy tin đang tìm đối
$radius    = isset($_GET['radius']) ? max(0.0, (float)$_GET['radius']) : 0.0; // Bán kính km

// Xác thực định dạng ngày để tránh lỗi SQL trên MySQL strict mode
if ($ngayDa !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngayDa)) {
    $ngayDa = '';
}

// Thông tin sân đang lọc (nếu có) — bọc try/catch an toàn
$selectedPitch = null;
$selectedCum   = null;

if ($pdo instanceof PDO && $sanId > 0) {
    try {
        $pStmt = $pdo->prepare("
            SELECT s.*, c.ten_cum_san, COALESCE(NULLIF(s.dia_chi, ''), c.dia_chi) AS dia_chi, c.kinh_do, c.vi_do
            FROM san_bong s
            LEFT JOIN cum_san c ON s.cum_san_id = c.id
            WHERE s.id = ?
            LIMIT 1
        ");
        $pStmt->execute([$sanId]);
        $row = $pStmt->fetch();
        if (is_array($row) && !empty($row)) {
            $selectedPitch = $row;
            if (!empty($selectedPitch['cum_san_id'])) {
                $cumId = (int)$selectedPitch['cum_san_id'];
            }
        }
    } catch (Throwable $e) {
        $logTimDoiError('SQL_TIM_DOI_PITCH', $e->getMessage(), __LINE__);
        // Fallback nếu bảng san_bong cũ chưa có cột dia_chi
        try {
            $pFb = $pdo->prepare("
                SELECT s.*, c.ten_cum_san, c.dia_chi, c.kinh_do, c.vi_do
                FROM san_bong s
                LEFT JOIN cum_san c ON s.cum_san_id = c.id
                WHERE s.id = ?
                LIMIT 1
            ");
            $pFb->execute([$sanId]);
            $row = $pFb->fetch();
            if (is_array($row) && !empty($row)) {
                $selectedPitch = $row;
                if (!empty($selectedPitch['cum_san_id'])) {
                    $cumId = (int)$selectedPitch['cum_san_id'];
                }
            }
        } catch (Throwable $e2) {
            $logTimDoiError('SQL_TIM_DOI_PITCH_FB', $e2->getMessage(), __LINE__);
        }
    }
}

if ($pdo instanceof PDO && $cumId > 0 && !$selectedPitch) {
    try {
        $cStmt = $pdo->prepare("SELECT * FROM cum_san WHERE id = ? LIMIT 1");
        $cStmt->execute([$cumId]);
        $row = $cStmt->fetch();
        if (is_array($row) && !empty($row)) {
            $selectedCum = $row;
        }
    } catch (Throwable $e) {
        $logTimDoiError('SQL_TIM_DOI_CUM', $e->getMessage(), __LINE__);
    }
}

// Xây dựng câu truy vấn danh sách tin tìm đối
$rawMatches = [];
if ($pdo instanceof PDO) {
    $sql = "
        SELECT t.*,
               c.ten_cum_san, c.dia_chi AS dia_chi_cum,
               s.ten_san
        FROM tim_doi_bong t
        LEFT JOIN cum_san c ON t.cum_san_id = c.id
        LEFT JOIN san_bong s ON t.san_bong_id = s.id
        WHERE 1=1
    ";
    $params = [];

    // Lọc trạng thái
    if ($trangThai !== '' && $trangThai !== 'all') {
        $sql .= " AND t.trang_thai = ?";
        $params[] = $trangThai;
    }

    // Lọc loại sân
    if ($loaiSan !== '') {
        $sql .= " AND t.loai_san = ?";
        $params[] = $loaiSan;
    }

    // Lọc trình độ
    if ($trinhDo !== '') {
        $sql .= " AND t.trinh_do = ?";
        $params[] = $trinhDo;
    }

    // Lọc ngày đá (dùng date('Y-m-d') qua prepared statement để tương thích cả MySQL & SQLite)
    if ($ngayDa !== '') {
        $sql .= " AND t.ngay_da = ?";
        $params[] = $ngayDa;
    } else {
        $sql .= " AND t.ngay_da >= ?";
        $params[] = date('Y-m-d');
    }

    // Lọc từ khóa
    if ($keyword !== '') {
        $sql .= " AND (t.ten_doi LIKE ? OR t.khu_vuc LIKE ? OR t.mo_ta LIKE ? OR c.ten_cum_san LIKE ?)";
        $kwParam = "%{$keyword}%";
        $params[] = $kwParam;
        $params[] = $kwParam;
        $params[] = $kwParam;
        $params[] = $kwParam;
    }

    // Lọc theo sân bóng / cụm sân nếu có
    if ($sanId > 0 && $radius <= 0) {
        $sql .= " AND (t.san_bong_id = ? OR t.cum_san_id = ?)";
        $params[] = $sanId;
        $params[] = $cumId;
    } elseif ($cumId > 0 && $radius <= 0) {
        $sql .= " AND t.cum_san_id = ?";
        $params[] = $cumId;
    }

    $sql .= " ORDER BY t.ngay_da ASC, t.gio_da ASC";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rawMatches = $stmt->fetchAll();
        if (!is_array($rawMatches)) {
            $rawMatches = [];
        }
    } catch (Throwable $e) {
        $ref = $logTimDoiError('SQL_TIM_DOI', $e->getMessage(), __LINE__);
        $pageNotice = "Không thể tải danh sách kèo giao lưu lúc này (Mã tra cứu: {$ref}). Vui lòng thử lại sau.";
        $rawMatches = [];
    }
}

// Xử lý khoảng cách nếu có tọa độ của sân đang chọn
$matches = [];
$pitchLat = $selectedPitch['vi_do'] ?? ($selectedCum['vi_do'] ?? null);
$pitchLon = $selectedPitch['kinh_do'] ?? ($selectedCum['kinh_do'] ?? null);

foreach ($rawMatches as $m) {
    if (!is_array($m)) {
        continue;
    }
    $dist = null;
    if ($pitchLat && $pitchLon && !empty($m['vi_do']) && !empty($m['kinh_do'])) {
        $dist = $safeDistance($pitchLat, $pitchLon, $m['vi_do'], $m['kinh_do']);
    }
    $m['distance'] = $dist;

    // Nếu lọc theo bán kính (radius > 0)
    if ($radius > 0 && $dist !== null) {
        if ($dist <= $radius) {
            $matches[] = $m;
        }
    } else {
        $matches[] = $m;
    }
}

// Nếu có lọc khoảng cách, sắp xếp theo khoảng cách tăng dần
if ($radius > 0 || ($sanId > 0 && $pitchLat && $pitchLon)) {
    usort($matches, function ($a, $b) {
        if ($a['distance'] === null && $b['distance'] === null) return 0;
        if ($a['distance'] === null) return 1;
        if ($b['distance'] === null) return -1;
        return ($a['distance'] < $b['distance']) ? -1 : (($a['distance'] > $b['distance']) ? 1 : 0);
    });
}

// Lấy danh sách cụm sân & sân để điền vào form đăng tin (bọc try/catch đầy đủ)
$allCumSan  = [];
$allSanBong = [];
if ($pdo instanceof PDO) {
    try {
        $allCumSan = $pdo->query("SELECT id, ten_cum_san, dia_chi FROM cum_san ORDER BY id ASC")->fetchAll();
        if (!is_array($allCumSan)) {
            $allCumSan = [];
        }
    } catch (Throwable $e) {
        $logTimDoiError('SQL_TIM_DOI_ALL_CUM', $e->getMessage(), __LINE__);
        $allCumSan = [];
    }

    try {
        $allSanBong = $pdo->query("SELECT id, ten_san, cum_san_id FROM san_bong ORDER BY cum_san_id, id")->fetchAll();
        if (!is_array($allSanBong)) {
            $allSanBong = [];
        }
    } catch (Throwable $e) {
        $logTimDoiError('SQL_TIM_DOI_ALL_SAN', $e->getMessage(), __LINE__);
        $allSanBong = [];
    }
}

$defaultAvatarUrl = 'https://images.unsplash.com/photo-1508098682722-e99c43a406b2?auto=format&fit=crop&w=400&q=80';

$headerPath = __DIR__ . '/../includes/header.php';
$headerLoaded = false;
if (file_exists($headerPath) && function_exists('str_contains') && function_exists('str_ends_with') && function_exists('e') && function_exists('getCurrentUser')) {
    try {
        require_once $headerPath;
        $headerLoaded = true;
    } catch (Throwable $e) {
        $logTimDoiError('REQ_HEADER', $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')', __LINE__);
    }
} elseif (!file_exists($headerPath)) {
    $logTimDoiError('MISSING_HEADER', 'Không tìm thấy includes/header.php', __LINE__);
}

if (!$headerLoaded):
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $safeEscape($pageTitle); ?> - BongDa16h</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo $safeEscape($baseUrl); ?>/assets/css/style.css">
</head>
<body>
<?php endif; ?>

<section class="page-hero-bar">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?php echo $baseUrl; ?>/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Tìm đối đá bóng</li>
            </ol>
        </nav>
        <h2 class="fw-bold text-white mb-1"><i class="bi bi-people-fill text-success me-2"></i>Tìm Đối Đá Bóng Quanh Khu Vực</h2>
        <p class="text-light text-opacity-75 small mb-0">Kết nối đội bóng cùng trình độ, lọc theo khu vực, bán kính gần sân và ghép trận giao lưu nhanh chóng</p>
    </div>
</section>

<div class="container pb-5">

    <?php if (function_exists('renderFlash')) { renderFlash(); } ?>

    <?php if ($pageNotice !== ''): ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-4 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $safeEscape($pageNotice); ?>
        </div>
    <?php endif; ?>

    <?php if ($canShowDebug && !empty($pageErrors)): ?>
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4 alert-permanent">
            <div class="fw-bold mb-1"><i class="bi bi-bug-fill me-1"></i> Thông tin Debug tạm thời (đã che mật khẩu DB — chỉ hiện khi Localhost hoặc có <code>?debug=1</code>):</div>
            <ul class="small mb-0">
                <?php foreach ($pageErrors as $errItem): ?>
                    <li><code>[<?php echo $safeEscape($errItem['ref']); ?>] [<?php echo $safeEscape($errItem['tag']); ?>] (dòng <?php echo (int)($errItem['line'] ?? 0); ?>): <?php echo $safeEscape($errItem['msg']); ?></code></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php elseif ($debugParam && empty($pageErrors)): ?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4 alert-permanent">
            <i class="bi bi-check-circle-fill me-1"></i> Debug: Không ghi nhận exception/lỗi PHP/SQL nào trên <code>pages/tim-doi-bong.php</code>. (PHP <?php echo $safeEscape(PHP_VERSION); ?> | Số tin tải được: <?php echo count($matches); ?> | Cụm sân: <?php echo count($allCumSan); ?> | Sân: <?php echo count($allSanBong); ?>)
        </div>
    <?php endif; ?>

    <!-- BANNER TIÊU ĐỀ & NÚT ĐĂNG TIN -->
    <div class="card border-0 rounded-4 p-4 p-lg-5 mb-4 shadow-sm" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #064e3b 100%); color: white;">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge bg-success px-3 py-2 rounded-pill fs-6 mb-2">
                    <i class="bi bi-broadcast me-1"></i> Cộng Đồng Giao Lưu Bóng Đá
                </span>
                <h1 class="fw-bold mb-2 display-6">Tìm Đối Đá Bóng Quanh Sân</h1>
                <p class="text-light text-opacity-75 mb-0 fs-6">
                    Kết nối nhanh chóng giữa các đội bóng đang thiếu đối tác thi đấu. Dễ dàng tìm đội cùng trình độ, giao lưu học hỏi, chia sẻ tiền sân và nâng cao sức khỏe!
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <button type="button" class="btn btn-success btn-lg px-4 py-3 fw-bold shadow rounded-pill" data-bs-toggle="modal" data-bs-target="#addMatchModal">
                    <i class="bi bi-plus-circle-fill me-2"></i> Đăng Tin Tìm Đối Ngay
                </button>
            </div>
        </div>
    </div>

    <!-- BANNER KHI ĐANG LỌC QUANH SÂN CỤ THỂ -->
    <?php if ($selectedPitch || $selectedCum): ?>
        <div class="alert alert-info border-info d-flex flex-wrap align-items-center justify-content-between rounded-4 p-3 mb-4 shadow-sm">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary text-white rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="bi bi-geo-alt-fill fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0 text-navy">
                        ⚽ Đang tìm đối quanh:
                        <?php
                        if ($selectedPitch) {
                            $pName = (string)($selectedPitch['ten_san'] ?? '');
                            $cName = (string)($selectedPitch['ten_cum_san'] ?? '');
                            echo $safeEscape($cName !== '' ? "{$pName} ({$cName})" : $pName);
                        } else {
                            echo $safeEscape($selectedCum['ten_cum_san'] ?? '');
                        }
                        ?>
                    </h6>
                    <small class="text-muted">
                        Địa chỉ: <?php echo $safeEscape($selectedPitch ? ($selectedPitch['dia_chi'] ?? '') : ($selectedCum['dia_chi'] ?? '')); ?>
                    </small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
                <a href="<?php echo $baseUrl; ?>/pages/tim-doi-bong.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x-circle me-1"></i> Xem tất cả khu vực
                </a>
                <?php if ($selectedPitch): ?>
                    <a href="<?php echo $baseUrl; ?>/pages/chi-tiet-san.php?id=<?php echo (int)($selectedPitch['id'] ?? $sanId); ?>" class="btn btn-sm btn-primary-pitch">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại chi tiết sân
                    </a>
                <?php elseif ($selectedCum): ?>
                    <a href="<?php echo $baseUrl; ?>/pages/chi-tiet-cum-san.php?id=<?php echo (int)($selectedCum['id'] ?? $cumId); ?>" class="btn btn-sm btn-primary-pitch">
                        <i class="bi bi-arrow-left me-1"></i> Quay lại cụm sân
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- BỘ LỌC TÌM KIẾM -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <form action="<?php echo $baseUrl; ?>/pages/tim-doi-bong.php" method="GET" class="row g-3">
            <?php if ($sanId > 0): ?>
                <input type="hidden" name="san_id" value="<?php echo (int)$sanId; ?>">
            <?php endif; ?>
            <?php if ($cumId > 0): ?>
                <input type="hidden" name="cum_id" value="<?php echo (int)$cumId; ?>">
            <?php endif; ?>

            <!-- Từ khóa -->
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Từ khóa tìm kiếm</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="keyword" class="form-control" placeholder="Tên đội, khu vực, ghi chú..." value="<?php echo $safeEscape($keyword); ?>">
                </div>
            </div>

            <!-- Loại sân -->
            <div class="col-md-2 col-6">
                <label class="form-label small fw-semibold">Quy mô sân</label>
                <select name="loai_san" class="form-select">
                    <option value="">Tất cả quy mô</option>
                    <option value="Sân 5 người" <?php echo $loaiSan === 'Sân 5 người' ? 'selected' : ''; ?>>Sân 5 người</option>
                    <option value="Sân 7 người" <?php echo $loaiSan === 'Sân 7 người' ? 'selected' : ''; ?>>Sân 7 người</option>
                    <option value="Sân 11 người" <?php echo $loaiSan === 'Sân 11 người' ? 'selected' : ''; ?>>Sân 11 người</option>
                </select>
            </div>

            <!-- Trình độ -->
            <div class="col-md-2 col-6">
                <label class="form-label small fw-semibold">Trình độ đội</label>
                <select name="trinh_do" class="form-select">
                    <option value="">Mọi trình độ</option>
                    <option value="Giao lưu" <?php echo $trinhDo === 'Giao lưu' ? 'selected' : ''; ?>>Giao lưu nhẹ nhàng</option>
                    <option value="Phong trào" <?php echo $trinhDo === 'Phong trào' ? 'selected' : ''; ?>>Phong trào</option>
                    <option value="Trung bình" <?php echo $trinhDo === 'Trung bình' ? 'selected' : ''; ?>>Trung bình</option>
                    <option value="Khá" <?php echo $trinhDo === 'Khá' ? 'selected' : ''; ?>>Khá / Cọ xát</option>
                </select>
            </div>

            <!-- Ngày đá -->
            <div class="col-md-2 col-6">
                <label class="form-label small fw-semibold">Ngày thi đấu</label>
                <input type="date" name="ngay_da" class="form-control" value="<?php echo $safeEscape($ngayDa); ?>">
            </div>

            <!-- Bán kính nếu có sân -->
            <?php if ($selectedPitch || $selectedCum): ?>
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold">Bán kính quanh sân</label>
                    <select name="radius" class="form-select">
                        <option value="0" <?php echo $radius == 0 ? 'selected' : ''; ?>>Tại sân / Tất cả</option>
                        <option value="3" <?php echo $radius == 3 ? 'selected' : ''; ?>>Dưới 3 km</option>
                        <option value="5" <?php echo $radius == 5 ? 'selected' : ''; ?>>Dưới 5 km</option>
                        <option value="10" <?php echo $radius == 10 ? 'selected' : ''; ?>>Dưới 10 km</option>
                        <option value="20" <?php echo $radius == 20 ? 'selected' : ''; ?>>Dưới 20 km</option>
                    </select>
                </div>
            <?php else: ?>
                <!-- Trạng thái tin -->
                <div class="col-md-2 col-6">
                    <label class="form-label small fw-semibold">Trạng thái</label>
                    <select name="trang_thai" class="form-select">
                        <option value="Đang tìm đối" <?php echo $trangThai === 'Đang tìm đối' ? 'selected' : ''; ?>>Đang tìm đối</option>
                        <option value="Đã tìm được đối" <?php echo $trangThai === 'Đã tìm được đối' ? 'selected' : ''; ?>>Đã tìm được đối</option>
                        <option value="all" <?php echo $trangThai === 'all' ? 'selected' : ''; ?>>Tất cả trạng thái</option>
                    </select>
                </div>
            <?php endif; ?>

            <!-- Nút Lọc & Đặt lại -->
            <div class="col-md-1 col-12 d-flex align-items-end gap-1">
                <button type="submit" class="btn btn-primary-pitch w-100" title="Tìm kiếm">
                    <i class="bi bi-funnel"></i>
                </button>
                <a href="<?php echo $baseUrl; ?>/pages/tim-doi-bong.php" class="btn btn-outline-secondary" title="Đặt lại bộ lọc">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- DANH SÁCH TIN TÌM ĐỐI -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0 text-navy">
            Danh Sách Kèo Giao Lưu (<?php echo count($matches); ?> tin phù hợp)
        </h5>
        <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#addMatchModal">
            <i class="bi bi-plus-lg me-1"></i> Đăng tin mới
        </button>
    </div>

    <?php if (empty($matches)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center my-4">
            <div class="display-3 text-muted mb-3"><i class="bi bi-emoji-smile"></i></div>
            <h4 class="fw-bold text-navy">Chưa có đội bóng nào phù hợp với bộ lọc hiện tại</h4>
            <p class="text-muted mx-auto mb-4" style="max-width: 500px;">
                Bạn có thể mở rộng bán kính tìm kiếm, chọn ngày thi đấu khác hoặc trở thành người đầu tiên đăng tin tìm đối tại khu vực này!
            </p>
            <div>
                <button type="button" class="btn btn-success px-4 py-2 rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#addMatchModal">
                    <i class="bi bi-plus-circle me-1"></i> Đăng Tin Tìm Đối Ngay Bây Giờ
                </button>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($matches as $m):
                $matchId     = (int)($m['id'] ?? 0);
                $tenDoi      = (string)($m['ten_doi'] ?? 'Đội bóng');
                $anhDaiDien  = !empty($m['anh_dai_dien']) ? (string)$m['anh_dai_dien'] : $defaultAvatarUrl;
                $loaiSanItem = (string)($m['loai_san'] ?? 'Sân 7 người');
                $trinhDoItem = (string)($m['trinh_do'] ?? 'Phong trào');
                $trangThaiItem = (string)($m['trang_thai'] ?? 'Đang tìm đối');
                $ngayDaItem  = (string)($m['ngay_da'] ?? '');
                $gioDaItem   = $safeFormatTime($m['gio_da'] ?? '');
                $thoiLuongItem = (int)($m['thoi_luong'] ?? 90);
                $diaDiemItem = !empty($m['ten_cum_san']) ? (string)$m['ten_cum_san'] : (string)($m['khu_vuc'] ?? 'Chưa cập nhật');
                $diaChiCum   = (string)($m['dia_chi_cum'] ?? '');
                $moTaItem    = (string)($m['mo_ta'] ?? '');
                $nguoiLienHe = (string)($m['nguoi_lien_he'] ?? 'Đội trưởng');
                $sdtItem     = (string)($m['so_dien_thoai'] ?? '');
                $zaloRaw     = trim((string)($m['zalo'] ?? ''));
                $zaloUrl     = '';
                if ($zaloRaw !== '') {
                    if ($safeStartsWithHttp($zaloRaw)) {
                        $zaloUrl = $zaloRaw;
                    } else {
                        $zaloDigits = preg_replace('/[^0-9]/', '', $zaloRaw);
                        if ($zaloDigits !== '') {
                            $zaloUrl = "https://zalo.me/{$zaloDigits}";
                        }
                    }
                }
                $canManage = $safeCanManage($m, $currentUser);
            ?>
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100 p-4 transition-hover" style="border-left: 5px solid #10b981 !important;">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?php echo $safeEscape($anhDaiDien); ?>"
                                     alt="<?php echo $safeEscape($tenDoi); ?>"
                                     class="rounded-circle object-fit-cover border shadow-sm"
                                     style="width: 56px; height: 56px;">
                                <div>
                                    <h5 class="fw-bold text-navy mb-1"><?php echo $safeEscape($tenDoi); ?></h5>
                                    <div class="d-flex flex-wrap gap-1">
                                        <span class="badge bg-success-subtle text-success border border-success"><?php echo $safeEscape($loaiSanItem); ?></span>
                                        <?php echo $safeSkillBadge($trinhDoItem); ?>
                                        <?php echo $safeStatusBadge($trangThaiItem); ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Menu quản lý (nếu có quyền) -->
                            <?php if ($canManage): ?>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light rounded-circle" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <?php if ($trangThaiItem === 'Đang tìm đối'): ?>
                                            <li>
                                                <form action="<?php echo $baseUrl; ?>/actions/process_tim_doi.php" method="POST">
                                                    <?php echo $safeCsrfField(); ?>
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?php echo $matchId; ?>">
                                                    <input type="hidden" name="trang_thai" value="Đã tìm được đối">
                                                    <button type="submit" class="dropdown-item text-primary">
                                                        <i class="bi bi-check2-circle me-2"></i> Đánh dấu: Đã có đối
                                                    </button>
                                                </form>
                                            </li>
                                        <?php else: ?>
                                            <li>
                                                <form action="<?php echo $baseUrl; ?>/actions/process_tim_doi.php" method="POST">
                                                    <?php echo $safeCsrfField(); ?>
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?php echo $matchId; ?>">
                                                    <input type="hidden" name="trang_thai" value="Đang tìm đối">
                                                    <button type="submit" class="dropdown-item text-success">
                                                        <i class="bi bi-broadcast me-2"></i> Đăng tìm đối lại
                                                    </button>
                                                </form>
                                            </li>
                                        <?php endif; ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form action="<?php echo $baseUrl; ?>/actions/process_tim_doi.php" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa tin này không?');">
                                                <?php echo $safeCsrfField(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $matchId; ?>">
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="bi bi-trash me-2"></i> Xóa tin này
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Thông tin chi tiết trận đấu -->
                        <div class="row g-2 mb-3 py-2 bg-light rounded-3 px-3">
                            <div class="col-sm-6">
                                <small class="text-muted d-block"><i class="bi bi-calendar-event text-primary me-1"></i> Ngày &amp; Giờ đá:</small>
                                <strong class="text-dark"><?php echo $safeEscape($safeFormatDate($ngayDaItem)); ?><?php echo $gioDaItem !== '' ? ' lúc ' . $safeEscape($gioDaItem) : ''; ?></strong>
                                <span class="badge bg-secondary-subtle text-secondary small"><?php echo $thoiLuongItem; ?> phút</span>
                            </div>
                            <div class="col-sm-6">
                                <small class="text-muted d-block"><i class="bi bi-geo-alt text-danger me-1"></i> Khu vực / Sân:</small>
                                <strong class="text-dark text-truncate d-block" title="<?php echo $safeEscape($diaDiemItem); ?>">
                                    <?php echo $safeEscape($diaDiemItem); ?>
                                </strong>
                            </div>
                        </div>

                        <!-- Khoảng cách nếu có tọa độ GPS hợp lệ -->
                        <?php if (isset($m['distance']) && $m['distance'] !== null): ?>
                            <div class="mb-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary">
                                    <i class="bi bi-compass me-1"></i> Cách sân chọn ~<?php echo $safeEscape($m['distance']); ?> km
                                </span>
                            </div>
                        <?php endif; ?>

                        <!-- Mô tả / Yêu cầu -->
                        <?php if ($moTaItem !== ''): ?>
                            <p class="text-secondary small mb-3">
                                <?php echo nl2br($safeEscape($moTaItem)); ?>
                            </p>
                        <?php endif; ?>

                        <!-- Thông tin liên hệ & Nút bấm -->
                        <div class="mt-auto pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <small class="text-muted d-block">Liên hệ:</small>
                                <span class="fw-bold text-navy"><?php echo $safeEscape($nguoiLienHe); ?></span>
                            </div>

                            <div class="d-flex gap-2">
                                <!-- Nút gọi điện thoại -->
                                <?php if ($sdtItem !== ''): ?>
                                    <a href="tel:<?php echo $safeEscape($sdtItem); ?>" class="btn btn-sm btn-outline-success px-3 py-2">
                                        <i class="bi bi-telephone-fill me-1"></i> <?php echo $safeEscape($sdtItem); ?>
                                    </a>
                                <?php endif; ?>

                                <!-- Nút Zalo -->
                                <?php if ($zaloUrl !== ''): ?>
                                    <a href="<?php echo $safeEscape($zaloUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary px-3 py-2" title="Nhắn tin qua Zalo">
                                        <i class="bi bi-chat-dots-fill me-1"></i> Zalo
                                    </a>
                                <?php endif; ?>

                                <!-- Nút chi tiết Modal -->
                                <button type="button" class="btn btn-sm btn-light border px-2 py-2" data-bs-toggle="modal" data-bs-target="#matchModal<?php echo $matchId; ?>">
                                    <i class="bi bi-info-circle"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MODAL CHI TIẾT TRẬN ĐẤU -->
                <div class="modal fade" id="matchModal<?php echo $matchId; ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow rounded-4">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold text-navy">Chi Tiết Kèo Giao Lưu</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="text-center mb-4">
                                    <img src="<?php echo $safeEscape($anhDaiDien); ?>"
                                         class="rounded-circle object-fit-cover border shadow-sm mb-2" style="width: 72px; height: 72px;" alt="<?php echo $safeEscape($tenDoi); ?>">
                                    <h4 class="fw-bold text-navy mb-1"><?php echo $safeEscape($tenDoi); ?></h4>
                                    <div class="d-flex justify-content-center gap-1 flex-wrap">
                                        <span class="badge bg-success"><?php echo $safeEscape($loaiSanItem); ?></span>
                                        <?php echo $safeSkillBadge($trinhDoItem); ?>
                                        <?php echo $safeStatusBadge($trangThaiItem); ?>
                                    </div>
                                </div>

                                <ul class="list-group list-group-flush mb-4">
                                    <li class="list-group-item px-0 d-flex justify-content-between">
                                        <span class="text-muted"><i class="bi bi-calendar-event me-2"></i>Ngày thi đấu:</span>
                                        <strong class="text-navy"><?php echo $safeEscape($safeFormatDate($ngayDaItem)); ?></strong>
                                    </li>
                                    <li class="list-group-item px-0 d-flex justify-content-between">
                                        <span class="text-muted"><i class="bi bi-clock me-2"></i>Giờ bắt đầu:</span>
                                        <strong class="text-navy"><?php echo $safeEscape($gioDaItem); ?> (Thời lượng: <?php echo $thoiLuongItem; ?> phút)</strong>
                                    </li>
                                    <li class="list-group-item px-0 d-flex justify-content-between">
                                        <span class="text-muted"><i class="bi bi-geo-alt me-2"></i>Khu vực / Cụm sân:</span>
                                        <strong class="text-navy text-end"><?php echo $safeEscape($diaDiemItem); ?></strong>
                                    </li>
                                    <?php if ($diaChiCum !== ''): ?>
                                        <li class="list-group-item px-0 d-flex justify-content-between">
                                            <span class="text-muted"><i class="bi bi-map me-2"></i>Địa chỉ sân:</span>
                                            <small class="text-muted text-end" style="max-width: 250px;"><?php echo $safeEscape($diaChiCum); ?></small>
                                        </li>
                                    <?php endif; ?>
                                    <li class="list-group-item px-0 d-flex justify-content-between">
                                        <span class="text-muted"><i class="bi bi-person me-2"></i>Người liên hệ:</span>
                                        <strong class="text-navy"><?php echo $safeEscape($nguoiLienHe); ?></strong>
                                    </li>
                                    <li class="list-group-item px-0 d-flex justify-content-between">
                                        <span class="text-muted"><i class="bi bi-telephone me-2"></i>Số điện thoại:</span>
                                        <a href="tel:<?php echo $safeEscape($sdtItem); ?>" class="fw-bold text-success text-decoration-none"><?php echo $safeEscape($sdtItem); ?></a>
                                    </li>
                                </ul>

                                <?php if ($moTaItem !== ''): ?>
                                    <div class="mb-4">
                                        <h6 class="fw-bold text-navy mb-2">Lời nhắn từ đội bóng:</h6>
                                        <div class="p-3 bg-light rounded-3 text-secondary small">
                                            <?php echo nl2br($safeEscape($moTaItem)); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid gap-2">
                                    <?php if ($sdtItem !== ''): ?>
                                        <a href="tel:<?php echo $safeEscape($sdtItem); ?>" class="btn btn-success py-2 fw-semibold">
                                            <i class="bi bi-telephone-fill me-2"></i> Gọi Điện Ngay Cho Đội Trưởng
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($zaloUrl !== ''): ?>
                                        <a href="<?php echo $safeEscape($zaloUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary py-2 fw-semibold">
                                            <i class="bi bi-chat-dots-fill me-2"></i> Nhắn Tin Trực Tiếp Qua Zalo
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL ĐĂNG TIN TÌM ĐỐI -->
<div class="modal fade" id="addMatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom p-4">
                <h5 class="modal-title fw-bold text-navy">
                    <i class="bi bi-megaphone-fill text-success me-2"></i> Đăng Tin Tìm Đối Thủ Đá Bóng
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="<?php echo $baseUrl; ?>/actions/process_tim_doi.php" method="POST">
                <?php echo $safeCsrfField(); ?>
                <input type="hidden" name="action" value="add">
                <?php if ($sanId > 0): ?>
                    <input type="hidden" name="san_bong_id" value="<?php echo (int)$sanId; ?>">
                <?php endif; ?>

                <div class="modal-body p-4">
                    <div class="alert alert-success d-flex align-items-center small mb-4 py-2">
                        <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                        <div>Điền đầy đủ thông tin để các đội bóng quanh khu vực dễ dàng liên hệ và sắp xếp trận đấu nhanh nhất!</div>
                    </div>

                    <div class="row g-3">
                        <!-- Tên đội bóng -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tên đội bóng của bạn <span class="text-danger">*</span></label>
                            <input type="text" name="ten_doi" class="form-control" placeholder="Ví dụ: FC Anh Em, FC Văn Phòng..." required>
                        </div>

                        <!-- Quy mô sân -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Quy mô sân mong muốn <span class="text-danger">*</span></label>
                            <select name="loai_san" class="form-select" required>
                                <option value="Sân 7 người" selected>Sân 7 người (Phổ biến)</option>
                                <option value="Sân 5 người">Sân 5 người</option>
                                <option value="Sân 11 người">Sân 11 người</option>
                            </select>
                        </div>

                        <!-- Cụm sân / Sân bóng dự kiến -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Cụm sân thi đấu dự kiến</label>
                            <select name="cum_san_id" class="form-select">
                                <option value="">-- Chưa chốt cụm sân cụ thể --</option>
                                <?php foreach ($allCumSan as $c): ?>
                                    <option value="<?php echo (int)($c['id'] ?? 0); ?>" <?php echo $cumId === (int)($c['id'] ?? 0) ? 'selected' : ''; ?>>
                                        <?php echo $safeEscape($c['ten_cum_san'] ?? ''); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Khu vực mong muốn -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Khu vực muốn đá <span class="text-danger">*</span></label>
                            <input type="text" name="khu_vuc" class="form-control"
                                   value="<?php echo $safeEscape($selectedPitch['dia_chi'] ?? ($selectedCum['dia_chi'] ?? '')); ?>"
                                   placeholder="Ví dụ: Bến Thủy, Hưng Dũng, TP Vinh..." required>
                        </div>

                        <!-- Ngày đá -->
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Ngày dự kiến đá <span class="text-danger">*</span></label>
                            <input type="date" name="ngay_da" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <!-- Giờ đá -->
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Giờ bắt đầu <span class="text-danger">*</span></label>
                            <input type="time" name="gio_da" class="form-control" value="17:30" required>
                        </div>

                        <!-- Thời lượng -->
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Thời lượng trận</label>
                            <select name="thoi_luong" class="form-select">
                                <option value="60">60 phút (1 tiếng)</option>
                                <option value="90" selected>90 phút (1.5 tiếng)</option>
                                <option value="120">120 phút (2 tiếng)</option>
                            </select>
                        </div>

                        <!-- Trình độ đội -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Trình độ đội bóng của bạn <span class="text-danger">*</span></label>
                            <select name="trinh_do" class="form-select" required>
                                <option value="Giao lưu">Giao lưu (Vui vẻ, nhẹ nhàng, không va chạm)</option>
                                <option value="Phong trào" selected>Phong trào (Đá thường xuyên, thể lực trung bình)</option>
                                <option value="Trung bình">Trung bình (Có chiến thuật, cọ xát tốt)</option>
                                <option value="Khá">Khá (Tập luyện đều, đá giải phong trào)</option>
                            </select>
                        </div>

                        <!-- Ảnh logo / đại diện đội -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Link ảnh đại diện đội (Không bắt buộc)</label>
                            <input type="url" name="anh_dai_dien" class="form-control" placeholder="https://...">
                        </div>

                        <!-- Tên người liên hệ -->
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Người liên hệ <span class="text-danger">*</span></label>
                            <input type="text" name="nguoi_lien_he" class="form-control"
                                   value="<?php echo $safeEscape($currentUser['ho_ten'] ?? ''); ?>"
                                   placeholder="Tên đội trưởng..." required>
                        </div>

                        <!-- SĐT -->
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Số điện thoại liên hệ <span class="text-danger">*</span></label>
                            <input type="tel" name="so_dien_thoai" class="form-control"
                                   value="<?php echo $safeEscape($currentUser['so_dien_thoai'] ?? ''); ?>"
                                   placeholder="0981 123 456" required>
                        </div>

                        <!-- Zalo -->
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Zalo liên hệ (Nếu có)</label>
                            <input type="text" name="zalo" class="form-control"
                                   value="<?php echo $safeEscape($currentUser['so_dien_thoai'] ?? ''); ?>"
                                   placeholder="SĐT hoặc link Zalo">
                        </div>

                        <!-- Mô tả & Yêu cầu -->
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Nội dung giới thiệu &amp; Thỏa thuận</label>
                            <textarea name="mo_ta" class="form-control" rows="3"
                                      placeholder="Ví dụ: Đội văn phòng đá giao lưu rèn luyện sức khỏe, chia tiền sân nước 50/50. Cần tìm đội đá đẹp, không cay cú..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Hủy bỏ</button>
                    <button type="submit" class="btn btn-success px-4 fw-bold">
                        <i class="bi bi-send-fill me-1"></i> Xác Nhận Đăng Tin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$footerPath = __DIR__ . '/../includes/footer.php';
$footerLoaded = false;
if ($headerLoaded && file_exists($footerPath)) {
    try {
        require_once $footerPath;
        $footerLoaded = true;
    } catch (Throwable $e) {
        $logTimDoiError('REQ_FOOTER', $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')', __LINE__);
    }
}
if (!$footerLoaded):
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php endif; ?>
