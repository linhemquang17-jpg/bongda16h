<?php
/**
 * Dashboard Quản Trị - Thống kê dữ liệu thực tế
 * Dự án: BongDa16h
 */
$pageTitle = 'Bảng Điều Khiển Tổng Quan';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/auth_check.php';

$dbWarnings = [];

// Nạp an toàn các module mở rộng (tránh lỗi HTTP 500 nếu file mới chưa kịp đồng bộ lên hosting)
$accountDelFile = __DIR__ . '/../includes/account_deletion.php';
if (file_exists($accountDelFile)) {
    require_once $accountDelFile;
} else {
    $dbWarnings[] = 'Thiếu file thư viện includes/account_deletion.php trên hosting. Vui lòng đồng bộ đầy đủ thư mục includes/.';
    if (function_exists('bongdaLogError')) {
        bongdaLogError('MISSING_FILE', 'Missing includes/account_deletion.php', __FILE__, __LINE__);
    }
}

$revenueCommFile = __DIR__ . '/../includes/revenue_commission.php';
if (file_exists($revenueCommFile)) {
    require_once $revenueCommFile;
} else {
    $dbWarnings[] = 'Thiếu file thư viện includes/revenue_commission.php trên hosting. Vui lòng đồng bộ đầy đủ thư mục includes/.';
    if (function_exists('bongdaLogError')) {
        bongdaLogError('MISSING_FILE', 'Missing includes/revenue_commission.php', __FILE__, __LINE__);
    }
}

$pdo = getDBConnection();
if (function_exists('ensureAccountDeletionSchema')) {
    try {
        ensureAccountDeletionSchema($pdo);
    } catch (Throwable $e) {
        if (function_exists('bongdaLogError')) {
            bongdaLogError('SCHEMA_SYNC', $e->getMessage(), __FILE__, __LINE__);
        }
    }
}
if (function_exists('ensureRevenueCommissionSchema')) {
    try {
        ensureRevenueCommissionSchema($pdo);
    } catch (Throwable $e) {
        if (function_exists('bongdaLogError')) {
            bongdaLogError('SCHEMA_SYNC', $e->getMessage(), __FILE__, __LINE__);
        }
    }
}

// Khởi tạo các giá trị mặc định an toàn chống lỗi HTTP 500
$totalPitches      = 0;
$totalComplexes    = 0;
$totalUsers        = 0;
$totalBookings     = 0;
$pendingBookings   = 0;
$confirmedBookings = 0;
$completedBookings = 0;
$canceledBookings  = 0;
$validRevenue      = 0.0;
$recentBookings    = [];
$todayList         = [];

// 1. Thống kê số lượng
try {
    $totalPitches   = (int)$pdo->query("SELECT COUNT(*) FROM san_bong")->fetchColumn();
    $totalComplexes = (int)$pdo->query("SELECT COUNT(*) FROM cum_san")->fetchColumn();
    try {
        $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung WHERE trang_thai IS NULL OR trang_thai != 'Đã xóa'")->fetchColumn();
    } catch (Throwable $ue) {
        $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung")->fetchColumn();
    }
    $totalBookings  = (int)$pdo->query("SELECT COUNT(*) FROM dat_san")->fetchColumn();
} catch (Throwable $e) {
    $dbWarnings[] = "Lỗi thống kê số lượng: " . $e->getMessage();
    if (function_exists('bongdaLogError')) {
        bongdaLogError('SQL_DASHBOARD', $e->getMessage(), __FILE__, __LINE__);
    }
}

