<?php
/**
 * Trang Doanh Thu & Lịch Sử Giao Dịch Dành Cho Chủ Sân (và Admin kiểm tra theo từng Chủ sân)
 * Quy tắc phân quyền: Chủ sân CHỈ được xem dữ liệu thuộc các sân của chính mình
 * Dự án: BongDa16h
 */
$pageTitle = 'Doanh Thu Chủ Sân & Khấu Trừ 2%';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_deletion.php';
require_once __DIR__ . '/../includes/revenue_commission.php';

// Chỉ cho phép Chủ sân (vai_tro_id = 4) hoặc Admin (vai_tro_id = 1)
requireOwnerOrAdmin();

$pdo = getDBConnection();
ensureRevenueCommissionSchema($pdo);
$currentUser = getCurrentUser();
$isAdminUser = isAdmin();

// Xác định chủ sân cần xem (Chủ sân bị khóa cứng vào ID của chính mình)
$ownersList = [];
$selectedOwnerId = 0;
$ownerPageError = null;
if ($isAdminUser) {
    try {
        $ownersList = $pdo->query("
            SELECT u.id, u.ho_ten, u.so_dien_thoai,
                   (SELECT COUNT(*) FROM san_bong s LEFT JOIN cum_san c ON s.cum_san_id = c.id WHERE s.chu_san_id = u.id OR c.chu_san_id = u.id) AS total_pitches
            FROM nguoi_dung u
            WHERE u.vai_tro_id = 4 AND (u.trang_thai IS NULL OR u.trang_thai != 'Đã xóa')
            ORDER BY u.id ASC
        ")->fetchAll();
    } catch (Throwable $e) {
        $ownerPageError = 'Lỗi tải danh sách chủ sân: ' . $e->getMessage();
        if (function_exists('bongdaLogError')) {
            bongdaLogError('SQL_OWNER_REV', $e->getMessage(), __FILE__, __LINE__);
        }
    }

    $selectedOwnerId = (int)($_GET['owner_id'] ?? 0);
    if ($selectedOwnerId <= 0 && !empty($ownersList)) {
        $selectedOwnerId = (int)$ownersList[0]['id'];
    }
} else {
    $selectedOwnerId = (int)$currentUser['id'];
}

$selectedOwnerInfo = null;
$ownedPitches      = [];
$kpiStats          = [
    'total_revenue' => 0, 'today_revenue' => 0, 'week_revenue' => 0, 'month_revenue' => 0,
    'year_revenue' => 0, 'successful_orders' => 0, 'total_commission' => 0, 'total_owner_net' => 0,
    'pending_amount' => 0, 'refunded_amount' => 0
];
$initialChart      = ['labels' => [], 'revenue' => [], 'commission' => [], 'owner_net' => [], 'orders' => [], 'summary' => ['revenue' => 0, 'commission' => 0, 'owner_net' => 0, 'orders' => 0]];
$ownerCustomers    = [];
$ownerTransactions = [];

$chartPeriod = sanitize($_GET['period'] ?? 'day');
if (!in_array($chartPeriod, ['day', 'week', 'month', 'year'], true)) {
    $chartPeriod = 'day';
}
$chartYear = (int)($_GET['year'] ?? date('Y'));
if ($chartYear < 2020 || $chartYear > 2100) $chartYear = (int)date('Y');

if ($selectedOwnerId > 0) {
    try {
        $oStmt = $pdo->prepare("SELECT id, ho_ten, so_dien_thoai, email FROM nguoi_dung WHERE id = ? LIMIT 1");
        $oStmt->execute([$selectedOwnerId]);
        $selectedOwnerInfo = $oStmt->fetch();

        // 1. Danh sách sân bóng thuộc quyền quản lý của Chủ sân
        $pStmt = $pdo->prepare("
            SELECT s.*, c.ten_cum_san, l.ten_loai
            FROM san_bong s
            LEFT JOIN cum_san c ON s.cum_san_id = c.id
            LEFT JOIN loai_san l ON s.loai_san_id = l.id
            WHERE s.chu_san_id = ? OR c.chu_san_id = ?
            ORDER BY s.id ASC
        ");
        $pStmt->execute([$selectedOwnerId, $selectedOwnerId]);
        $ownedPitches = $pStmt->fetchAll();

        // 2. Thống kê KPI & Biểu đồ thực tế từ DB (chỉ thuộc sân của chủ sân này)
        $kpiStats     = getRevenueKpiStats($pdo, $selectedOwnerId);
        $initialChart = getRevenueChartSeries($pdo, $chartPeriod, $selectedOwnerId, ['year' => $chartYear]);

        // 3. Danh sách khách hàng đã đặt sân của chủ sân này (tuân thủ chặt ONLY_FULL_GROUP_BY)
        $custStmt = $pdo->prepare("
            SELECT d.nguoi_dung_id,
                   MAX(u.id) AS khach_id,
                   MAX(u.ho_ten) AS ho_ten,
                   MAX(u.so_dien_thoai) AS so_dien_thoai,
                   MAX(u.email) AS email,
                   COUNT(d.id) AS total_bookings,
                   SUM(CASE WHEN t.trang_thai_thanh_toan = 'Đã thanh toán đủ' AND (t.trang_thai_hoan_tien IS NULL OR t.trang_thai_hoan_tien != 'Đã hoàn tiền') AND d.trang_thai_dat != 'Đã hủy' THEN t.so_tien ELSE 0 END) AS total_spent,
                   MAX(d.ngay_dat) AS last_booking_date
            FROM dat_san d
            LEFT JOIN nguoi_dung u ON d.nguoi_dung_id = u.id
            LEFT JOIN san_bong s ON d.san_bong_id = s.id
            LEFT JOIN cum_san c ON s.cum_san_id = c.id
            LEFT JOIN thanh_toan t ON d.id = t.dat_san_id
            WHERE s.chu_san_id = ? OR c.chu_san_id = ?
            GROUP BY d.nguoi_dung_id
            ORDER BY total_spent DESC, total_bookings DESC
        ");
        $custStmt->execute([$selectedOwnerId, $selectedOwnerId]);
        $ownerCustomers = $custStmt->fetchAll();

        // 4. Lịch sử giao dịch thuộc sân của chủ sân này
        $txStmt = $pdo->prepare("
            SELECT t.*, d.ngay_dat, d.gio_bat_dau, d.gio_ket_thuc, d.trang_thai_dat,
                   u.ho_ten AS ten_khach, u.so_dien_thoai AS sdt_khach,
                   s.ten_san, c.ten_cum_san
            FROM thanh_toan t
            JOIN dat_san d ON t.dat_san_id = d.id
            LEFT JOIN nguoi_dung u ON d.nguoi_dung_id = u.id
            LEFT JOIN san_bong s ON d.san_bong_id = s.id
            LEFT JOIN cum_san c ON s.cum_san_id = c.id
            WHERE s.chu_san_id = ? OR c.chu_san_id = ?
            ORDER BY t.id DESC
        ");
        $txStmt->execute([$selectedOwnerId, $selectedOwnerId]);
        $ownerTransactions = $txStmt->fetchAll();
    } catch (Throwable $e) {
        $ownerPageError = 'Lỗi tải dữ liệu doanh thu chủ sân: ' . $e->getMessage();
        if (function_exists('bongdaLogError')) {
            bongdaLogError('SQL_OWNER_REV', $e->getMessage(), __FILE__, __LINE__);
        }
    }
}

$exportOwnerUrl = BASE_URL . '/admin/export_revenue.php' . ($isAdminUser && $selectedOwnerId > 0 ? '?owner_id=' . $selectedOwnerId : '');

require_once __DIR__ . '/header.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-navy mb-1">
            <i class="bi bi-shop text-success me-2"></i>
            <?php echo $isAdminUser ? 'Báo Cáo Doanh Thu Theo Chủ Sân' : 'Doanh Thu Sân Của Tôi'; ?>
        </h3>
        <p class="text-muted mb-0">
            <?php if ($selectedOwnerInfo): ?>
                Chủ sân: <strong><?php echo e($selectedOwnerInfo['ho_ten']); ?></strong> (<?php echo e($selectedOwnerInfo['so_dien_thoai']); ?>) · Đang quản lý <strong><?php echo count($ownedPitches); ?> sân bóng</strong>
            <?php else: ?>
                Quản lý doanh thu, khấu trừ hoa hồng website 2% và số tiền chủ sân thực nhận 98%
            <?php endif; ?>
        </p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($isAdminUser): ?>
            <form method="GET" class="d-flex gap-2">
                <select name="owner_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 220px;">
                    <option value="0">-- Chọn Chủ sân để xem --</option>
                    <?php foreach ($ownersList as $ow): ?>
                        <option value="<?php echo (int)$ow['id']; ?>" <?php echo $selectedOwnerId === (int)$ow['id'] ? 'selected' : ''; ?>>
                            <?php echo e($ow['ho_ten']); ?> (<?php echo e($ow['so_dien_thoai']); ?> - <?php echo (int)$ow['total_pitches']; ?> sân)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>

        <?php if ($selectedOwnerId > 0): ?>
            <a href="<?php echo e($exportOwnerUrl); ?>" class="btn btn-success btn-sm">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Xuất Excel doanh thu sân
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($ownerPageError)): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo e($ownerPageError); ?>
    </div>
<?php endif; ?>

<?php if ($isAdminUser && empty($ownersList)): ?>
    <div class="alert alert-info border-0 shadow-sm rounded-4 p-4 mb-4">
        <h6 class="fw-bold"><i class="bi bi-info-circle-fill me-2"></i>Chưa có tài khoản vai trò "Chủ sân" nào trong hệ thống</h6>
        <p class="small mb-2">Để phân quyền xem doanh thu riêng cho từng chủ sân:</p>
        <ol class="small mb-3">
            <li>Vào <a href="<?php echo BASE_URL; ?>/admin/nguoi-dung.php" class="fw-bold">Quản lý Người dùng</a> tạo hoặc đổi vai trò tài khoản sang <strong>Chủ sân</strong>.</li>
            <li>Vào <a href="<?php echo BASE_URL; ?>/admin/cum-san.php" class="fw-bold">Quản lý Cụm sân</a> hoặc <a href="<?php echo BASE_URL; ?>/admin/san-bong.php" class="fw-bold">Quản lý Sân bóng</a> và gán <strong>Chủ sân quản lý</strong> cho cụm sân / sân tương ứng.</li>
        </ol>
    </div>
<?php elseif ($selectedOwnerId > 0 && empty($ownedPitches)): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-4 p-4 mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        Tài khoản chủ sân này hiện chưa được gán quản lý sân bóng nào.
        <?php if ($isAdminUser): ?>
            Vui lòng gán chủ sân tại <a href="<?php echo BASE_URL; ?>/admin/cum-san.php" class="fw-bold text-dark">Quản lý Cụm sân</a> hoặc <a href="<?php echo BASE_URL; ?>/admin/san-bong.php" class="fw-bold text-dark">Quản lý Sân bóng</a>.
        <?php else: ?>
            Vui lòng liên hệ Quản trị viên để liên kết sân bóng vào tài khoản của bạn.
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- THẺ KPI DOANH THU CHỦ SÂN -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-primary">
            <div class="stat-icon blue"><i class="bi bi-cash-stack"></i></div>
            <div>
                <div class="stat-value text-primary"><?php echo formatCurrency($kpiStats['total_revenue']); ?></div>
                <div class="stat-label">Tổng doanh thu sân</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-warning">
            <div class="stat-icon orange"><i class="bi bi-percent"></i></div>
            <div>
                <div class="stat-value text-warning"><?php echo formatCurrency($kpiStats['total_commission']); ?></div>
                <div class="stat-label">Hoa hồng website khấu trừ (2%)</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-success">
            <div class="stat-icon green"><i class="bi bi-wallet-fill"></i></div>
            <div>
                <div class="stat-value text-success"><?php echo formatCurrency($kpiStats['total_owner_net']); ?></div>
                <div class="stat-label">Chủ sân thực nhận (98%)</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-info">
            <div class="stat-icon purple"><i class="bi bi-check2-all"></i></div>
            <div>
                <div class="stat-value text-navy"><?php echo (int)$kpiStats['successful_orders']; ?> đơn</div>
                <div class="stat-label">Đơn thanh toán thành công</div>
            </div>
        </div>
    </div>

    <!-- Hôm nay / Tuần này / Tháng này / Năm nay -->
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100">
            <div class="stat-icon green"><i class="bi bi-calendar-day"></i></div>
            <div>
                <div class="stat-value fs-5 text-dark"><?php echo formatCurrency($kpiStats['today_revenue']); ?></div>
                <div class="stat-label">Doanh thu hôm nay</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100">
            <div class="stat-icon blue"><i class="bi bi-calendar-week"></i></div>
            <div>
                <div class="stat-value fs-5 text-dark"><?php echo formatCurrency($kpiStats['week_revenue']); ?></div>
                <div class="stat-label">Doanh thu tuần này</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100">
            <div class="stat-icon purple"><i class="bi bi-calendar-month"></i></div>
            <div>
                <div class="stat-value fs-5 text-dark"><?php echo formatCurrency($kpiStats['month_revenue']); ?></div>
                <div class="stat-label">Doanh thu tháng này</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100">
            <div class="stat-icon orange"><i class="bi bi-calendar3"></i></div>
            <div>
                <div class="stat-value fs-5 text-dark"><?php echo formatCurrency($kpiStats['year_revenue']); ?></div>
                <div class="stat-label">Doanh thu năm nay</div>
            </div>
        </div>
    </div>
</div>

<!-- BIỂU ĐỒ DOANH THU SÂN CỦA CHỦ SÂN -->
<div class="admin-card mb-4">
    <div class="admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <span class="fw-bold"><i class="bi bi-graph-up-arrow text-success me-2"></i> Biểu Đồ Doanh Thu Sân Theo Thời Gian</span>
            <small class="text-muted d-block fw-normal" id="ownerChartSummaryText">
                Kỳ chọn: Doanh thu <?php echo formatCurrency($initialChart['summary']['revenue'] ?? 0); ?> |
                Khấu trừ 2%: <?php echo formatCurrency($initialChart['summary']['commission'] ?? 0); ?> |
                Thực nhận: <?php echo formatCurrency($initialChart['summary']['owner_net'] ?? 0); ?>
            </small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn <?php echo $chartPeriod === 'day' ? 'btn-success' : 'btn-outline-success'; ?> owner-period-btn" data-period="day">Ngày</button>
                <button type="button" class="btn <?php echo $chartPeriod === 'week' ? 'btn-success' : 'btn-outline-success'; ?> owner-period-btn" data-period="week">Tuần</button>
                <button type="button" class="btn <?php echo $chartPeriod === 'month' ? 'btn-success' : 'btn-outline-success'; ?> owner-period-btn" data-period="month">Tháng</button>
                <button type="button" class="btn <?php echo $chartPeriod === 'year' ? 'btn-success' : 'btn-outline-success'; ?> owner-period-btn" data-period="year">Năm</button>
            </div>
            <select id="ownerChartYear" class="form-select form-select-sm" style="width: 90px;">
                <?php $cy = (int)date('Y'); for ($y = $cy; $y >= $cy - 4; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php echo $chartYear === $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    <div class="admin-card-body">
        <div style="position: relative; height: 290px;">
            <canvas id="ownerRevenueChart"></canvas>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- DANH SÁCH SÂN ĐANG QUẢN LÝ -->
    <div class="col-lg-5">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <span><i class="bi bi-grid-3x3-gap text-primary me-2"></i> Sân Bóng Thuộc Quyền Quản Lý (<?php echo count($ownedPitches); ?>)</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-custom align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tên sân</th>
                            <th>Loại</th>
                            <th class="text-end">Giá/giờ</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ownedPitches)): ?>
                            <tr><td colspan="4" class="text-center py-3 text-muted small">Chưa có sân nào được gán.</td></tr>
                        <?php else: ?>
                            <?php foreach ($ownedPitches as $op): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-navy small"><?php echo e($op['ten_san']); ?></div>
                                        <small class="text-muted"><?php echo e($op['ten_cum_san'] ?? ''); ?></small>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?php echo e($op['ten_loai'] ?? ''); ?></span></td>
                                    <td class="text-end small fw-bold text-success"><?php echo formatCurrency($op['gia_theo_gio']); ?></td>
                                    <td><?php echo renderPitchStatusBadge($op['trang_thai']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- DANH SÁCH KHÁCH HÀNG ĐÃ ĐẶT SÂN -->
    <div class="col-lg-7">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <span><i class="bi bi-people-fill text-success me-2"></i> Danh Sách Khách Hàng Đã Đặt Sân (<?php echo count($ownerCustomers); ?>)</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-custom align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Khách hàng</th>
                            <th>Số điện thoại</th>
                            <th class="text-center">Số lượt đặt</th>
                            <th class="text-end">Tổng đã thanh toán</th>
                            <th>Lần đặt gần nhất</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ownerCustomers)): ?>
                            <tr><td colspan="5" class="text-center py-3 text-muted small">Chưa có khách hàng nào đặt sân.</td></tr>
                        <?php else: ?>
                            <?php foreach ($ownerCustomers as $oc): ?>
                                <tr>
                                    <td class="fw-semibold text-navy small"><?php echo e($oc['ho_ten'] ?? 'Khách hàng đã xóa'); ?></td>
                                    <td class="small text-muted">
                                        <?php echo isAnonymizedPhone($oc['so_dien_thoai'] ?? '') ? 'Đã ẩn danh' : e($oc['so_dien_thoai'] ?? '—'); ?>
                                    </td>
                                    <td class="text-center"><span class="badge bg-primary-subtle text-primary"><?php echo (int)$oc['total_bookings']; ?> lượt</span></td>
                                    <td class="text-end small fw-bold text-success"><?php echo formatCurrency($oc['total_spent'] ?? 0); ?></td>
                                    <td class="small text-muted"><?php echo formatDate($oc['last_booking_date'] ?? ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- LỊCH SỬ GIAO DỊCH CỦA CHỦ SÂN -->
<div class="admin-card">
    <div class="admin-card-header">
        <span><i class="bi bi-receipt-cutoff text-warning me-2"></i> Lịch Sử Giao Dịch &amp; Đối Soát Hoa Hồng 2% (<?php echo count($ownerTransactions); ?> giao dịch)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Sân bóng</th>
                    <th>Ngày &amp; giờ đá</th>
                    <th class="text-end">Tổng tiền</th>
                    <th class="text-end text-warning">Hoa hồng 2%</th>
                    <th class="text-end text-success">Thực nhận (98%)</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Chi tiết</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ownerTransactions)): ?>
                    <tr><td colspan="9" class="text-center py-4 text-muted">Chưa có giao dịch đặt sân nào thuộc sân của bạn.</td></tr>
                <?php else: ?>
                    <?php foreach ($ownerTransactions as $tx):
                        $isCancelled = (($tx['trang_thai_dat'] ?? '') === 'Đã hủy');
                        $isRefunded  = (($tx['trang_thai_hoan_tien'] ?? 'Không') === 'Đã hoàn tiền' || ($tx['trang_thai_thanh_toan'] ?? '') === 'Đã hoàn tiền');
                        $isPaidValid = (!$isCancelled && !$isRefunded && ($tx['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán đủ');
                        $txComm      = $isPaidValid ? (float)($tx['so_tien_hoa_hong'] ?? 0) : 0;
                        $txNet       = $isPaidValid ? (float)($tx['tien_chu_san_nhan'] ?? 0) : 0;
                    ?>
                        <tr>
                            <td><strong>#BD16H<?php echo (int)$tx['dat_san_id']; ?></strong></td>
                            <td>
                                <div class="fw-semibold small"><?php echo e($tx['ten_khach'] ?? 'Khách hàng đã xóa'); ?></div>
                                <small class="text-muted"><?php echo isAnonymizedPhone($tx['sdt_khach'] ?? '') ? 'Đã ẩn danh' : e($tx['sdt_khach'] ?? '—'); ?></small>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?php echo e($tx['ten_san'] ?? ''); ?></div>
                                <small class="text-muted"><?php echo e($tx['ten_cum_san'] ?? ''); ?></small>
                            </td>
                            <td class="small">
                                <div><?php echo formatDate($tx['ngay_dat']); ?></div>
                                <small class="text-muted"><?php echo substr($tx['gio_bat_dau'], 0, 5); ?> - <?php echo substr($tx['gio_ket_thuc'], 0, 5); ?></small>
                            </td>
                            <td class="text-end fw-bold <?php echo $isPaidValid ? 'text-primary' : 'text-muted text-decoration-line-through'; ?>">
                                <?php echo formatCurrency($tx['so_tien']); ?>
                            </td>
                            <td class="text-end fw-bold <?php echo $txComm > 0 ? 'text-warning' : 'text-muted'; ?>">
                                <?php echo formatCurrency($txComm); ?>
                            </td>
                            <td class="text-end fw-bold <?php echo $txNet > 0 ? 'text-success' : 'text-muted'; ?>">
                                <?php echo formatCurrency($txNet); ?>
                            </td>
                            <td>
                                <?php if ($isRefunded): ?>
                                    <span class="badge bg-dark">Đã hoàn tiền</span>
                                <?php elseif ($isCancelled): ?>
                                    <span class="badge bg-danger">Đã hủy</span>
                                <?php elseif ($tx['trang_thai_thanh_toan'] === 'Đã thanh toán đủ'): ?>
                                    <span class="badge bg-success">Đã thanh toán</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Chờ thanh toán</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?php echo BASE_URL; ?>/admin/chi-tiet-don.php?id=<?php echo (int)$tx['dat_san_id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const initData = <?php echo json_encode($initialChart, JSON_UNESCAPED_UNICODE); ?>;
    const ownerIdParam = <?php echo (int)$selectedOwnerId; ?>;
    const isAdminFlag = <?php echo $isAdminUser ? 'true' : 'false'; ?>;
    const apiUrl = <?php echo json_encode(BASE_URL . '/admin/ajax_revenue_stats.php', JSON_UNESCAPED_UNICODE); ?>;
    let curPeriod = <?php echo json_encode($chartPeriod); ?>;

    const canvas = document.getElementById('ownerRevenueChart');
    if (!canvas || typeof Chart === 'undefined') return;

    function fmtVnd(v) {
        return Math.round(Number(v) || 0).toLocaleString('vi-VN') + ' đ';
    }

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: initData.labels || [],
            datasets: [
                {
                    label: 'Doanh thu sân',
                    data: initData.revenue || [],
                    backgroundColor: 'rgba(37, 99, 235, 0.78)',
                    borderRadius: 6
                },
                {
                    label: 'Chủ sân thực nhận (98%)',
                    data: initData.owner_net || [],
                    backgroundColor: 'rgba(16, 185, 129, 0.82)',
                    borderRadius: 6
                },
                {
                    label: 'Hoa hồng khấu trừ (2%)',
                    data: initData.commission || [],
                    backgroundColor: 'rgba(245, 158, 11, 0.85)',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: ctx => ctx.dataset.label + ': ' + fmtVnd(ctx.parsed.y)
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: v => v >= 1000000 ? (v / 1000000).toFixed(1) + ' tr' : (v >= 1000 ? (v / 1000).toFixed(0) + 'k' : v)
                    }
                }
            }
        }
    });

    function loadOwnerChart(period) {
        curPeriod = period;
        const yr = document.getElementById('ownerChartYear')?.value || new Date().getFullYear();
        document.querySelectorAll('.owner-period-btn').forEach(b => {
            const act = b.getAttribute('data-period') === period;
            b.classList.toggle('btn-success', act);
            b.classList.toggle('btn-outline-success', !act);
        });
        let u = `${apiUrl}?period=${encodeURIComponent(period)}&year=${encodeURIComponent(yr)}&_t=${Date.now()}`;
        if (isAdminFlag && ownerIdParam > 0) u += `&owner_id=${ownerIdParam}`;

        fetch(u, { cache: 'no-store' })
            .then(r => r.json())
            .then(res => {
                if (!res.success || !res.chart) return;
                chart.data.labels = res.chart.labels || [];
                chart.data.datasets[0].data = res.chart.revenue || [];
                chart.data.datasets[1].data = res.chart.owner_net || [];
                chart.data.datasets[2].data = res.chart.commission || [];
                chart.update();

                const s = document.getElementById('ownerChartSummaryText');
                if (s && res.chart.summary) {
                    s.textContent = `Kỳ chọn: Doanh thu ${fmtVnd(res.chart.summary.revenue)} | Khấu trừ 2%: ${fmtVnd(res.chart.summary.commission)} | Thực nhận: ${fmtVnd(res.chart.summary.owner_net)} (${res.chart.summary.orders} đơn)`;
                }
            })
            .catch(() => {});
    }

    document.querySelectorAll('.owner-period-btn').forEach(b => {
        b.addEventListener('click', () => loadOwnerChart(b.getAttribute('data-period')));
    });
    document.getElementById('ownerChartYear')?.addEventListener('change', () => loadOwnerChart(curPeriod));
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
