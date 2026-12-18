<?php
/**
 * Quản Lý Doanh Thu, Thanh Toán & Hoa Hồng 2% - Admin
 * Dự án: BongDa16h
 */
$pageTitle = 'Quản Lý Doanh Thu & Hoa Hồng 2%';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_deletion.php';
require_once __DIR__ . '/../includes/revenue_commission.php';
require_once __DIR__ . '/auth_check.php';

$pdo = getDBConnection();
ensureRevenueCommissionSchema($pdo);
$currentAdmin = getCurrentUser();

// Xử lý cập nhật trạng thái thanh toán hoặc hoàn tiền (Transaction + tự động tính/điều chỉnh hoa hồng 2%)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn!');
        header('Location: ' . BASE_URL . '/admin/thanh-toan.php');
        exit;
    }

    $postAction = sanitize($_POST['action'] ?? 'update_payment');
    $payId      = (int)($_POST['payment_id'] ?? 0);
    $bookingId  = (int)($_POST['dat_san_id'] ?? 0);

    try {
        if ($payId > 0 && $bookingId <= 0) {
            $bStmt = $pdo->prepare("SELECT dat_san_id FROM thanh_toan WHERE id = ? LIMIT 1");
            $bStmt->execute([$payId]);
            $bookingId = (int)$bStmt->fetchColumn();
        }

        if ($bookingId <= 0) {
            setFlash('danger', 'Không tìm thấy đơn đặt sân liên kết với giao dịch này!');
        } elseif ($postAction === 'refund_payment') {
            $refundReason = sanitize($_POST['ly_do_hoan_tien'] ?? '');
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE dat_san SET trang_thai_dat = 'Đã hủy' WHERE id = ?")->execute([$bookingId]);
            $syncRes = syncBookingPaymentAndCommission($pdo, $bookingId, [
                'actor_id'     => (int)($currentAdmin['id'] ?? 0),
                'force_refund' => true,
                'reason'       => $refundReason !== '' ? $refundReason : "Admin hoàn tiền giao dịch đơn #BD16H{$bookingId}"
            ]);
            $pdo->commit();
            setFlash('success', "Đã hoàn tiền đơn #BD16H{$bookingId} và tự động điều chỉnh giảm doanh thu & hoa hồng 2%!");
        } else {
            $status  = sanitize($_POST['trang_thai_thanh_toan'] ?? '');
            $validTT = ['Chưa thanh toán', 'Đã đặt cọc', 'Đã thanh toán đủ', 'Đã hoàn tiền'];

            if (in_array($status, $validTT, true)) {
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE thanh_toan SET trang_thai_thanh_toan = ? WHERE dat_san_id = ?")
                    ->execute([$status, $bookingId]);

                // Nếu thanh toán thành công và đơn đang Chờ xác nhận -> tự động xác nhận đơn để cập nhật lịch ngay
                if ($status === 'Đã thanh toán đủ') {
                    $pdo->prepare("UPDATE dat_san SET trang_thai_dat = 'Đã xác nhận' WHERE id = ? AND trang_thai_dat = 'Chờ xác nhận'")
                        ->execute([$bookingId]);
                } elseif ($status === 'Đã hoàn tiền') {
                    $pdo->prepare("UPDATE dat_san SET trang_thai_dat = 'Đã hủy' WHERE id = ?")
                        ->execute([$bookingId]);
                }

                $syncRes = syncBookingPaymentAndCommission($pdo, $bookingId, [
                    'actor_id'     => (int)($currentAdmin['id'] ?? 0),
                    'force_refund' => ($status === 'Đã hoàn tiền'),
                    'reason'       => "Admin cập nhật thanh toán đơn #BD16H{$bookingId} sang '{$status}'"
                ]);
                $pdo->commit();

                $extra = '';
                if (($syncRes['action'] ?? '') === 'COMMISSION_RECORDED') {
                    $extra = ' | Hoa hồng 2%: ' . formatCurrency($syncRes['data']['so_tien_hoa_hong']) . ' | Chủ sân nhận: ' . formatCurrency($syncRes['data']['tien_chu_san_nhan']);
                } elseif (($syncRes['action'] ?? '') === 'COMMISSION_REVERSED') {
                    $extra = ' | Đã tự động điều chỉnh giảm doanh thu & hoa hồng 2%.';
                }
                setFlash('success', "Cập nhật giao dịch đơn #BD16H{$bookingId} thành công!{$extra}");
            }
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Lỗi xử lý giao dịch: ' . $e->getMessage());
    }

    $keepQs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    header('Location: ' . BASE_URL . '/admin/thanh-toan.php' . $keepQs);
    exit;
}

