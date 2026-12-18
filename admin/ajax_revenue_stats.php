<?php
/**
 * AJAX API: Trả về dữ liệu thống kê biểu đồ Doanh thu & Hoa hồng 2% thời gian thực từ Database
 * Hỗ trợ: Admin (xem toàn hệ thống hoặc theo từng chủ sân) và Chủ sân (chỉ xem sân của mình)
 * Dự án: BongDa16h
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/revenue_commission.php';

if (!isStaffOrAdmin() && !isOwner()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập!'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getDBConnection();
    ensureRevenueCommissionSchema($pdo);
    $currentUser = getCurrentUser();

    $period = sanitize($_GET['period'] ?? 'day');
    $year   = (int)($_GET['year'] ?? date('Y'));
    if ($year < 2020 || $year > 2100) {
        $year = (int)date('Y');
    }

    // Phân quyền nghiêm ngặt: Chủ sân CHỈ được xem dữ liệu của chính mình
    $ownerId = null;
    if (isOwner() && !isAdmin()) {
        $ownerId = (int)$currentUser['id'];
    } elseif (isAdmin() && !empty($_GET['owner_id'])) {
        $ownerId = (int)$_GET['owner_id'];
    }

    $kpi   = getRevenueKpiStats($pdo, $ownerId);
    $chart = getRevenueChartSeries($pdo, $period, $ownerId, ['year' => $year]);

    echo json_encode([
        'success' => true,
        'kpi'     => $kpi,
        'chart'   => $chart
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi tải dữ liệu doanh thu: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
