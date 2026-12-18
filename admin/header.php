<?php
/**
 * Header giao diện Quản trị Admin
 * Dự án: BongDa16h
 */
if (!function_exists('isStaffOrAdmin')) {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/functions.php';
    require_once __DIR__ . '/../includes/auth.php';
}
if (!isStaffOrAdmin() && !isOwner()) {
    requireStaffOrAdmin();
}

$currentUser = getCurrentUser() ?: ['ho_ten' => 'Quản trị viên', 'ten_vai_tro' => 'Admin'];
$adminUri = (string)($_SERVER['REQUEST_URI'] ?? '');
$isOwnerOnly = isOwner() && !isAdmin();
$headerDisplayName = (string)($currentUser['ho_ten'] ?? 'Quản trị viên');
$headerDisplayRole = (string)($currentUser['ten_vai_tro'] ?? 'Admin');
$headerAvatarChar  = function_exists('safeSubstr') ? safeSubstr($headerDisplayName, 0, 1) : substr($headerDisplayName, 0, 1);
if ($headerAvatarChar === '') {
    $headerAvatarChar = 'A';
}

// Đếm số yêu cầu xóa tài khoản đang chờ duyệt (an toàn, không crash nếu bảng chưa tạo)
$pendingDeleteCount = 0;
if (isAdmin()) {
    try {
        $hdrPdo = getDBConnection();
        $pendingDeleteCount = (int)$hdrPdo->query("SELECT COUNT(*) FROM yeu_cau_xoa_tai_khoan WHERE trang_thai = 'Chờ duyệt'")->fetchColumn();
    } catch (Throwable $e) {
        $pendingDeleteCount = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' - Quản Trị BongDa16h' : 'Quản Trị Hệ Thống - BongDa16h'; ?></title>
    
    <!-- Google Fonts: Plus Jakarta Sans + Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Admin CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/admin.css?v=<?php echo @filemtime(__DIR__ . '/../assets/css/admin.css') ?: '20261218'; ?>">
</head>
<body>

<div class="admin-wrapper">
    <div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>
    <!-- SIDEBAR -->
    <aside class="admin-sidebar" id="adminSidebar">
        <a href="<?php echo BASE_URL; ?>/admin/<?php echo $isOwnerOnly ? 'doanh-thu-chu-san.php' : 'index.php'; ?>" class="admin-brand">
            <span class="brand-icon" style="width:38px;height:38px;font-size:1.1rem;background:linear-gradient(135deg,#22c55e,#047857);color:white;border-radius:10px;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 14px rgba(16,185,129,0.35);">
                <i class="bi bi-shield-lock-fill"></i>
            </span>
            <span>BongDa<span style="color:#4ade80;">16h</span> <small class="fw-normal opacity-75 fs-6"><?php echo $isOwnerOnly ? 'Chủ Sân' : 'Admin'; ?></small></span>
        </a>

        <ul class="admin-nav">
            <?php if ($isOwnerOnly): ?>
                <li class="admin-nav-section">Tài chính chủ sân</li>
                <li class="admin-nav-item">
                    <a href="<?php echo BASE_URL; ?>/admin/doanh-thu-chu-san.php" class="admin-nav-link <?php echo str_contains($adminUri, 'doanh-thu-chu-san.php') || str_contains($adminUri, 'chi-tiet-don.php') ? 'active' : ''; ?>">
                        <i class="bi bi-graph-up-arrow"></i>
                        <span>Doanh thu sân của tôi</span>
                    </a>
                </li>
                <li class="admin-nav-item">
                    <a href="<?php echo BASE_URL; ?>/pages/tai-khoan.php" class="admin-nav-link">
                        <i class="bi bi-person-circle"></i>
                        <span>Hồ sơ cá nhân</span>
                    </a>
                </li>
            <?php else: ?>
            <li class="admin-nav-section">Tổng quan</li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/index.php" class="admin-nav-link <?php echo str_ends_with($adminUri, 'admin/index.php') || str_ends_with($adminUri, 'admin/') ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard Tổng quan</span>
                </a>
            </li>

            <li class="admin-nav-section">Vận hành &amp; Sân bóng</li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/don-dat-san.php" class="admin-nav-link <?php echo str_contains($adminUri, 'don-dat-san.php') || str_contains($adminUri, 'chi-tiet-don.php') ? 'active' : ''; ?>">
                    <i class="bi bi-calendar-check"></i>
                    <span>Quản lý Đơn đặt sân</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/san-bong.php" class="admin-nav-link <?php echo str_contains($adminUri, 'san-bong.php') ? 'active' : ''; ?>">
                    <i class="bi bi-grid-3x3-gap"></i>
                    <span>Quản lý Sân bóng</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/cum-san.php" class="admin-nav-link <?php echo str_contains($adminUri, 'cum-san.php') ? 'active' : ''; ?>">
                    <i class="bi bi-geo-alt"></i>
                    <span>Quản lý Cụm sân</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/loai-san.php" class="admin-nav-link <?php echo str_contains($adminUri, 'loai-san.php') ? 'active' : ''; ?>">
                    <i class="bi bi-diagram-3"></i>
                    <span>Quản lý Loại sân</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/dich-vu.php" class="admin-nav-link <?php echo str_contains($adminUri, 'dich-vu.php') ? 'active' : ''; ?>">
                    <i class="bi bi-cup-straw"></i>
                    <span>Dịch vụ bổ sung</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/hinh-anh.php" class="admin-nav-link <?php echo str_contains($adminUri, 'hinh-anh.php') ? 'active' : ''; ?>">
                    <i class="bi bi-images"></i>
                    <span>Hình ảnh sân</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/tim-doi.php" class="admin-nav-link <?php echo str_contains($adminUri, 'tim-doi.php') ? 'active' : ''; ?>">
                    <i class="bi bi-people-fill"></i>
                    <span>Tìm đối đá bóng</span>
                </a>
            </li>

            <li class="admin-nav-section">Tài chính &amp; Hoa hồng</li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/admin/thanh-toan.php" class="admin-nav-link <?php echo str_contains($adminUri, 'thanh-toan.php') ? 'active' : ''; ?>">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>Doanh thu &amp; Hoa hồng 2%</span>
                </a>
            </li>
            <?php if (isAdmin()): ?>
                <li class="admin-nav-item">
                    <a href="<?php echo BASE_URL; ?>/admin/doanh-thu-chu-san.php" class="admin-nav-link <?php echo str_contains($adminUri, 'doanh-thu-chu-san.php') ? 'active' : ''; ?>">
                        <i class="bi bi-shop"></i>
                        <span>Doanh thu theo Chủ sân</span>
                    </a>
                </li>

                <li class="admin-nav-section">Hệ thống &amp; Tài khoản</li>
                <li class="admin-nav-item">
                    <a href="<?php echo BASE_URL; ?>/admin/nguoi-dung.php" class="admin-nav-link <?php echo str_contains($adminUri, 'nguoi-dung.php') ? 'active' : ''; ?>">
                        <i class="bi bi-people"></i>
                        <span>Người dùng &amp; Phân quyền</span>
                    </a>
                </li>
                <li class="admin-nav-item">
                    <a href="<?php echo BASE_URL; ?>/admin/yeu-cau-xoa.php" class="admin-nav-link <?php echo str_contains($adminUri, 'yeu-cau-xoa.php') ? 'active' : ''; ?>">
                        <i class="bi bi-person-x"></i>
                        <span>Yêu cầu xóa tài khoản</span>
                        <?php if ($pendingDeleteCount > 0): ?>
                            <span class="badge bg-danger ms-auto rounded-pill"><?php echo $pendingDeleteCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="admin-nav-item">
                    <a href="<?php echo BASE_URL; ?>/admin/diagnostics.php" class="admin-nav-link <?php echo str_contains($adminUri, 'diagnostics.php') ? 'active' : ''; ?>">
                        <i class="bi bi-shield-check"></i>
                        <span>Kiểm tra hệ thống</span>
                    </a>
                </li>
            <?php endif; ?>
            <?php endif; ?>
            <li class="admin-nav-item mt-4 pt-3 border-top border-secondary border-opacity-25">
                <a href="<?php echo BASE_URL; ?>/index.php" target="_blank" class="admin-nav-link text-white-50">
                    <i class="bi bi-box-arrow-up-right"></i>
                    <span>Xem trang chủ Web</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo BASE_URL; ?>/pages/dang-xuat.php" class="admin-nav-link text-danger">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Đăng xuất</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <div class="admin-main">
        <!-- TOPBAR -->
        <header class="admin-topbar">
            <button class="btn btn-outline-secondary d-lg-none" type="button" id="sidebarToggle">
                <i class="bi bi-list fs-5"></i>
            </button>

            <div class="d-none d-md-block">
                <span class="badge bg-success-subtle text-success border border-success px-3 py-1 rounded-pill">
                    <i class="bi bi-database-check me-1"></i> Hệ thống: MySQL Active
                </span>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="fw-bold d-block text-navy"><?php echo e($headerDisplayName); ?></span>
                    <small class="badge bg-primary-subtle text-primary"><?php echo e($headerDisplayRole); ?></small>
                </div>
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width:40px;height:40px;">
                    <?php echo e($headerAvatarChar); ?>
                </div>
            </div>
        </header>

        <!-- CONTAINER NỘI DUNG VÀ FLASH ALERTS -->
        <div class="admin-content">
            <?php renderFlash(); ?>