// 2. Thống kê trạng thái đơn
try {
    $pendingBookings   = (int)$pdo->query("SELECT COUNT(*) FROM dat_san WHERE trang_thai_dat = 'Chờ xác nhận'")->fetchColumn();
    $confirmedBookings = (int)$pdo->query("SELECT COUNT(*) FROM dat_san WHERE trang_thai_dat = 'Đã xác nhận'")->fetchColumn();
    $completedBookings = (int)$pdo->query("SELECT COUNT(*) FROM dat_san WHERE trang_thai_dat = 'Đã hoàn thành'")->fetchColumn();
    $canceledBookings  = (int)$pdo->query("SELECT COUNT(*) FROM dat_san WHERE trang_thai_dat = 'Đã hủy'")->fetchColumn();
} catch (Throwable $e) {
    $dbWarnings[] = "Lỗi thống kê trạng thái đơn: " . $e->getMessage();
    if (function_exists('bongdaLogError')) {
        bongdaLogError('SQL_DASHBOARD', $e->getMessage(), __FILE__, __LINE__);
    }
}

// 3. Doanh thu & Hoa hồng 2% thực tế từ Database (loại trừ đơn hủy & hoàn tiền)
$totalCommission = 0.0;
$totalOwnerNet   = 0.0;
$todayRevenue    = 0.0;
$monthRevenue    = 0.0;
$dashChartData   = ['labels' => [], 'revenue' => [], 'commission' => [], 'owner_net' => [], 'orders' => []];
try {
    if (function_exists('getRevenueKpiStats')) {
        $revKpi          = getRevenueKpiStats($pdo);
        $validRevenue    = (float)$revKpi['total_revenue'];
        $todayRevenue    = (float)($revKpi['today_revenue'] ?? 0);
        $monthRevenue    = (float)($revKpi['month_revenue'] ?? 0);
        $totalCommission = (float)$revKpi['total_commission'];
        $totalOwnerNet   = (float)$revKpi['total_owner_net'];
    } else {
        $validRevenue = (float)$pdo->query("
            SELECT COALESCE(SUM(t.so_tien), 0)
            FROM thanh_toan t
            JOIN dat_san d ON t.dat_san_id = d.id
            WHERE t.trang_thai_thanh_toan = 'Đã thanh toán đủ'
              AND d.trang_thai_dat != 'Đã hủy'
        ")->fetchColumn();
        $totalCommission = round($validRevenue * 0.02, 2);
        $totalOwnerNet   = round($validRevenue - $totalCommission, 2);
    }
    if (function_exists('getRevenueChartSeries')) {
        $dashChartData = getRevenueChartSeries($pdo, 'day');
    }
} catch (Throwable $e) {
    $dbWarnings[] = "Lỗi bảng thanh toán: " . $e->getMessage();
    if (function_exists('bongdaLogError')) {
        bongdaLogError('SQL_DASHBOARD', $e->getMessage(), __FILE__, __LINE__);
    }
}

// 4. Danh sách 6 đơn đặt sân mới nhất
try {
    $recentBookings = $pdo->query("
        SELECT d.*, 
               u.ho_ten as ten_khach, u.so_dien_thoai as sdt_khach,
               s.ten_san, c.ten_cum_san,
               t.phuong_thuc_thanh_toan, t.trang_thai_thanh_toan
        FROM dat_san d
        LEFT JOIN nguoi_dung u ON d.nguoi_dung_id = u.id
        LEFT JOIN san_bong s ON d.san_bong_id = s.id
        LEFT JOIN cum_san c ON s.cum_san_id = c.id
        LEFT JOIN thanh_toan t ON d.id = t.dat_san_id
        ORDER BY d.id DESC
        LIMIT 6
    ")->fetchAll();
} catch (Throwable $e) {
    $dbWarnings[] = "Lỗi danh sách đơn mới: " . $e->getMessage();
}

// 5. Lịch đá bóng hôm nay
try {
    $today = date('Y-m-d');
    $todayBookings = $pdo->prepare("
        SELECT d.*, 
               u.ho_ten as ten_khach, u.so_dien_thoai as sdt_khach,
               s.ten_san, c.ten_cum_san
        FROM dat_san d
        LEFT JOIN nguoi_dung u ON d.nguoi_dung_id = u.id
        LEFT JOIN san_bong s ON d.san_bong_id = s.id
        LEFT JOIN cum_san c ON s.cum_san_id = c.id
        WHERE d.ngay_dat = ? AND d.trang_thai_dat != 'Đã hủy'
        ORDER BY d.gio_bat_dau ASC
    ");
    $todayBookings->execute([$today]);
    $todayList = $todayBookings->fetchAll();
} catch (Throwable $e) {
    $dbWarnings[] = "Lỗi lịch đá hôm nay: " . $e->getMessage();
}

require_once __DIR__ . '/header.php';
?>

<?php if (!empty($dbWarnings)): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="d-flex align-items-center mb-2">
            <i class="bi bi-exclamation-triangle-fill text-warning fs-3 me-2"></i>
            <h5 class="fw-bold mb-0 text-dark">Cảnh báo đồng bộ Cơ sở dữ liệu</h5>
        </div>
        <p class="small text-muted mb-2">Hệ thống phát hiện một số bảng hoặc truy vấn MySQL chưa hoàn tất dữ liệu. Trang Admin vẫn hoạt động an toàn và không bị lỗi HTTP 500. Vui lòng kiểm tra các mục bên dưới:</p>
        <ul class="small mb-3 text-danger">
            <?php foreach ($dbWarnings as $warn): ?>
                <li><code><?php echo e($warn); ?></code></li>
            <?php endforeach; ?>
        </ul>
        <a href="<?php echo BASE_URL; ?>/admin/diagnostics.php" class="btn btn-warning btn-sm fw-bold">
            <i class="bi bi-tools me-1"></i> Mở Công Cụ Kiểm Tra & Sửa Lỗi Database (Diagnostics)
        </a>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-navy mb-1">Bảng Điều Khiển Tổng Quan</h3>
        <p class="text-muted small mb-0">Theo dõi hoạt động kinh doanh sân bóng, doanh thu thực tế, hoa hồng 2% và lịch thi đấu theo thời gian thực</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?php echo BASE_URL; ?>/admin/thanh-toan.php" class="btn btn-primary-pitch btn-sm">
            <i class="bi bi-bar-chart-line me-1"></i> Báo cáo Doanh thu
        </a>
        <a href="<?php echo BASE_URL; ?>/admin/san-bong.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-grid-3x3-gap me-1"></i> Quản lý sân
        </a>
        <span class="badge bg-white text-dark border px-3 py-2 rounded-3 shadow-sm">
            <i class="bi bi-calendar3 me-1 text-success"></i> <?php echo date('d/m/Y'); ?>
        </span>
    </div>
</div>

<!-- STAT CARDS -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-success">
            <div class="stat-icon green">
                <i class="bi bi-currency-dollar"></i>
            </div>
            <div>
                <div class="stat-value text-success"><?php echo formatCurrency($validRevenue); ?></div>
                <div class="stat-label">Tổng doanh thu (Tháng này: <strong><?php echo formatCurrency($monthRevenue); ?></strong>)</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-warning">
            <div class="stat-icon orange">
                <i class="bi bi-percent"></i>
            </div>
            <div>
                <div class="stat-value text-warning"><?php echo formatCurrency($totalCommission); ?></div>
                <div class="stat-label">Hoa hồng 2% · Chủ sân nhận: <strong class="text-success"><?php echo formatCurrency($totalOwnerNet); ?></strong></div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4 border-primary">
            <div class="stat-icon blue">
                <i class="bi bi-calendar-check"></i>
            </div>
            <div>
                <div class="stat-value text-primary"><?php echo $totalBookings; ?> đơn</div>
                <div class="stat-label">Chờ xác nhận: <strong class="text-warning"><?php echo $pendingBookings; ?></strong> · Hôm nay: <strong><?php echo count($todayList); ?></strong></div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="stat-card h-100 border-start border-4" style="border-color: #7c3aed !important;">
            <div class="stat-icon purple">
                <i class="bi bi-grid"></i>
            </div>
            <div>
                <div class="stat-value text-purple"><?php echo $totalPitches; ?> sân</div>
                <div class="stat-label"><?php echo $totalComplexes; ?> cụm sân · <?php echo $totalUsers; ?> tài khoản</div>
            </div>
        </div>
    </div>
</div>

<!-- BIỂU ĐỒ DOANH THU & TỶ LỆ ĐƠN ĐẶT SÂN (DỮ LIỆU THỰC TẾ 100%) -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="admin-card h-100 mb-0">
            <div class="admin-card-header">
                <span><i class="bi bi-graph-up-arrow text-success me-2"></i> Biểu Đồ Doanh Thu &amp; Hoa Hồng 14 Ngày Gần Nhất</span>
                <a href="<?php echo BASE_URL; ?>/admin/thanh-toan.php" class="btn btn-sm btn-outline-success">Xem chi tiết theo Ngày/Tuần/Tháng/Năm</a>
            </div>
            <div class="admin-card-body">
                <div style="height: 270px; position: relative;">
                    <canvas id="dashboardRevenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="admin-card h-100 mb-0">
            <div class="admin-card-header">
                <span><i class="bi bi-pie-chart-fill text-primary me-2"></i> Phân Bổ Đơn Đặt Sân</span>
                <span class="badge bg-light text-dark border"><?php echo $totalBookings; ?> đơn</span>
            </div>
            <div class="admin-card-body d-flex flex-column justify-content-center">
                <div style="height: 220px; position: relative;">
                    <canvas id="dashboardOrderChart"></canvas>
                </div>
                <div class="small text-muted text-center mt-2">
                    Hôm nay thu: <strong class="text-success"><?php echo formatCurrency($todayRevenue); ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- CỘT TRÁI: ĐƠN ĐẶT SÂN MỚI NHẤT -->
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <span><i class="bi bi-list-check text-success me-2"></i> Đơn Đặt Sân Mới Nhất</span>
                <a href="<?php echo BASE_URL; ?>/admin/don-dat-san.php" class="btn btn-outline-primary btn-sm">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table table-custom align-middle">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Sân bóng</th>
                            <th>Thời gian đá</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentBookings)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                    Chưa có đơn đặt sân nào trong hệ thống.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentBookings as $b): ?>
                                <tr>
                                    <td><strong>#BD16H<?php echo (int)$b['id']; ?></strong></td>
                                    <td>
                                        <div class="fw-semibold"><?php echo e($b['ten_khach'] ?? 'Khách hàng đã xóa'); ?></div>
                                        <small class="text-muted">
                                            <?php
                                            $bPhone = $b['sdt_khach'] ?? '';
                                            $bAnon = function_exists('isAnonymizedPhone') ? isAnonymizedPhone($bPhone) : (strncmp((string)$bPhone, 'del_', 4) === 0);
                                            echo $bAnon ? 'Đã ẩn danh' : e($bPhone !== '' ? $bPhone : '—');
                                            ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div><?php echo e($b['ten_san'] ?? 'Sân đã xóa'); ?></div>
                                        <small class="text-muted"><?php echo e($b['ten_cum_san'] ?? ''); ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?php echo formatTime($b['gio_bat_dau'] ?? ''); ?> - <?php echo formatTime($b['gio_ket_thuc'] ?? ''); ?></div>
                                        <small class="text-muted"><?php echo formatDate($b['ngay_dat'] ?? ''); ?></small>
                                    </td>
                                    <td><strong class="text-danger"><?php echo formatCurrency($b['tong_tien']); ?></strong></td>
                                    <td><?php echo renderBookingStatusBadge($b['trang_thai_dat']); ?></td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>/admin/chi-tiet-don.php?id=<?php echo (int)$b['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                            Chi tiết
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- CỘT PHẢI: LỊCH ĐÁ HÔM NAY & TRẠNG THÁI HỆ THỐNG -->
    <div class="col-lg-4">
        <!-- Lịch đá bóng hôm nay -->
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <span><i class="bi bi-clock-history text-primary me-2"></i> Lịch Thi Đấu Hôm Nay</span>
                <span class="badge bg-primary"><?php echo count($todayList); ?> trận</span>
            </div>
            <div class="admin-card-body p-3">
                <?php if (empty($todayList)): ?>
                    <p class="text-muted small text-center my-3">Hôm nay chưa có lịch đặt sân nào.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($todayList as $td): ?>
                            <div class="list-group-item px-0 py-2 border-bottom">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-success"><?php echo formatTime($td['gio_bat_dau'] ?? ''); ?> - <?php echo formatTime($td['gio_ket_thuc'] ?? ''); ?></strong>
                                    <?php echo renderBookingStatusBadge($td['trang_thai_dat'] ?? ''); ?>
                                </div>
                                <div class="small fw-semibold"><?php echo e($td['ten_san'] ?? 'Sân bóng'); ?> (<?php echo e($td['ten_cum_san'] ?? ''); ?>)</div>
                                <div class="small text-muted">
                                    <i class="bi bi-person me-1"></i>
                                    <?php echo e($td['ten_khach'] ?? 'Khách hàng đã xóa'); ?>
                                    - <?php
                                    $tdPhone = $td['sdt_khach'] ?? '';
                                    $tdAnon = function_exists('isAnonymizedPhone') ? isAnonymizedPhone($tdPhone) : (strncmp((string)$tdPhone, 'del_', 4) === 0);
                                    echo $tdAnon ? 'Đã ẩn danh' : e($tdPhone !== '' ? $tdPhone : '—');
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Thống kê trạng thái đơn hàng -->
        <div class="admin-card">
            <div class="admin-card-header">
                <span><i class="bi bi-pie-chart text-warning me-2"></i> Tỷ Lệ Đơn Hàng</span>
            </div>
            <div class="admin-card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="small">Chờ xác nhận:</span>
                    <strong class="text-warning"><?php echo $pendingBookings; ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="small">Đã xác nhận:</span>
                    <strong class="text-primary"><?php echo $confirmedBookings; ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="small">Đã hoàn thành:</span>
                    <strong class="text-success"><?php echo $completedBookings; ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="small">Đã hủy:</span>
                    <strong class="text-danger"><?php echo $canceledBookings; ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    const revCanvas = document.getElementById('dashboardRevenueChart');
    const chartPayload = <?php echo json_encode($dashChartData, JSON_UNESCAPED_UNICODE); ?>;
    if (revCanvas && chartPayload && Array.isArray(chartPayload.labels)) {
        new Chart(revCanvas, {
            type: 'bar',
            data: {
                labels: chartPayload.labels,
                datasets: [
                    {
                        label: 'Chủ sân nhận (98%)',
                        data: chartPayload.owner_net || [],
                        backgroundColor: 'rgba(16, 185, 129, 0.78)',
                        borderRadius: 6,
                        stack: 'rev'
                    },
                    {
                        label: 'Hoa hồng website (2%)',
                        data: chartPayload.commission || [],
                        backgroundColor: 'rgba(245, 158, 11, 0.9)',
                        borderRadius: 6,
                        stack: 'rev'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ctx.dataset.label + ': ' + new Intl.NumberFormat('vi-VN').format(ctx.parsed.y || 0) + ' đ';
                            }
                        }
                    }
                },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: {
                            callback: function (v) { return new Intl.NumberFormat('vi-VN').format(v) + ' đ'; }
                        }
                    }
                }
            }
        });
    }

    const orderCanvas = document.getElementById('dashboardOrderChart');
    if (orderCanvas) {
        new Chart(orderCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Chờ xác nhận', 'Đã xác nhận', 'Đã hoàn thành', 'Đã hủy'],
                datasets: [{
                    data: [
                        <?php echo (int)$pendingBookings; ?>,
                        <?php echo (int)$confirmedBookings; ?>,
                        <?php echo (int)$completedBookings; ?>,
                        <?php echo (int)$canceledBookings; ?>
                    ],
                    backgroundColor: ['#f59e0b', '#3b82f6', '#10b981', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>

