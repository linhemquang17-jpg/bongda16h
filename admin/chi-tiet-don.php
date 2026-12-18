<?php
/**
 * Chi tiết đơn đặt sân & Cập nhật trạng thái - Admin
 * Dự án: BongDa16h
 * Tương thích: Localhost XAMPP & Hosting InfinityFree
 */
$pageTitle = 'Chi Tiết Đơn Đặt Sân';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account_deletion.php';
require_once __DIR__ . '/../includes/revenue_commission.php';

if (!isStaffOrAdmin() && !isOwner()) {
    requireStaffOrAdmin();
}

// Xác thực tham số ID là số nguyên dương hợp lệ
$rawId = $_GET['id'] ?? null;
$bookingId = filter_var($rawId, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

$pdo = getDBConnection();
ensureRevenueCommissionSchema($pdo);
$currentAdmin = getCurrentUser();
$booking = null;
$bookedServices = [];
$pitchFee = 0;
$calcTime = ['valid' => false, 'hours' => 0, 'duration_minutes' => 0, 'total' => 0];
$dbError = null;

// Xử lý cập nhật trạng thái đơn và thanh toán qua POST (Chỉ Admin/Nhân viên, Prepared Statements & Transaction)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $bookingId && isStaffOrAdmin()) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn!');
        header('Location: ' . BASE_URL . '/admin/chi-tiet-don.php?id=' . $bookingId);
        exit;
    }

    $postAction   = sanitize($_POST['action'] ?? 'update_status');
    $trangThaiDat = sanitize($_POST['trang_thai_dat'] ?? '');
    $trangThaiTT  = sanitize($_POST['trang_thai_thanh_toan'] ?? '');
    $phuongThucTT = sanitize($_POST['phuong_thuc_thanh_toan'] ?? '');
    $refundReason = sanitize($_POST['ly_do_hoan_tien'] ?? '');

    $validDat = ['Chờ xác nhận', 'Đã xác nhận', 'Đã hoàn thành', 'Đã hủy'];
    $validTT  = ['Chưa thanh toán', 'Đã đặt cọc', 'Đã thanh toán đủ', 'Đã hoàn tiền'];
    $validPT  = ['Tiền mặt', 'Chuyển khoản', 'Momo', 'VNPay'];

    try {
        $pdo->beginTransaction();

        if ($postAction === 'refund_order') {
            $pdo->prepare("UPDATE dat_san SET trang_thai_dat = 'Đã hủy' WHERE id = ?")->execute([$bookingId]);
            $syncRes = syncBookingPaymentAndCommission($pdo, $bookingId, [
                'actor_id'     => (int)($currentAdmin['id'] ?? 0),
                'force_refund' => true,
                'reason'       => $refundReason !== '' ? $refundReason : "Admin hoàn tiền & hủy đơn #BD16H{$bookingId}"
            ]);
            $pdo->commit();
            setFlash('success', "Đã hoàn tiền đơn #BD16H{$bookingId} và tự động điều chỉnh giảm doanh thu / hoa hồng 2%!");
        } else {
            if (in_array($trangThaiDat, $validDat, true)) {
                $stmt = $pdo->prepare("UPDATE dat_san SET trang_thai_dat = ? WHERE id = ?");
                $stmt->execute([$trangThaiDat, $bookingId]);
            }

            if (in_array($trangThaiTT, $validTT, true) && in_array($phuongThucTT, $validPT, true)) {
                $chkPay = $pdo->prepare("SELECT id FROM thanh_toan WHERE dat_san_id = ?");
                $chkPay->execute([$bookingId]);
                $existingPayId = $chkPay->fetchColumn();

                if ($existingPayId) {
                    $stmtPay = $pdo->prepare("
                        UPDATE thanh_toan 
                        SET trang_thai_thanh_toan = ?, phuong_thuc_thanh_toan = ? 
                        WHERE dat_san_id = ?
                    ");
                    $stmtPay->execute([$trangThaiTT, $phuongThucTT, $bookingId]);
                } else {
                    $bTongTienStmt = $pdo->prepare("SELECT tong_tien FROM dat_san WHERE id = ?");
                    $bTongTienStmt->execute([$bookingId]);
                    $bTongTien = (float)$bTongTienStmt->fetchColumn();
                    $stmtPay = $pdo->prepare("
                        INSERT INTO thanh_toan (dat_san_id, phuong_thuc_thanh_toan, so_tien, trang_thai_thanh_toan)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmtPay->execute([$bookingId, $phuongThucTT, $bTongTien, $trangThaiTT]);
                }
            }

            $syncRes = syncBookingPaymentAndCommission($pdo, $bookingId, [
                'actor_id'     => (int)($currentAdmin['id'] ?? 0),
                'force_refund' => ($trangThaiTT === 'Đã hoàn tiền'),
                'reason'       => $refundReason !== '' ? $refundReason : "Admin cập nhật đơn #BD16H{$bookingId}"
            ]);

            $pdo->commit();

            $extraMsg = '';
            if (($syncRes['action'] ?? '') === 'COMMISSION_RECORDED') {
                $extraMsg = ' Đã tự động ghi nhận hoa hồng 2%: ' . formatCurrency($syncRes['data']['so_tien_hoa_hong']) . ', Chủ sân nhận: ' . formatCurrency($syncRes['data']['tien_chu_san_nhan']) . '.';
            } elseif (($syncRes['action'] ?? '') === 'COMMISSION_REVERSED') {
                $extraMsg = ' Đã điều chỉnh hoàn/giảm doanh thu và hoa hồng 2% tương ứng.';
            }
            setFlash('success', "Cập nhật đơn đặt sân #BD16H{$bookingId} thành công!{$extraMsg}");
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('danger', 'Lỗi cập nhật: ' . $e->getMessage());
    }

    header('Location: ' . BASE_URL . '/admin/chi-tiet-don.php?id=' . $bookingId);
    exit;
}

// Truy vấn thông tin đơn đặt sân với cơ chế bảo vệ Try-Catch và LEFT JOIN
if ($bookingId) {
    try {
        $stmt = $pdo->prepare("
            SELECT d.*, 
                   u.ho_ten as ten_khach, u.so_dien_thoai as sdt_khach, u.email as email_khach,
                   s.ten_san, s.gia_theo_gio, COALESCE(s.chu_san_id, c.chu_san_id) AS owner_id,
                   c.ten_cum_san, c.dia_chi, c.so_dien_thoai_lien_he,
                   l.ten_loai,
                   t.phuong_thuc_thanh_toan, t.so_tien as so_tien_thanh_toan, t.trang_thai_thanh_toan, t.ngay_thanh_toan,
                   t.tien_thue_san as tt_tien_thue_san, t.ty_le_hoa_hong, t.so_tien_hoa_hong, t.tien_chu_san_nhan,
                   t.hoa_hong_da_tinh, t.trang_thai_hoan_tien, t.so_tien_hoan, t.ngay_hoan_tien, t.ly_do_hoan_tien
            FROM dat_san d
            LEFT JOIN nguoi_dung u ON d.nguoi_dung_id = u.id
            LEFT JOIN san_bong s ON d.san_bong_id = s.id
            LEFT JOIN cum_san c ON s.cum_san_id = c.id
            LEFT JOIN loai_san l ON s.loai_san_id = l.id
            LEFT JOIN thanh_toan t ON d.id = t.dat_san_id
            WHERE d.id = ?
            LIMIT 1
        ");
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();

        // Nếu là Chủ sân, chỉ được phép xem đơn thuộc sân của mình
        if ($booking && isOwner() && !isAdmin()) {
            if ((int)($booking['owner_id'] ?? 0) !== (int)$currentAdmin['id']) {
                setFlash('danger', 'Bạn không có quyền xem đơn đặt sân thuộc sân khác!');
                header('Location: ' . BASE_URL . '/admin/doanh-thu-chu-san.php');
                exit;
            }
        }

        if ($booking) {
            // Lấy danh sách dịch vụ kèm theo an toàn (không crash nếu bảng chưa tồn tại)
            $bookedServices = [];
            try {
                $svcStmt = $pdo->prepare("
                    SELECT cd.*, 
                           COALESCE(NULLIF(cd.ten_dich_vu, ''), v.ten_dich_vu, 'Dịch vụ') AS ten_dich_vu_hien_thi,
                           COALESCE(NULLIF(cd.don_vi_tinh, ''), v.don_vi_tinh, 'lần') AS don_vi_tinh_hien_thi
                    FROM chi_tiet_dich_vu cd
                    LEFT JOIN dich_vu v ON cd.dich_vu_id = v.id
                    WHERE cd.dat_san_id = ?
                ");
                $svcStmt->execute([$bookingId]);
                $bookedServices = $svcStmt->fetchAll();
            } catch (Throwable $se) {
                // Fallback nếu bảng chưa có cột ten_dich_vu hoặc bảng chưa được tạo
                try {
                    $svcStmt = $pdo->prepare("
                        SELECT cd.*, v.ten_dich_vu, v.don_vi_tinh 
                        FROM chi_tiet_dich_vu cd
                        LEFT JOIN dich_vu v ON cd.dich_vu_id = v.id
                        WHERE cd.dat_san_id = ?
                    ");
                    $svcStmt->execute([$bookingId]);
                    $bookedServices = $svcStmt->fetchAll();
                } catch (Throwable $se2) {
                    $bookedServices = [];
                }
            }

            // Tính tiền sân an toàn
            $calcTime = calculatePitchPrice(
                (float)($booking['gia_theo_gio'] ?? 0), 
                $booking['gio_bat_dau'] ?? '', 
                $booking['gio_ket_thuc'] ?? ''
            );
            $pitchFee = $calcTime['valid'] ? $calcTime['total'] : 0;
        }
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
    }
}

require_once __DIR__ . '/header.php';
?>

<!-- TRƯỜNG HỢP 1: LỖI KẾT NỐI DATABASE HOẶC TRUY VẤN -->
<?php if (!empty($dbError)): ?>
    <div class="alert alert-danger border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="d-flex align-items-center mb-2">
            <i class="bi bi-exclamation-octagon-fill text-danger fs-3 me-2"></i>
            <h5 class="fw-bold mb-0">Lỗi Truy Vấn Cơ Sở Dữ Liệu</h5>
        </div>
        <p class="text-muted small mb-2">Không thể tải thông tin đơn đặt sân do lỗi từ phía máy chủ cơ sở dữ liệu:</p>
        <code class="d-block p-2 bg-light rounded text-danger mb-3"><?php echo e($dbError); ?></code>
        <div class="d-flex gap-2">
            <a href="<?php echo BASE_URL; ?>/admin/don-dat-san.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách đơn
            </a>
            <a href="<?php echo BASE_URL; ?>/admin/diagnostics.php" class="btn btn-primary btn-sm">
                <i class="bi bi-tools me-1"></i> Kiểm tra cấu trúc database
            </a>
        </div>
    </div>
    <?php require_once __DIR__ . '/footer.php'; exit; ?>
<?php endif; ?>

<!-- TRƯỜNG HỢP 2: ĐƠN ĐẶT SÂN KHÔNG TỒN TẠI (HIỂN THỊ THÔNG BÁO DỄ HIỂU THAY VÌ LỖI 500) -->
<?php if (!$booking): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center my-4 bg-white">
        <div class="mb-3">
            <span class="d-inline-flex p-3 rounded-circle bg-warning bg-opacity-10 text-warning">
                <i class="bi bi-search fs-1"></i>
            </span>
        </div>
        <h4 class="fw-bold text-navy mb-2">Không Tìm Thấy Đơn Đặt Sân</h4>
        <p class="text-muted mb-4" style="max-width: 520px; margin: 0 auto;">
            Đơn đặt sân mã <strong>#BD16H<?php echo (int)($bookingId ?: $rawId); ?></strong> không tồn tại trên hệ thống hoặc đã được xóa trước đó.
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="<?php echo BASE_URL; ?>/admin/don-dat-san.php" class="btn btn-primary-pitch px-4 py-2">
                <i class="bi bi-card-checklist me-1"></i> Danh Sách Đơn Đặt Sân
            </a>
            <a href="<?php echo BASE_URL; ?>/admin/index.php" class="btn btn-outline-secondary px-4 py-2">
                <i class="bi bi-speedometer2 me-1"></i> Về Dashboard Tổng Quan
            </a>
        </div>
    </div>
    <?php require_once __DIR__ . '/footer.php'; exit; ?>
<?php endif; ?>

<!-- TRƯỜNG HỢP 3: HIỂN THỊ CHI TIẾT ĐƠN HỢP LỆ -->
<div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold text-navy mb-1">Chi Tiết Đơn Đặt Sân #BD16H<?php echo (int)$booking['id']; ?></h3>
        <p class="text-muted mb-0">Ngày tạo: <?php echo formatDateTime($booking['created_at']); ?></p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i> In hóa đơn
        </button>
        <a href="<?php echo BASE_URL; ?>/admin/don-dat-san.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Thông tin thi đấu & bảng chi phí -->
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <span><i class="bi bi-calendar2-check text-success me-2"></i> Lịch Thi Đấu & Sân Bóng</span>
            </div>
            <div class="admin-card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <small class="text-muted d-block">Sân bóng:</small>
                        <h5 class="fw-bold text-primary mb-1">
                            <?php echo e($booking['ten_san'] ?? 'Sân bóng không xác định'); ?> 
                            (<?php echo e($booking['ten_loai'] ?? 'Tiêu chuẩn'); ?>)
                        </h5>
                        <p class="text-muted small mb-0">
                            <i class="bi bi-geo-alt-fill text-danger me-1"></i> 
                            <?php echo e($booking['ten_cum_san'] ?? 'Cụm sân'); ?> - <?php echo e($booking['dia_chi'] ?? 'Địa chỉ đang cập nhật'); ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted d-block">Thời gian thi đấu:</small>
                        <div class="fs-5 fw-bold text-success mb-1">
                            <?php echo substr($booking['gio_bat_dau'] ?? '', 0, 5); ?> - <?php echo substr($booking['gio_ket_thuc'] ?? '', 0, 5); ?>
                        </div>
                        <small class="text-muted">
                            <i class="bi bi-calendar3 me-1"></i> Ngày: <strong><?php echo formatDate($booking['ngay_dat']); ?></strong> 
                            (<?php echo $calcTime['hours'] ?? 0; ?> giờ)
                        </small>
                    </div>
                </div>

                <h6 class="fw-bold text-navy mb-3">Chi Tiết Bảng Giá & Dịch Vụ:</h6>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Khoản mục</th>
                                <th class="text-center">Số lượng / Giờ</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Tiền thuê sân: <?php echo e($booking['ten_san'] ?? 'Sân bóng'); ?></td>
                                <td class="text-center"><?php echo $calcTime['hours'] ?? 0; ?> giờ</td>
                                <td class="text-end"><?php echo formatCurrency($booking['gia_theo_gio'] ?? 0); ?></td>
                                <td class="text-end fw-semibold"><?php echo formatCurrency($pitchFee); ?></td>
                            </tr>
                            <?php 
                            $serviceSum = 0;
                            foreach ($bookedServices as $svc): 
                                $svcName = !empty($svc['ten_dich_vu_hien_thi']) ? $svc['ten_dich_vu_hien_thi'] : (!empty($svc['ten_dich_vu']) ? $svc['ten_dich_vu'] : 'Dịch vụ kèm theo');
                                $svcUnit = !empty($svc['don_vi_tinh_hien_thi']) ? $svc['don_vi_tinh_hien_thi'] : (!empty($svc['don_vi_tinh']) ? $svc['don_vi_tinh'] : 'Phần');
                                $unitPrice = (float)($svc['don_gia'] ?? 0);
                                $qty = (int)($svc['so_luong'] ?? 1);
                                $sub = isset($svc['thanh_tien']) && (float)$svc['thanh_tien'] > 0 ? (float)$svc['thanh_tien'] : ($unitPrice * $qty);
                                $serviceSum += $sub;
                            ?>
                                <tr>
                                    <td>Dịch vụ: <?php echo e($svcName); ?> (<?php echo e($svcUnit); ?>)</td>
                                    <td class="text-center"><?php echo $qty; ?></td>
                                    <td class="text-end"><?php echo formatCurrency($unitPrice); ?></td>
                                    <td class="text-end fw-semibold"><?php echo formatCurrency($sub); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-light fs-5">
                                <th colspan="3" class="text-end fw-bold">TỔNG CỘNG:</th>
                                <th class="text-end fw-bold text-danger"><?php echo formatCurrency($booking['tong_tien']); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- PHÂN BỔ DOANH THU & HOA HỒNG 2% -->
                <?php
                    $commRate = (float)($booking['ty_le_hoa_hong'] ?? WEBSITE_COMMISSION_RATE);
                    $commAmount = (float)($booking['so_tien_hoa_hong'] ?? 0);
                    $ownerNet = (float)($booking['tien_chu_san_nhan'] ?? 0);
                    $isPaidComm = ((int)($booking['hoa_hong_da_tinh'] ?? 0) === 1);
                    $isRefunded = (($booking['trang_thai_hoan_tien'] ?? 'Không') === 'Đã hoàn tiền' || ($booking['trang_thai_thanh_toan'] ?? '') === 'Đã hoàn tiền');
                ?>
                <div class="p-3 rounded-3 border bg-light mt-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-navy mb-0"><i class="bi bi-pie-chart-fill text-warning me-1"></i> Phân Bổ Doanh Thu &amp; Hoa Hồng (<?php echo number_format($commRate, 0); ?>%)</h6>
                        <?php if ($isRefunded): ?>
                            <span class="badge bg-dark">Đã hoàn tiền (Hoa hồng = 0 đ)</span>
                        <?php elseif ($isPaidComm): ?>
                            <span class="badge bg-success">Đã ghi nhận doanh thu &amp; hoa hồng</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Chưa tính hoa hồng (Chờ thanh toán đủ)</span>
                        <?php endif; ?>
                    </div>
                    <div class="row g-2 small">
                        <div class="col-md-4">
                            <div class="p-2 bg-white rounded border">
                                <span class="text-muted d-block">Tổng tiền khách thanh toán</span>
                                <strong class="text-primary fs-6"><?php echo formatCurrency($booking['tong_tien']); ?></strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-2 bg-white rounded border">
                                <span class="text-muted d-block">Hoa hồng website (<?php echo number_format($commRate, 0); ?>%)</span>
                                <strong class="text-warning fs-6"><?php echo formatCurrency($commAmount); ?></strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-2 bg-white rounded border">
                                <span class="text-muted d-block">Chủ sân thực nhận (98%)</span>
                                <strong class="text-success fs-6"><?php echo formatCurrency($ownerNet); ?></strong>
                            </div>
                        </div>
                    </div>
                    <?php if ($isRefunded && !empty($booking['ly_do_hoan_tien'])): ?>
                        <div class="small text-danger mt-2"><i class="bi bi-arrow-return-left me-1"></i> Lý do hoàn tiền: <?php echo e($booking['ly_do_hoan_tien']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- CỘT PHẢI: KHÁCH HÀNG & FORM CẬP NHẬT TRẠNG THÁI -->
    <div class="col-lg-4">
        <!-- Thông tin khách hàng -->
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <span><i class="bi bi-person text-primary me-2"></i> Khách Hàng</span>
            </div>
            <div class="admin-card-body">
                <div class="mb-2"><strong>Họ tên:</strong> <?php echo e($booking['ten_khach'] ?? 'Khách hàng đã xóa'); ?></div>
                <div class="mb-2">
                    <strong>Số điện thoại:</strong>
                    <?php if (isAnonymizedPhone($booking['sdt_khach'] ?? '')): ?>
                        <span class="text-muted fst-italic">Đã ẩn (Tài khoản đã xóa)</span>
                    <?php elseif (!empty($booking['sdt_khach'])): ?>
                        <a href="tel:<?php echo e($booking['sdt_khach']); ?>"><?php echo e($booking['sdt_khach']); ?></a>
                    <?php else: ?>
                        <span class="text-muted">Chưa có</span>
                    <?php endif; ?>
                </div>
                <div class="mb-2"><strong>Email:</strong> <?php echo e($booking['email_khach'] ?? 'Chưa có / Đã ẩn'); ?></div>
                <div class="mb-0"><strong>Trạng thái đơn:</strong> <?php echo renderBookingStatusBadge($booking['trang_thai_dat']); ?></div>
                <?php if (isAdmin() && !empty($booking['sdt_khach']) && !isAnonymizedPhone($booking['sdt_khach'])): ?>
                    <div class="mt-3 pt-3 border-top">
                        <a href="<?php echo BASE_URL; ?>/admin/nguoi-dung.php?kw=<?php echo urlencode($booking['sdt_khach']); ?>"
                           class="btn btn-sm btn-outline-danger w-100">
                            <i class="bi bi-person-gear me-1"></i> Quản lý / Xóa tài khoản khách này
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Form cập nhật trạng thái đơn & thanh toán (chỉ hiển thị cho Admin / Nhân viên) -->
        <?php if (isStaffOrAdmin()): ?>
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <span><i class="bi bi-sliders text-warning me-2"></i> Cập Nhật Trạng Thái</span>
            </div>
            <div class="admin-card-body">
                <form method="POST">
                    <?php echo getCsrfField(); ?>
                    <input type="hidden" name="action" value="update_status">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Trạng thái đơn đặt sân</label>
                        <select name="trang_thai_dat" class="form-select">
                            <option value="Chờ xác nhận" <?php echo $booking['trang_thai_dat'] === 'Chờ xác nhận' ? 'selected' : ''; ?>>Chờ xác nhận</option>
                            <option value="Đã xác nhận" <?php echo $booking['trang_thai_dat'] === 'Đã xác nhận' ? 'selected' : ''; ?>>Đã xác nhận</option>
                            <option value="Đã hoàn thành" <?php echo $booking['trang_thai_dat'] === 'Đã hoàn thành' ? 'selected' : ''; ?>>Đã hoàn thành</option>
                            <option value="Đã hủy" <?php echo $booking['trang_thai_dat'] === 'Đã hủy' ? 'selected' : ''; ?>>Đã hủy</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tình trạng thanh toán</label>
                        <select name="trang_thai_thanh_toan" class="form-select">
                            <option value="Chưa thanh toán" <?php echo ($booking['trang_thai_thanh_toan'] ?? '') === 'Chưa thanh toán' ? 'selected' : ''; ?>>Chưa thanh toán</option>
                            <option value="Đã đặt cọc" <?php echo ($booking['trang_thai_thanh_toan'] ?? '') === 'Đã đặt cọc' ? 'selected' : ''; ?>>Đã đặt cọc</option>
                            <option value="Đã thanh toán đủ" <?php echo ($booking['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán đủ' ? 'selected' : ''; ?>>Đã thanh toán đủ (Tự tính HH 2%)</option>
                            <option value="Đã hoàn tiền" <?php echo ($booking['trang_thai_thanh_toan'] ?? '') === 'Đã hoàn tiền' ? 'selected' : ''; ?>>Đã hoàn tiền</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Phương thức thanh toán</label>
                        <select name="phuong_thuc_thanh_toan" class="form-select">
                            <option value="Tiền mặt" <?php echo ($booking['phuong_thuc_thanh_toan'] ?? '') === 'Tiền mặt' ? 'selected' : ''; ?>>Tiền mặt</option>
                            <option value="Chuyển khoản" <?php echo ($booking['phuong_thuc_thanh_toan'] ?? '') === 'Chuyển khoản' ? 'selected' : ''; ?>>Chuyển khoản</option>
                            <option value="Momo" <?php echo ($booking['phuong_thuc_thanh_toan'] ?? '') === 'Momo' ? 'selected' : ''; ?>>Momo</option>
                            <option value="VNPay" <?php echo ($booking['phuong_thuc_thanh_toan'] ?? '') === 'VNPay' ? 'selected' : ''; ?>>VNPay</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary-pitch w-100 py-2">
                        <i class="bi bi-save me-1"></i> Lưu Cập Nhật
                    </button>
                </form>

                <?php if (($booking['trang_thai_thanh_toan'] ?? '') === 'Đã thanh toán đủ' && !$isRefunded): ?>
                    <hr class="my-3">
                    <form method="POST" onsubmit="return confirm('Xác nhận hoàn tiền và hủy đơn #BD16H<?php echo (int)$booking['id']; ?>? Doanh thu và hoa hồng 2% của đơn này sẽ được điều chỉnh giảm ngay lập tức.');">
                        <?php echo getCsrfField(); ?>
                        <input type="hidden" name="action" value="refund_order">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold text-danger">Hoàn tiền &amp; hủy đơn đã thanh toán</label>
                            <input type="text" name="ly_do_hoan_tien" class="form-control form-control-sm" placeholder="Nhập lý do hoàn tiền..." required>
                        </div>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-arrow-return-left me-1"></i> Hoàn tiền &amp; điều chỉnh hoa hồng
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