// Bộ lọc tìm kiếm chi tiết
$pitchKw      = sanitize($_GET['pitch_kw'] ?? '');
$customerKw   = sanitize($_GET['customer_kw'] ?? '');
$filterDate   = sanitize($_GET['filter_date'] ?? '');
$filterMonth  = (int)($_GET['filter_month'] ?? 0);
$filterYear   = (int)($_GET['filter_year'] ?? 0);
$filterStatus = sanitize($_GET['status'] ?? '');
$filterMethod = sanitize($_GET['method'] ?? '');
$filterOwner  = (int)($_GET['owner_id'] ?? 0);
$chartPeriod  = sanitize($_GET['period'] ?? 'day');
if (!in_array($chartPeriod, ['day', 'week', 'month', 'year'], true)) {
    $chartPeriod = 'day';
}
$chartYear = $filterYear > 0 ? $filterYear : (int)date('Y');

$kpiStats      = [];
$initialChart  = ['labels' => [], 'revenue' => [], 'commission' => [], 'owner_net' => [], 'orders' => [], 'summary' => ['revenue' => 0, 'commission' => 0, 'owner_net' => 0, 'orders' => 0]];
$payments      = [];
$auditLogs     = [];
$ownersList    = [];
$payError      = null;

try {
    $kpiOwnerParam = $filterOwner > 0 ? $filterOwner : null;
    $kpiStats      = getRevenueKpiStats($pdo, $kpiOwnerParam);
    $initialChart  = getRevenueChartSeries($pdo, $chartPeriod, $kpiOwnerParam, ['year' => $chartYear]);

    // Danh sách chủ sân để lọc nhanh
    $ownersList = $pdo->query("
        SELECT id, ho_ten, so_dien_thoai
        FROM nguoi_dung
        WHERE vai_tro_id = 4 AND (trang_thai IS NULL OR trang_thai != 'Đã xóa')
        ORDER BY ho_ten ASC
    ")->fetchAll();

    // Lọc danh sách giao dịch chi tiết
    $conditions = [];
    $params     = [];

    if ($filterOwner > 0) {
        $conditions[] = "(s.chu_san_id = :owner1 OR c.chu_san_id = :owner2)";
        $params[':owner1'] = $filterOwner;
        $params[':owner2'] = $filterOwner;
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

    $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "
        SELECT t.*, 
               d.ngay_dat, d.gio_bat_dau, d.gio_ket_thuc, d.trang_thai_dat, d.tong_tien AS dat_san_tong_tien,
               u.ho_ten AS ten_khach, u.so_dien_thoai AS sdt_khach,
               s.ten_san, c.ten_cum_san,
               owner_u.ho_ten AS ten_chu_san
        FROM thanh_toan t
        LEFT JOIN dat_san d ON t.dat_san_id = d.id
        LEFT JOIN nguoi_dung u ON d.nguoi_dung_id = u.id
        LEFT JOIN san_bong s ON d.san_bong_id = s.id
        LEFT JOIN cum_san c ON s.cum_san_id = c.id
        LEFT JOIN nguoi_dung owner_u ON COALESCE(s.chu_san_id, c.chu_san_id) = owner_u.id
        {$whereClause}
        ORDER BY t.id DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $payments = $stmt->fetchAll();

    // Lịch sử biến động giao dịch & đối soát hoa hồng gần nhất
    $auditLogs = $pdo->query("
        SELECT l.*, s.ten_san, actor.ho_ten AS ten_nguoi_thuc_hien
        FROM lich_su_giao_dich l
        LEFT JOIN san_bong s ON l.san_bong_id = s.id
        LEFT JOIN nguoi_dung actor ON l.nguoi_thuc_hien_id = actor.id
        ORDER BY l.id DESC
        LIMIT 25
    ")->fetchAll();
} catch (Throwable $e) {
    $payError = "Cảnh báo cơ sở dữ liệu: " . $e->getMessage();
}

$exportUrl = BASE_URL . '/admin/export_revenue.php' . (!empty($_GET) ? '?' . http_build_query($_GET) : '');

require_once __DIR__ . '/header.php';
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h3 class="fw-bold text-navy mb-1">Quản Lý Doanh Thu &amp; Hoa Hồng 2%</h3>
        <p class="text-muted mb-0">Theo dõi doanh thu thực tế theo thời gian, tự động chia 98% chủ sân / 2% hoa hồng website &amp; đối soát hoàn tiền</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo BASE_URL; ?>/admin/doanh-thu-chu-san.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-shop me-1"></i> Xem theo từng Chủ sân
        </a>
        <a href="<?php echo e($exportUrl); ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> Xuất báo cáo Excel
        </a>
    </div>
</div>

<?php if (!empty($payError)): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4">
        <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>
        <?php echo e($payError); ?> - <a href="<?php echo BASE_URL; ?>/admin/diagnostics.php" class="fw-bold text-decoration-none text-dark">Mở công cụ đồng bộ Database</a>
    </div>
<?php endif; ?>

<!-- 8 THẺ THỐNG KÊ KPI DOANH THU & HOA HỒNG 2% -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-primary">
            <div class="stat-icon blue"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="stat-value text-primary" id="kpiTotalRevenue"><?php echo formatCurrency($kpiStats['total_revenue'] ?? 0); ?></div>
                <div class="stat-label">Tổng doanh thu toàn hệ thống</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-warning">
            <div class="stat-icon orange"><i class="bi bi-percent"></i></div>
            <div>
                <div class="stat-value text-warning" id="kpiTotalCommission"><?php echo formatCurrency($kpiStats['total_commission'] ?? 0); ?></div>
                <div class="stat-label">Tổng tiền hoa hồng 2% (Website)</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-success">
            <div class="stat-icon green"><i class="bi bi-wallet2"></i></div>
            <div>
                <div class="stat-value text-success" id="kpiTotalOwnerNet"><?php echo formatCurrency($kpiStats['total_owner_net'] ?? 0); ?></div>
                <div class="stat-label">Tổng thực nhận chủ sân (98%)</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-info">
            <div class="stat-icon purple"><i class="bi bi-bag-check-fill"></i></div>
            <div>
                <div class="stat-value text-navy" id="kpiSuccessOrders"><?php echo (int)($kpiStats['successful_orders'] ?? 0); ?> đơn</div>
                <div class="stat-label">Tổng đơn thanh toán thành công</div>
            </div>
        </div>
    </div>

    <!-- Hàng 2: Hôm nay / Tuần này / Tháng này / Năm nay -->
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100">
            <div class="stat-icon green"><i class="bi bi-calendar-day"></i></div>
            <div>
                <div class="stat-value fs-5 text-dark" id="kpiTodayRevenue"><?php echo formatCurrency($kpiStats['today_revenue'] ?? 0); ?></div>
                <div class="stat-label">Doanh thu hôm nay (<?php echo date('d/m'); ?>)</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100">
            <div class="stat-icon blue"><i class="bi bi-calendar-week"></i></div>
            <div>
                <div class="stat-value fs-5 text-dark" id="kpiWeekRevenue"><?php echo formatCurrency($kpiStats['week_revenue'] ?? 0); ?></div>
                <div class="stat-label">Doanh thu tuần này</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100">
            <div class="stat-icon purple"><i class="bi bi-calendar-month"></i></div>
            <div>
                <div class="stat-value fs-5 text-dark" id="kpiMonthRevenue"><?php echo formatCurrency($kpiStats['month_revenue'] ?? 0); ?></div>
                <div class="stat-label">Doanh thu tháng <?php echo date('m/Y'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100">
            <div class="stat-icon orange"><i class="bi bi-calendar3"></i></div>
            <div>
                <div class="stat-value fs-5 text-dark" id="kpiYearRevenue"><?php echo formatCurrency($kpiStats['year_revenue'] ?? 0); ?></div>
                <div class="stat-label">Doanh thu năm <?php echo date('Y'); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- BIỂU ĐỒ DOANH THU & HOA HỒNG TRỰC QUAN (NGÀY / TUẦN / THÁNG / NĂM) -->
<div class="admin-card mb-4">
    <div class="admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <span class="fw-bold"><i class="bi bi-bar-chart-line-fill text-primary me-2"></i> Biểu Đồ Doanh Thu &amp; Hoa Hồng 2% (Dữ Liệu Thực Tế)</span>
            <small class="text-muted d-block fw-normal" id="chartPeriodSummaryText">
                Kỳ chọn: Doanh thu <?php echo formatCurrency($initialChart['summary']['revenue'] ?? 0); ?> |
                Hoa hồng 2%: <?php echo formatCurrency($initialChart['summary']['commission'] ?? 0); ?> |
                Chủ sân nhận: <?php echo formatCurrency($initialChart['summary']['owner_net'] ?? 0); ?>
            </small>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group" id="periodSwitchGroup">
                <button type="button" class="btn <?php echo $chartPeriod === 'day' ? 'btn-primary' : 'btn-outline-primary'; ?> period-btn" data-period="day">Ngày</button>
                <button type="button" class="btn <?php echo $chartPeriod === 'week' ? 'btn-primary' : 'btn-outline-primary'; ?> period-btn" data-period="week">Tuần</button>
                <button type="button" class="btn <?php echo $chartPeriod === 'month' ? 'btn-primary' : 'btn-outline-primary'; ?> period-btn" data-period="month">Tháng</button>
                <button type="button" class="btn <?php echo $chartPeriod === 'year' ? 'btn-primary' : 'btn-outline-primary'; ?> period-btn" data-period="year">Năm</button>
            </div>
            <select id="chartYearSelect" class="form-select form-select-sm" style="width: 95px;" title="Chọn năm xem theo tháng">
                <?php $curY = (int)date('Y'); for ($y = $curY; $y >= $curY - 4; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php echo $chartYear === $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </div>
    <div class="admin-card-body">
        <div style="position: relative; height: 320px;">
            <canvas id="revenueCommissionChart"></canvas>
        </div>
    </div>
</div>

<!-- BỘ LỌC TÌM KIẾM CHI TIẾT -->
<div class="admin-card mb-4">
    <div class="admin-card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-lg-2 col-md-4">
                <label class="form-label small fw-semibold mb-1">Tên sân bóng</label>
                <input type="text" name="pitch_kw" value="<?php echo e($pitchKw); ?>" class="form-control form-control-sm" placeholder="Tên sân, cụm sân...">
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label small fw-semibold mb-1">Khách hàng / Mã đơn</label>
                <input type="text" name="customer_kw" value="<?php echo e($customerKw); ?>" class="form-control form-control-sm" placeholder="Tên, SĐT, #BD16H...">
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label small fw-semibold mb-1">Ngày cụ thể</label>
                <input type="date" name="filter_date" value="<?php echo e($filterDate); ?>" class="form-control form-control-sm">
            </div>
            <div class="col-lg-1 col-md-3">
                <label class="form-label small fw-semibold mb-1">Tháng</label>
                <select name="filter_month" class="form-select form-select-sm">
                    <option value="0">Tất cả</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?php echo $m; ?>" <?php echo $filterMonth === $m ? 'selected' : ''; ?>>Th <?php echo $m; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-lg-1 col-md-3">
                <label class="form-label small fw-semibold mb-1">Năm</label>
                <select name="filter_year" class="form-select form-select-sm">
                    <option value="0">Tất cả</option>
                    <?php for ($y = $curY; $y >= $curY - 4; $y--): ?>
                        <option value="<?php echo $y; ?>" <?php echo $filterYear === $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-3">
                <label class="form-label small fw-semibold mb-1">Trạng thái</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    <option value="Đã thanh toán đủ" <?php echo $filterStatus === 'Đã thanh toán đủ' ? 'selected' : ''; ?>>Đã thanh toán đủ</option>
                    <option value="Chưa thanh toán" <?php echo $filterStatus === 'Chưa thanh toán' ? 'selected' : ''; ?>>Chờ thanh toán</option>
                    <option value="Đã đặt cọc" <?php echo $filterStatus === 'Đã đặt cọc' ? 'selected' : ''; ?>>Đã đặt cọc</option>
                    <option value="Đã hoàn tiền" <?php echo $filterStatus === 'Đã hoàn tiền' ? 'selected' : ''; ?>>Đã hoàn tiền</option>
                    <option value="Đã hủy" <?php echo $filterStatus === 'Đã hủy' ? 'selected' : ''; ?>>Đã hủy</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-funnel me-1"></i> Lọc
                </button>
                <a href="<?php echo BASE_URL; ?>/admin/thanh-toan.php" class="btn btn-outline-secondary btn-sm" title="Đặt lại">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- BẢNG QUẢN LÝ CHI TIẾT DOANH THU & HOA HỒNG 2% -->
<div class="admin-card mb-4">
    <div class="admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-table text-success me-2"></i> Chi Tiết Doanh Thu &amp; Hoa Hồng 2% (Hiển thị: <?php echo count($payments); ?> giao dịch)</span>
        <span class="small text-muted">
            Chờ thanh toán: <strong class="text-danger"><?php echo formatCurrency($kpiStats['pending_amount'] ?? 0); ?></strong> |
            Đã hoàn tiền: <strong class="text-secondary"><?php echo formatCurrency($kpiStats['refunded_amount'] ?? 0); ?></strong>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>Mã đơn hàng</th>
                    <th>Tên khách hàng</th>
                    <th>Tên sân bóng</th>
                    <th>Ngày đặt</th>
                    <th class="text-end">Tổng tiền</th>
                    <th class="text-end text-warning">Hoa hồng 2%</th>
                    <th class="text-end text-success">Chủ sân nhận</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">Không có giao dịch nào phù hợp với bộ lọc hiện tại.</td>
                    </tr>
                <?php else: ?>
                    <?php
                    $tableSumTotal = 0;
                    $tableSumComm  = 0;
                    $tableSumOwner = 0;
                    foreach ($payments as $p):
                        $isCancelled = (($p['trang_thai_dat'] ?? '') === 'Đã hủy');
                        $isRefunded  = (($p['trang_thai_hoan_tien'] ?? 'Không') === 'Đã hoàn tiền' || ($p['trang_thai_thanh_toan'] ?? '') === 'Đã hoàn tiền');
                        $isValidPaid = (!$isCancelled && !$isRefunded && ($p['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán đủ');

                        $rowTotal = (float)($p['so_tien'] ?? 0);
                        $rowComm  = $isValidPaid ? (float)($p['so_tien_hoa_hong'] ?? 0) : 0.0;
                        $rowOwner = $isValidPaid ? (float)($p['tien_chu_san_nhan'] ?? 0) : 0.0;

                        if ($isValidPaid) {
                            $tableSumTotal += $rowTotal;
                            $tableSumComm  += $rowComm;
                            $tableSumOwner += $rowOwner;
                        }
                    ?>
                        <tr class="<?php echo ($isCancelled || $isRefunded) ? 'table-light text-muted' : ''; ?>">
                            <td>
                                <a href="<?php echo BASE_URL; ?>/admin/chi-tiet-don.php?id=<?php echo (int)$p['dat_san_id']; ?>" class="fw-bold text-decoration-none">
                                    #BD16H<?php echo (int)$p['dat_san_id']; ?>
                                </a>
                                <small class="text-muted d-block">#TT<?php echo (int)$p['id']; ?> · <?php echo e($p['phuong_thuc_thanh_toan']); ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold"><?php echo e($p['ten_khach'] ?? 'Khách hàng đã xóa'); ?></div>
                                <small class="text-muted">
                                    <?php echo isAnonymizedPhone($p['sdt_khach'] ?? '') ? 'Đã ẩn danh' : e($p['sdt_khach'] ?? '—'); ?>
                                </small>
                            </td>
                            <td>
                                <div class="fw-semibold text-navy"><?php echo e($p['ten_san'] ?? '—'); ?></div>
                                <small class="text-muted d-block"><?php echo e($p['ten_cum_san'] ?? ''); ?></small>
                                <?php if (!empty($p['ten_chu_san'])): ?>
                                    <small class="text-primary"><i class="bi bi-person-badge me-1"></i><?php echo e($p['ten_chu_san']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?php echo formatDate($p['ngay_dat'] ?? ''); ?></div>
                                <small class="text-muted d-block"><?php echo substr((string)($p['gio_bat_dau'] ?? ''), 0, 5); ?> - <?php echo substr((string)($p['gio_ket_thuc'] ?? ''), 0, 5); ?></small>
                                <small class="text-muted">GD: <?php echo formatDateTime($p['thoi_gian_tinh_hoa_hong'] ?? $p['ngay_thanh_toan']); ?></small>
                            </td>
                            <td class="text-end">
                                <strong class="<?php echo $isValidPaid ? 'text-primary' : 'text-muted text-decoration-line-through'; ?>">
                                    <?php echo formatCurrency($rowTotal); ?>
                                </strong>
                            </td>
                            <td class="text-end">
                                <strong class="<?php echo $rowComm > 0 ? 'text-warning' : 'text-muted'; ?>">
                                    <?php echo formatCurrency($rowComm); ?>
                                </strong>
                            </td>
                            <td class="text-end">
                                <strong class="<?php echo $rowOwner > 0 ? 'text-success' : 'text-muted'; ?>">
                                    <?php echo formatCurrency($rowOwner); ?>
                                </strong>
                            </td>
                            <td>
                                <?php if ($isRefunded): ?>
                                    <span class="badge bg-dark px-2 py-1">Đã hoàn tiền</span>
                                <?php elseif ($isCancelled): ?>
                                    <span class="badge bg-danger px-2 py-1">Đã hủy</span>
                                <?php elseif ($p['trang_thai_thanh_toan'] === 'Đã thanh toán đủ'): ?>
                                    <span class="badge bg-success px-2 py-1">Đã thanh toán</span>
                                <?php elseif ($p['trang_thai_thanh_toan'] === 'Đã đặt cọc'): ?>
                                    <span class="badge bg-info text-dark px-2 py-1">Đã đặt cọc</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark px-2 py-1">Chờ thanh toán</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="POST" class="d-inline-flex gap-1 align-items-center">
                                    <?php echo getCsrfField(); ?>
                                    <input type="hidden" name="action" value="update_payment">
                                    <input type="hidden" name="payment_id" value="<?php echo (int)$p['id']; ?>">
                                    <input type="hidden" name="dat_san_id" value="<?php echo (int)$p['dat_san_id']; ?>">
                                    <select name="trang_thai_thanh_toan" class="form-select form-select-sm" style="font-size:0.75rem; width:132px;">
                                        <option value="Chưa thanh toán" <?php echo $p['trang_thai_thanh_toan'] === 'Chưa thanh toán' ? 'selected' : ''; ?>>Chờ thanh toán</option>
                                        <option value="Đã đặt cọc" <?php echo $p['trang_thai_thanh_toan'] === 'Đã đặt cọc' ? 'selected' : ''; ?>>Đã đặt cọc</option>
                                        <option value="Đã thanh toán đủ" <?php echo $p['trang_thai_thanh_toan'] === 'Đã thanh toán đủ' ? 'selected' : ''; ?>>Đã thanh toán đủ</option>
                                        <option value="Đã hoàn tiền" <?php echo $p['trang_thai_thanh_toan'] === 'Đã hoàn tiền' ? 'selected' : ''; ?>>Đã hoàn tiền</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline-success btn-sm" title="Lưu trạng thái &amp; tự tính hoa hồng 2%">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>
                                <?php if ($isValidPaid): ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm ms-1"
                                            data-bs-toggle="modal" data-bs-target="#refundModal<?php echo (int)$p['id']; ?>" title="Hoàn tiền &amp; điều chỉnh hoa hồng">
                                        <i class="bi bi-arrow-return-left"></i>
                                    </button>
                                <?php endif; ?>
                                <a href="<?php echo BASE_URL; ?>/admin/chi-tiet-don.php?id=<?php echo (int)$p['dat_san_id']; ?>" class="btn btn-outline-primary btn-sm ms-1" title="Xem chi tiết">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>

                        <?php if ($isValidPaid): ?>
                        <!-- MODAL HOÀN TIỀN -->
                        <div class="modal fade" id="refundModal<?php echo (int)$p['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <form method="POST">
                                        <?php echo getCsrfField(); ?>
                                        <input type="hidden" name="action" value="refund_payment">
                                        <input type="hidden" name="payment_id" value="<?php echo (int)$p['id']; ?>">
                                        <input type="hidden" name="dat_san_id" value="<?php echo (int)$p['dat_san_id']; ?>">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title fw-bold">Hoàn Tiền Đơn #BD16H<?php echo (int)$p['dat_san_id']; ?></h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <p class="small">Xác nhận hoàn tiền <strong><?php echo formatCurrency($rowTotal); ?></strong> cho khách hàng <strong><?php echo e($p['ten_khach'] ?? ''); ?></strong>?</p>
                                            <div class="alert alert-warning small">
                                                Hệ thống sẽ tự động hủy đơn, trừ <strong><?php echo formatCurrency($rowComm); ?></strong> hoa hồng 2% và <strong><?php echo formatCurrency($rowOwner); ?></strong> tiền chủ sân, đồng thời lưu vào sổ đối soát.
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-semibold">Lý do hoàn tiền <span class="text-danger">*</span></label>
                                                <input type="text" name="ly_do_hoan_tien" class="form-control form-control-sm" placeholder="VD: Thời tiết mưa lớn / Khách báo hủy hợp lệ..." required>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                                            <button type="submit" class="btn btn-danger btn-sm">Xác nhận hoàn tiền</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($payments)): ?>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="4" class="text-end">TỔNG HỢP LỌC HIỆN TẠI (ĐƠN ĐÃ THANH TOÁN HỢP LỆ):</td>
                        <td class="text-end text-primary"><?php echo formatCurrency($tableSumTotal); ?></td>
                        <td class="text-end text-warning"><?php echo formatCurrency($tableSumComm); ?></td>
                        <td class="text-end text-success"><?php echo formatCurrency($tableSumOwner); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- SỔ LỊCH SỬ GIAO DỊCH & ĐỐI SOÁT HOA HỒNG -->
<div class="admin-card">
    <div class="admin-card-header">
        <span><i class="bi bi-journal-check text-primary me-2"></i> Nhật Ký Đối Soát Giao Dịch &amp; Hoa Hồng 2% (25 biến động gần nhất)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Thời gian</th>
                    <th>Đơn hàng</th>
                    <th>Loại GD</th>
                    <th>Sân bóng</th>
                    <th class="text-end">Tổng tiền</th>
                    <th class="text-end">Hoa hồng 2%</th>
                    <th class="text-end">Chủ sân nhận</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($auditLogs)): ?>
                    <tr><td colspan="8" class="text-center py-3 text-muted small">Chưa có lịch sử biến động giao dịch.</td></tr>
                <?php else: ?>
                    <?php foreach ($auditLogs as $lg):
                        $isNeg = ((float)$lg['tong_tien'] < 0);
                    ?>
                        <tr>
                            <td class="ps-3 small text-muted"><?php echo formatDateTime($lg['created_at']); ?></td>
                            <td><a href="<?php echo BASE_URL; ?>/admin/chi-tiet-don.php?id=<?php echo (int)$lg['dat_san_id']; ?>" class="fw-semibold text-decoration-none">#BD16H<?php echo (int)$lg['dat_san_id']; ?></a></td>
                            <td>
                                <?php if ($lg['loai_giao_dich'] === 'THANH_TOAN'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Thanh toán</span>
                                <?php elseif ($lg['loai_giao_dich'] === 'HOAN_TIEN'): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Hoàn tiền</span>
                                <?php elseif ($lg['loai_giao_dich'] === 'HUY_DON'): ?>
                                    <span class="badge bg-dark">Hủy đơn</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Điều chỉnh</span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?php echo e($lg['ten_san'] ?? '—'); ?></td>
                            <td class="text-end small fw-bold <?php echo $isNeg ? 'text-danger' : 'text-primary'; ?>"><?php echo ($isNeg ? '' : '+') . formatCurrency($lg['tong_tien']); ?></td>
                            <td class="text-end small fw-bold <?php echo $isNeg ? 'text-danger' : 'text-warning'; ?>"><?php echo ($isNeg ? '' : '+') . formatCurrency($lg['so_tien_hoa_hong']); ?></td>
                            <td class="text-end small fw-bold <?php echo $isNeg ? 'text-danger' : 'text-success'; ?>"><?php echo ($isNeg ? '' : '+') . formatCurrency($lg['tien_chu_san_nhan']); ?></td>
                            <td class="small text-muted"><?php echo e($lg['ghi_chu'] ?? ''); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Chart.js CDN & Biểu đồ động -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const initialChartData = <?php echo json_encode($initialChart, JSON_UNESCAPED_UNICODE); ?>;
    const ownerFilterId = <?php echo (int)$filterOwner; ?>;
    const apiBaseUrl = <?php echo json_encode(BASE_URL . '/admin/ajax_revenue_stats.php', JSON_UNESCAPED_UNICODE); ?>;
    let activePeriod = <?php echo json_encode($chartPeriod); ?>;

    const ctx = document.getElementById('revenueCommissionChart');
    if (!ctx || typeof Chart === 'undefined') return;

    function fmtVnd(val) {
        return Math.round(Number(val) || 0).toLocaleString('vi-VN') + ' đ';
    }

    const revChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: initialChartData.labels || [],
            datasets: [
                {
                    label: 'Tổng doanh thu',
                    data: initialChartData.revenue || [],
                    backgroundColor: 'rgba(37, 99, 235, 0.78)',
                    borderColor: '#2563eb',
                    borderWidth: 1,
                    borderRadius: 6
                },
                {
                    label: 'Chủ sân nhận (98%)',
                    data: initialChartData.owner_net || [],
                    backgroundColor: 'rgba(16, 185, 129, 0.78)',
                    borderColor: '#10b981',
                    borderWidth: 1,
                    borderRadius: 6
                },
                {
                    label: 'Hoa hồng website (2%)',
                    data: initialChartData.commission || [],
                    backgroundColor: 'rgba(245, 158, 11, 0.85)',
                    borderColor: '#f59e0b',
                    borderWidth: 1,
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: function (context) {
                            return context.dataset.label + ': ' + fmtVnd(context.parsed.y);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function (value) {
                            if (value >= 1000000) return (value / 1000000).toFixed(1) + ' tr';
                            if (value >= 1000) return (value / 1000).toFixed(0) + 'k';
                            return value;
                        }
                    }
                }
            }
        }
    });

    function refreshChart(period) {
        activePeriod = period;
        const yearSel = document.getElementById('chartYearSelect');
        const yearVal = yearSel ? yearSel.value : new Date().getFullYear();

        document.querySelectorAll('.period-btn').forEach(btn => {
            const isActive = btn.getAttribute('data-period') === period;
            btn.classList.toggle('btn-primary', isActive);
            btn.classList.toggle('btn-outline-primary', !isActive);
        });

        let url = `${apiBaseUrl}?period=${encodeURIComponent(period)}&year=${encodeURIComponent(yearVal)}&_t=${Date.now()}`;
        if (ownerFilterId > 0) url += `&owner_id=${ownerFilterId}`;

        fetch(url, { cache: 'no-store' })
            .then(r => r.json())
            .then(res => {
                if (!res.success || !res.chart) return;
                revChart.data.labels = res.chart.labels || [];
                revChart.data.datasets[0].data = res.chart.revenue || [];
                revChart.data.datasets[1].data = res.chart.owner_net || [];
                revChart.data.datasets[2].data = res.chart.commission || [];
                revChart.update();

                const sumEl = document.getElementById('chartPeriodSummaryText');
                if (sumEl && res.chart.summary) {
                    sumEl.textContent = `Kỳ chọn: Doanh thu ${fmtVnd(res.chart.summary.revenue)} | Hoa hồng 2%: ${fmtVnd(res.chart.summary.commission)} | Chủ sân nhận: ${fmtVnd(res.chart.summary.owner_net)} (${res.chart.summary.orders} đơn)`;
                }
            })
            .catch(err => console.warn('Chart fetch warning:', err));
    }

    document.querySelectorAll('.period-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            refreshChart(this.getAttribute('data-period'));
        });
    });

    const yearSel = document.getElementById('chartYearSelect');
    if (yearSel) {
        yearSel.addEventListener('change', function () {
            refreshChart(activePeriod);
        });
    }
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
