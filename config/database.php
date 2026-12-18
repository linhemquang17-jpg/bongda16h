<?php
/**
 * File cấu hình và kết nối cơ sở dữ liệu MySQL bằng PHP PDO
 * Dự án: Website Đặt Sân Bóng Đá BongDa16h
 * Tương thích: Cả môi trường Localhost (XAMPP) và Hosting (InfinityFree)
 */

// Tự động nhận diện môi trường: Localhost (XAMPP) hay Online (Hosting InfinityFree)
$httpHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$hostNoPort = preg_replace('/:\d+$/', '', $httpHost);
$isLocal = in_array($hostNoPort, ['localhost', '127.0.0.1'], true) || (php_sapi_name() === 'cli');

// Nạp cơ chế ghi log lỗi an toàn (không bật display_errors công khai trên hosting thật)
$errorLoggerFile = __DIR__ . '/../includes/error_logger.php';
if (file_exists($errorLoggerFile)) {
    require_once $errorLoggerFile;
    bongdaRegisterErrorHandlers($isLocal);
} else {
    @ini_set('display_errors', $isLocal ? '1' : '0');
    @ini_set('display_startup_errors', $isLocal ? '1' : '0');
    @ini_set('log_errors', '1');
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

// Nạp file cấu hình bảo mật riêng nếu có (file database.local.php nằm trong .gitignore, không bị đẩy lên Git)
$localConfigFile = __DIR__ . '/database.local.php';
if (file_exists($localConfigFile)) {
    require_once $localConfigFile;
}

// ==============================================================================
// 1. CẤU HÌNH THÔNG SỐ KẾT NỐI DATABASE
// ==============================================================================
if ($isLocal) {
    // --- CẤU HÌNH KHI CHẠY TRÊN XAMPP (MÁY TÍNH CỦA BẠN) ---
    if (!defined('DB_HOST')) define('DB_HOST', '127.0.0.1');
    if (!defined('DB_PORT')) define('DB_PORT', '3306');
    if (!defined('DB_NAME')) define('DB_NAME', 'bongda16h');
    if (!defined('DB_USER')) define('DB_USER', 'root');
    if (!defined('DB_PASS')) define('DB_PASS', '');
    if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

    if (!defined('BASE_URL')) {
        define('BASE_URL', '/bongda16h');
    }
} else {
    // --- CẤU HÌNH KHI UPLOAD LÊN HOSTING INFINITYFREE ---
    // Điền chính xác các thông số trong mục "MySQL Details" của InfinityFree:
    if (!defined('DB_HOST')) define('DB_HOST', 'sql302.infinityfree.com');        // MySQL Host của bạn trên InfinityFree
    if (!defined('DB_PORT')) define('DB_PORT', '3306');
    if (!defined('DB_NAME')) define('DB_NAME', 'if0_43184594_datsan');            // Database của bạn trên InfinityFree
    if (!defined('DB_USER')) define('DB_USER', 'if0_43184594');                   // User MySQL trên InfinityFree
    if (!defined('DB_PASS')) define('DB_PASS', 'linhnay123');                     // Mật khẩu tài khoản hosting InfinityFree
    if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

    if (!defined('BASE_URL')) {
        // Trên hosting, nếu source code đặt thẳng trong thư mục htdocs thì để trống ''
        define('BASE_URL', '');
    }
}

/**
 * Tự động đồng bộ và bảo đảm cấu trúc bảng san_bong (bổ sung an toàn các cột còn thiếu)
 * @param PDO $pdo
 */
function ensureDatabaseSchemaSynced($pdo, $force = false) {
    static $checked = false;
    if ($checked && !$force) return;
    if (!$force && !empty($_SESSION['_db_schema_synced_v1'])) {
        $checked = true;
        return;
    }
    $checked = true;

    try {
        $cols = $pdo->query("SHOW COLUMNS FROM san_bong")->fetchAll(PDO::FETCH_COLUMN);
        if (empty($cols)) return;

        $needsDiaChi = !in_array('dia_chi', $cols);
        $needsLinkMap = !in_array('link_google_map', $cols);
        $needsAvatar = !in_array('hinh_anh_dai_dien', $cols);

        if ($needsDiaChi) {
            $pdo->exec("ALTER TABLE `san_bong` ADD COLUMN `dia_chi` VARCHAR(255) DEFAULT NULL");
        }
        if ($needsLinkMap) {
            $pdo->exec("ALTER TABLE `san_bong` ADD COLUMN `link_google_map` TEXT DEFAULT NULL");
        }
        if ($needsAvatar) {
            $pdo->exec("ALTER TABLE `san_bong` ADD COLUMN `hinh_anh_dai_dien` VARCHAR(255) DEFAULT NULL");
        }

        if ($needsDiaChi || $needsLinkMap) {
            $pdo->exec("
                UPDATE san_bong s JOIN cum_san c ON s.cum_san_id = c.id
                SET s.dia_chi = CASE WHEN (s.dia_chi IS NULL OR s.dia_chi = '') THEN c.dia_chi ELSE s.dia_chi END,
                    s.link_google_map = CASE WHEN (s.link_google_map IS NULL OR s.link_google_map = '') THEN c.link_google_map ELSE s.link_google_map END
            ");
        }

        if ($needsAvatar) {
            $pdo->exec("
                UPDATE san_bong s 
                JOIN (
                    SELECT san_bong_id, url_hinh_anh 
                    FROM hinh_anh_san 
                    WHERE san_bong_id IS NOT NULL AND la_anh_chinh = 1
                ) h ON s.id = h.san_bong_id
                SET s.hinh_anh_dai_dien = h.url_hinh_anh
                WHERE s.hinh_anh_dai_dien IS NULL OR s.hinh_anh_dai_dien = ''
            ");
            $pdo->exec("
                UPDATE san_bong s
                JOIN (
                    SELECT cum_san_id, url_hinh_anh 
                    FROM hinh_anh_san 
                    WHERE cum_san_id IS NOT NULL AND la_anh_chinh = 1
                ) h ON s.cum_san_id = h.cum_san_id
                SET s.hinh_anh_dai_dien = h.url_hinh_anh
                WHERE s.hinh_anh_dai_dien IS NULL OR s.hinh_anh_dai_dien = ''
            ");
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_db_schema_synced_v1'] = true;
        }
    } catch (Throwable $e) {
        if (function_exists('bongdaLogError')) {
            bongdaLogError('SQL_SCHEMA', 'Database schema check notice: ' . $e->getMessage(), __FILE__, __LINE__);
        } else {
            error_log('Database schema check notice: ' . $e->getMessage());
        }
    }
}

/**
 * Khởi tạo và trả về kết nối PDO (Singleton)
 * @return PDO
 * @throws PDOException
 */
function getDBConnection() {
    static $pdoInstance = null;

    if ($pdoInstance === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => true, // Kích hoạt chuẩn bị giả lập để tương thích tốt nhất trên hosting InfinityFree
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        try {
            $pdoInstance = new PDO($dsn, DB_USER, DB_PASS, $options);
            ensureDatabaseSchemaSynced($pdoInstance);
        } catch (Throwable $e) {
            $refId = function_exists('bongdaLogError')
                ? bongdaLogError('DB_CONNECT', $e->getMessage(), __FILE__, __LINE__)
                : 'ERR-DB';

            if (!headers_sent() && php_sapi_name() !== 'cli') {
                http_response_code(503);
            }

            $httpHostCheck = preg_replace('/:\d+$/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? '')));
            $isLocalEnv = in_array($httpHostCheck, ['localhost', '127.0.0.1'], true) || (php_sapi_name() === 'cli');
            $isAdminSession = !empty($_SESSION['user']['vai_tro_id']) && (int)$_SESSION['user']['vai_tro_id'] === 1;

            $detailHtml = '';
            if ($isLocalEnv || $isAdminSession) {
                $safeErr = function_exists('bongdaLogMaskSecrets') ? bongdaLogMaskSecrets($e->getMessage()) : 'Connection failed';
                $detailHtml = '<p style="font-size:13px;color:#6c757d;">Chi tiết kỹ thuật (chỉ hiển thị cho Quản trị/Local): ' . htmlspecialchars($safeErr, ENT_QUOTES, 'UTF-8') . '</p>';
            }

            die(
                '<div style="font-family:sans-serif;padding:30px;max-width:600px;margin:50px auto;border:1px solid #dc3545;border-radius:10px;background:#fff5f5;color:#721c24;">' .
                '<h2 style="margin-top:0;">Không thể kết nối cơ sở dữ liệu!</h2>' .
                '<p>Hệ thống hiện tạm thời không thể kết nối đến máy chủ cơ sở dữ liệu. Vui lòng thử lại sau ít phút hoặc liên hệ Quản trị viên.</p>' .
                '<p style="font-size:13px;">Mã tra cứu sự cố: <strong>' . htmlspecialchars($refId, ENT_QUOTES, 'UTF-8') . '</strong></p>' .
                $detailHtml .
                '</div>'
            );
        }
    }

    return $pdoInstance;
}

// Khởi tạo sẵn biến $pdo để tương thích nếu có code gọi biến $pdo trực tiếp
try {
    $pdo = getDBConnection();
} catch (Throwable $e) {
    // getDBConnection đã xử lý thông báo lỗi an toàn
}

/**
 * Kiểm tra tình trạng kết nối DB
 * @return array
 */
function testDBConnection() {
    try {
        $db = getDBConnection();
        $version = $db->query('SELECT VERSION()')->fetchColumn();
        return [
            'success' => true,
            'message' => 'Kết nối cơ sở dữ liệu thành công',
            'version' => $version
        ];
    } catch (Throwable $e) {
        $safeMsg = function_exists('bongdaLogMaskSecrets') ? bongdaLogMaskSecrets($e->getMessage()) : 'Lỗi kết nối';
        return [
            'success' => false,
            'message' => 'Lỗi kết nối: ' . $safeMsg,
            'version' => null
        ];
    }
}
