<?php
/**
 * Cơ chế ghi nhật ký lỗi PHP / SQL an toàn cho môi trường Hosting InfinityFree & Localhost
 * - Không bao giờ ghi hoặc hiển thị mật khẩu Database / thông tin nhạy cảm
 * - Ghi log vào thư mục logs/php_errors.log (được bảo vệ bằng logs/.htaccess)
 * - Không hiển thị stack trace hay lỗi chi tiết cho người dùng công khai trên production
 * Dự án: BongDa16h
 */

if (!function_exists('bongdaLogMaskSecrets')) {
    /**
     * Ẩn toàn bộ mật khẩu hoặc thông tin nhạy cảm trước khi ghi log hoặc hiển thị
     */
    function bongdaLogMaskSecrets($text) {
        $str = (string)$text;
        $secrets = [];

        if (defined('DB_PASS') && DB_PASS !== '') {
            $secrets[] = DB_PASS;
        }
        if (defined('DB_USER') && DB_USER !== '' && strlen(DB_USER) >= 4) {
            $secrets[] = DB_USER;
        }

        foreach ($secrets as $sec) {
            $str = str_replace($sec, '***MASKED***', $str);
        }

        // Che mật khẩu trong chuỗi kết nối hoặc tham số password=...
        $str = preg_replace('/(password|passwd|pwd|pass)\s*[:=]\s*[^\s;,&\'"\)]+/i', '$1=***MASKED***', $str);
        return $str;
    }
}

if (!function_exists('bongdaGetErrorLogPath')) {
    /**
     * Đường dẫn file log lỗi an toàn trong dự án
     */
    function bongdaGetErrorLogPath() {
        $rootDir = dirname(__DIR__);
        $logDir  = $rootDir . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $htaccess = $logDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_dir($logDir) && !file_exists($htaccess)) {
            @file_put_contents(
                $htaccess,
                "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\nOptions -Indexes\n"
            );
        }
        return $logDir . DIRECTORY_SEPARATOR . 'php_errors.log';
    }
}

if (!function_exists('bongdaLogError')) {
    /**
     * Ghi 1 dòng log lỗi an toàn kèm mã tham chiếu lỗi (Error Ref ID)
     * @return string Mã tham chiếu lỗi (vd: ERR-20261218-A1B2C3)
     */
    function bongdaLogError($level, $message, $file = '', $line = 0, array $context = []) {
        $refId = 'ERR-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
        $uri   = $_SERVER['REQUEST_URI'] ?? (php_sapi_name() === 'cli' ? 'CLI' : '/');
        $safeMsg  = bongdaLogMaskSecrets($message);
        $safeFile = bongdaLogMaskSecrets($file);

        $ctxStr = '';
        if (!empty($context)) {
            $safeCtx = [];
            foreach ($context as $k => $v) {
                $safeCtx[$k] = bongdaLogMaskSecrets(is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE));
            }
            $ctxStr = ' | ctx=' . json_encode($safeCtx, JSON_UNESCAPED_UNICODE);
        }

        $entry = sprintf(
            "[%s] [%s] [%s] %s in %s:%d | uri=%s%s\n",
            date('Y-m-d H:i:s'),
            strtoupper((string)$level),
            $refId,
            $safeMsg,
            $safeFile ?: 'unknown',
            (int)$line,
            bongdaLogMaskSecrets($uri),
            $ctxStr
        );

        $logPath = bongdaGetErrorLogPath();
        if (is_writable(dirname($logPath)) || (file_exists($logPath) && is_writable($logPath))) {
            // Giới hạn kích thước file log tối đa ~2MB để không đầy dung lượng hosting miễn phí
            if (file_exists($logPath) && @filesize($logPath) > 2 * 1024 * 1024) {
                $lines = @file($logPath, FILE_IGNORE_NEW_LINES);
                if (is_array($lines) && count($lines) > 300) {
                    @file_put_contents($logPath, implode("\n", array_slice($lines, -300)) . "\n", LOCK_EX);
                }
            }
            @file_put_contents($logPath, $entry, FILE_APPEND | LOCK_EX);
        }

        @error_log(trim($entry));
        return $refId;
    }
}

