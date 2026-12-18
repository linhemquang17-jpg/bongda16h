<?php
/**
 * Xuất báo cáo Doanh Thu & Hoa Hồng 2% định dạng Excel (CSV UTF-8 BOM)
 * Hỗ trợ: Admin (toàn hệ thống) và Chủ sân (chỉ sân thuộc quyền sở hữu)
 * Dự án: BongDa16h
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_deletion.php';
require_once __DIR__ . '/../includes/revenue_commission.php';

if (!isStaffOrAdmin() && !isOwner()) {
    requireStaffOrAdmin();
}

$pdo = getDBConnection();
ensureRevenueCommissionSchema($pdo);
$currentUser = getCurrentUser();

$pitchKw     = sanitize($_GET['pitch_kw'] ?? '');
$customerKw  = sanitize($_GET['customer_kw'] ?? '');
$filterDate  = sanitize($_GET['filter_date'] ?? '');
$filterMonth = (int)($_GET['filter_month'] ?? 0);
$filterYear  = (int)($_GET['filter_year'] ?? 0);
$filterStatus= sanitize($_GET['status'] ?? '');
$filterMethod= sanitize($_GET['method'] ?? '');

$ownerId = null;
if (isOwner() && !isAdmin()) {
    $ownerId = (int)$currentUser['id'];
} elseif (isAdmin() && !empty($_GET['owner_id'])) {
    $ownerId = (int)$_GET['owner_id'];
}

$conditions = [];
$params     = [];

if ($ownerId !== null) {
    $conditions[] = "(s.chu_san_id = :owner1 OR c.chu_san_id = :owner2)";
    $params[':owner1'] = $ownerId;
    $params[':owner2'] = $ownerId;
}
if ($pitchKw !== '') {
    $conditions[] = "(s.ten_san LIKE :pkw1 OR c.ten_cum_san LIKE :pkw2)";
    $params[':pkw1'] = '%' . $pitchKw . '%';
    $params[':pkw2'] = '%' . $pitchKw . '%';
}
if ($customerKw !== '') {
    $cleanId = ltrim(str_ireplace('BD16H', '', $customerKw), '#');
    if (ctype_digit($cleanId) && (int)$cleanId > 0) {
        $conditions[] = "(u.ho_ten LIKE :ckw1 OR u.so_dien_thoai LIKE :ckw2 OR d.id = :ckw_id)";
        $params[':ckw1']   = '%' . $customerKw . '%';
        $params[':ckw2']   = '%' . $customerKw . '%';
        $params[':ckw_id'] = (int)$cleanId;
    } else {
        $conditions[] = "(u.ho_ten LIKE :ckw1 OR u.so_dien_thoai LIKE :ckw2)";
        $params[':ckw1'] = '%' . $customerKw . '%';
        $params[':ckw2'] = '%' . $customerKw . '%';
    }
}
if ($filterDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
    $conditions[] = "DATE(COALESCE(t.thoi_gian_tinh_hoa_hong, t.ngay_thanh_toan, d.ngay_dat)) = :f_date";
    $params[':f_date'] = $filterDate;
}
if ($filterMonth >= 1 && $filterMonth <= 12) {
    $conditions[] = "MONTH(COALESCE(t.thoi_gian_tinh_hoa_hong, t.ngay_thanh_toan, d.ngay_dat)) = :f_month";
    $params[':f_month'] = $filterMonth;
}
if ($filterYear >= 2020 && $filterYear <= 2100) {
    $conditions[] = "YEAR(COALESCE(t.thoi_gian_tinh_hoa_hong, t.ngay_thanh_toan, d.ngay_dat)) = :f_year";
    $params[':f_year'] = $filterYear;
}
if ($filterMethod !== '') {
    $conditions[] = "t.phuong_thuc_thanh_toan = :method";
    $params[':method'] = $filterMethod;
}
if ($filterStatus !== '') {
    if ($filterStatus === 'Đã hủy') {
        $conditions[] = "d.trang_thai_dat = 'Đã hủy'";
    } else {
        $conditions[] = "t.trang_thai_thanh_toan = :status";
        $params[':status'] = $filterStatus;
    }
}

$whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$rows = [];
try {
    $sql = "
        SELECT t.*, d.ngay_dat, d.gio_bat_dau, d.gio_ket_thuc, d.trang_thai_dat,
               u.ho_ten AS ten_khach, u.so_dien_thoai AS sdt_khach,
               s.ten_san, c.ten_cum_san
        FROM thanh_toan t
        LEFT JOIN dat_san d ON t.dat_san_id = d.id
        LEFT JOIN nguoi_dung u ON d.nguoi_dung_id = u.id
        LEFT JOIN san_bong s ON d.san_bong_id = s.id
        LEFT JOIN cum_san c ON s.cum_san_id = c.id
        {$whereSql}
        ORDER BY t.id DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    if (function_exists('bongdaLogError')) {
        bongdaLogError('SQL_EXPORT', $e->getMessage(), __FILE__, __LINE__);
    }
    setFlash('danger', 'Không thể xuất báo cáo doanh thu lúc này. Vui lòng thử lại sau!');
    header('Location: ' . BASE_URL . '/admin/thanh-toan.php');
    exit;
}

$filename = 'bao_cao_doanh_thu_hoa_hong_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');

$out = fopen('php://output', 'w');
// Ghi UTF-8 BOM để mở bằng Microsoft Excel hiển thị chuẩn tiếng Việt
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Mã đơn hàng',
    'Tên khách hàng',
    'Số điện thoại',
    'Tên sân bóng',
    'Cụm sân',
    'Ngày đặt',
    'Khung giờ',
    'Tổng tiền (VNĐ)',
    'Tỷ lệ hoa hồng (%)',
    'Hoa hồng website 2% (VNĐ)',
    'Chủ sân thực nhận (VNĐ)',
    'Phương thức TT',
    'Trạng thái thanh toán',
    'Trạng thái đơn',
    'Hoàn tiền',
    'Thời gian giao dịch'
]);

$sumTotal = 0;
$sumComm  = 0;
$sumOwner = 0;

foreach ($rows as $r) {
    $isValidPaid = (($r['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán đủ'
        && ($r['trang_thai_dat'] ?? '') !== 'Đã hủy'
        && ($r['trang_thai_hoan_tien'] ?? 'Không') !== 'Đã hoàn tiền');

    $tong  = (float)($r['so_tien'] ?? 0);
    $comm  = $isValidPaid ? (float)($r['so_tien_hoa_hong'] ?? 0) : 0;
    $owner = $isValidPaid ? (float)($r['tien_chu_san_nhan'] ?? 0) : 0;

    if ($isValidPaid) {
        $sumTotal += $tong;
        $sumComm  += $comm;
        $sumOwner += $owner;
    }

    $sdt = isAnonymizedPhone($r['sdt_khach'] ?? '') ? 'Đã ẩn danh' : ($r['sdt_khach'] ?? '');

    fputcsv($out, [
        '#BD16H' . (int)$r['dat_san_id'],
        $r['ten_khach'] ?? 'Khách hàng đã xóa',
        $sdt,
        $r['ten_san'] ?? '',
        $r['ten_cum_san'] ?? '',
        $r['ngay_dat'] ?? '',
        substr((string)($r['gio_bat_dau'] ?? ''), 0, 5) . ' - ' . substr((string)($r['gio_ket_thuc'] ?? ''), 0, 5),
        $tong,
        (float)($r['ty_le_hoa_hong'] ?? 2.00),
        $comm,
        $owner,
        $r['phuong_thuc_thanh_toan'] ?? '',
        $r['trang_thai_thanh_toan'] ?? '',
        $r['trang_thai_dat'] ?? '',
        $r['trang_thai_hoan_tien'] ?? 'Không',
        $r['thoi_gian_tinh_hoa_hong'] ?? $r['ngay_thanh_toan'] ?? ''
    ]);
}

fputcsv($out, []);
fputcsv($out, [
    'TỔNG CỘNG (ĐƠN THANH TOÁN HỢP LỆ)',
    '', '', '', '', '', '',
    $sumTotal,
    '2%',
    $sumComm,
    $sumOwner,
    '', '', '', '', ''
]);

fclose($out);
exit;