if (!function_exists('bongdaRenderSafeErrorPage')) {
    /**
     * Hiển thị trang thông báo lỗi thân thiện, không lộ thông tin nhạy cảm cho người dùng ngoài
     */
    function bongdaRenderSafeErrorPage($refId, $isLocal = false, $devDetail = '') {
        if (php_sapi_name() === 'cli') {
            fwrite(STDERR, "[{$refId}] " . ($isLocal ? bongdaLogMaskSecrets($devDetail) : 'Internal Server Error') . "\n");
            return;
        }

        // Nếu là yêu cầu AJAX / JSON thì trả JSON sạch
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (strpos($accept, 'application/json') !== false);

        if (!headers_sent()) {
            http_response_code(500);
        }

        if ($isAjax) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'success' => false,
                'message' => 'Hệ thống đang gặp sự cố tạm thời. Vui lòng thử lại sau. (Mã lỗi: ' . $refId . ')'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $isAdminLoggedIn = !empty($_SESSION['user']['vai_tro_id']) && (int)$_SESSION['user']['vai_tro_id'] === 1;
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';

        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Thông báo hệ thống - BongDa16h</title></head>';
        echo '<body style="margin:0;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;color:#1e293b;">';
        echo '<div style="max-width:580px;margin:60px auto;padding:32px;background:#fff;border-radius:14px;box-shadow:0 10px 25px rgba(15,23,42,.08);border:1px solid #e2e8f0;">';
        echo '<h2 style="margin:0 0 12px;color:#b91c1c;">Hệ thống đang gặp sự cố tạm thời</h2>';
        echo '<p style="margin:0 0 14px;line-height:1.6;color:#475569;">Trang bạn yêu cầu hiện chưa thể xử lý. Sự cố đã được hệ thống tự động ghi nhận vào nhật ký an toàn để quản trị viên khắc phục.</p>';
        echo '<div style="padding:12px 14px;background:#f1f5f9;border-radius:8px;font-size:13px;color:#334155;margin-bottom:16px;">Mã tra cứu lỗi: <strong>' . htmlspecialchars($refId, ENT_QUOTES, 'UTF-8') . '</strong></div>';

        if (($isLocal || $isAdminLoggedIn) && $devDetail !== '') {
            echo '<div style="padding:12px 14px;background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;font-size:13px;color:#9a3412;margin-bottom:16px;word-break:break-word;">';
            echo '<strong>Chi tiết dành cho Quản trị viên:</strong><br>' . htmlspecialchars(bongdaLogMaskSecrets($devDetail), ENT_QUOTES, 'UTF-8');
            echo '</div>';
        }

        echo '<div style="display:flex;gap:10px;flex-wrap:wrap;">';
        echo '<a href="' . htmlspecialchars($baseUrl . '/index.php', ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;padding:10px 18px;background:#10b981;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Về trang chủ</a>';
        if ($isAdminLoggedIn) {
            echo '<a href="' . htmlspecialchars($baseUrl . '/admin/diagnostics.php', ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;padding:10px 18px;background:#0f172a;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Mở Công cụ Chẩn đoán</a>';
        }
        echo '</div></div></body></html>';
    }
}

if (!function_exists('bongdaRegisterErrorHandlers')) {
    /**
     * Đăng ký bộ bắt lỗi PHP, Exception và Fatal Shutdown an toàn (chỉ chạy 1 lần)
     */
    function bongdaRegisterErrorHandlers($isLocal = false) {
        static $registered = false;
        if ($registered) {
            return;
        }
        $registered = true;

        // Tuyệt đối không bật hiển thị lỗi công khai trên môi trường hosting thật
        @ini_set('display_errors', $isLocal ? '1' : '0');
        @ini_set('display_startup_errors', $isLocal ? '1' : '0');
        @ini_set('log_errors', '1');
        $logPath = bongdaGetErrorLogPath();
        if (is_writable(dirname($logPath))) {
            @ini_set('error_log', $logPath);
        }
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);

        set_error_handler(function ($severity, $message, $file, $line) {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            // Ghi nhận Warning / Recoverable Error vào log nhưng không làm sập trang
            $levelMap = [
                E_ERROR             => 'ERROR',
                E_WARNING           => 'WARNING',
                E_PARSE             => 'PARSE',
                E_NOTICE            => 'NOTICE',
                E_USER_ERROR        => 'USER_ERROR',
                E_USER_WARNING      => 'USER_WARNING',
                E_USER_NOTICE       => 'USER_NOTICE',
                E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR'
            ];
            $lvl = $levelMap[$severity] ?? 'PHP_ERR_' . $severity;
            if (in_array($severity, [E_ERROR, E_WARNING, E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
                bongdaLogError($lvl, $message, $file, $line);
            }
            return true;
        });

        set_exception_handler(function ($e) use ($isLocal) {
            $refId = bongdaLogError(
                'EXCEPTION',
                get_class($e) . ': ' . $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            );
            bongdaRenderSafeErrorPage($refId, $isLocal, get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
            exit;
        });

        register_shutdown_function(function () use ($isLocal) {
            $err = error_get_last();
            if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
                $refId = bongdaLogError('FATAL', $err['message'], $err['file'], $err['line']);
                if (ob_get_level() > 0) {
                    @ob_clean();
                }
                bongdaRenderSafeErrorPage($refId, $isLocal, $err['message'] . ' (' . basename($err['file']) . ':' . $err['line'] . ')');
            }
        });
    }
}
