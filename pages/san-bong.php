<?php
/**
 * Danh sách sân bóng đá - Tìm kiếm toàn hệ thống theo tên, địa chỉ, khu vực/tỉnh thành, loại sân, ngày & khung giờ
 * Dự án: BongDa16h
 */
$pageTitle = 'Danh Sách & Tìm Kiếm Sân Bóng';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/revenue_commission.php';

$pdo = getDBConnection();
ensureRevenueCommissionSchema($pdo);

// Lọc dữ liệu từ GET (không giới hạn một khu vực hay chi nhánh nào)
$keyword       = sanitize($_GET['keyword'] ?? '');
$khuVuc        = sanitize($_GET['khu_vuc'] ?? '');
$cumSanId      = (int)($_GET['cum_san_id'] ?? 0);
$loaiSanId     = (int)($_GET['loai_san_id'] ?? 0);
$ngayDat       = sanitize($_GET['ngay_dat'] ?? '');
$gioBatDau     = sanitize($_GET['gio_bat_dau'] ?? '');
$gioKetThuc    = sanitize($_GET['gio_ket_thuc'] ?? '');
$onlyAvailable = !empty($_GET['only_available']);
$priceMin      = (float)($_GET['price_min'] ?? 0);
$priceMax      = (float)($_GET['price_max'] ?? 0);
$sortBy        = sanitize($_GET['sort'] ?? 'id_asc');
$page          = max(1, (int)($_GET['page'] ?? 1));
$limit         = 12;
$offset        = ($page - 1) * $limit;

// Kiểm tra xem người dùng có chọn khung giờ hợp lệ để kiểm tra sân trống không
$hasTimeFilter = false;
$timeFilterError = '';
if (!empty($ngayDat) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngayDat)) {
    $ngayDat = '';
}
if (!empty($gioBatDau) && !empty($gioKetThuc)) {
    if (empty($ngayDat)) {
        $ngayDat = date('Y-m-d');
    }
    $timeCalc = calculatePitchPrice(100000, $gioBatDau, $gioKetThuc);
    if ($timeCalc['valid']) {
        $hasTimeFilter = true;
    } else {
        $timeFilterError = $timeCalc['message'];
    }
}

// Xây dựng câu truy vấn động trên toàn hệ thống
$conditions = [];
$params     = [];

if (!empty($keyword)) {
    $conditions[] = "(s.ten_san LIKE :kw1 OR COALESCE(NULLIF(s.dia_chi, ''), c.dia_chi) LIKE :kw2 OR c.ten_cum_san LIKE :kw3 OR COALESCE(c.khu_vuc, '') LIKE :kw4 OR COALESCE(c.tinh_thanh, '') LIKE :kw5 OR l.ten_loai LIKE :kw6)";
    $kwVal = '%' . $keyword . '%';
    $params[':kw1'] = $kwVal;
    $params[':kw2'] = $kwVal;
    $params[':kw3'] = $kwVal;
    $params[':kw4'] = $kwVal;
    $params[':kw5'] = $kwVal;
    $params[':kw6'] = $kwVal;
}

if (!empty($khuVuc)) {
    $conditions[] = "(COALESCE(c.tinh_thanh, '') LIKE :kv1 OR COALESCE(c.khu_vuc, '') LIKE :kv2 OR COALESCE(NULLIF(s.dia_chi, ''), c.dia_chi) LIKE :kv3 OR c.ten_cum_san LIKE :kv4)";
    $kvVal = '%' . $khuVuc . '%';
    $params[':kv1'] = $kvVal;
    $params[':kv2'] = $kvVal;
    $params[':kv3'] = $kvVal;
    $params[':kv4'] = $kvVal;
}

if ($cumSanId > 0) {
    $conditions[] = "s.cum_san_id = :cum_id";
    $params[':cum_id'] = $cumSanId;
}

if ($loaiSanId > 0) {
    $conditions[] = "s.loai_san_id = :loai_id";
    $params[':loai_id'] = $loaiSanId;
}

if ($priceMin > 0) {
    $conditions[] = "s.gia_theo_gio >= :price_min";
    $params[':price_min'] = $priceMin;
}

if ($priceMax > 0) {
    $conditions[] = "s.gia_theo_gio <= :price_max";
    $params[':price_max'] = $priceMax;
}

// Nếu chọn "Chỉ hiện sân còn trống" kèm khung giờ hợp lệ
if ($onlyAvailable) {
    $conditions[] = "s.trang_thai = 'Hoạt động'";
    if ($hasTimeFilter) {
        $conditions[] = "NOT EXISTS (
            SELECT 1 FROM dat_san ds_chk
            WHERE ds_chk.san_bong_id = s.id
              AND ds_chk.ngay_dat = :avail_date
              AND ds_chk.trang_thai_dat != 'Đã hủy'
              AND (ds_chk.gio_bat_dau < :avail_end AND ds_chk.gio_ket_thuc > :avail_start)
        )";
        $params[':avail_date']  = $ngayDat;
        $params[':avail_start'] = normalizeSqlTime($gioBatDau);
        $params[':avail_end']   = normalizeSqlTime($gioKetThuc);
    }
}

$whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Sắp xếp
$orderBy = "ORDER BY (s.trang_thai = 'Hoạt động') DESC, s.id ASC";
if ($sortBy === 'price_asc') {
    $orderBy = "ORDER BY s.gia_theo_gio ASC, s.id ASC";
} elseif ($sortBy === 'price_desc') {
    $orderBy = "ORDER BY s.gia_theo_gio DESC, s.id ASC";
} elseif ($sortBy === 'name_asc') {
    $orderBy = "ORDER BY s.ten_san ASC";
}

// Đếm tổng số sân phù hợp & lấy danh sách sân (có fallback an toàn nếu hosting chưa kịp đồng bộ cột khu_vuc/tinh_thanh)
$totalRecords = 0;
$totalPages   = 1;
$pitches      = [];
try {
    $countSql = "
        SELECT COUNT(*) 
        FROM san_bong s
        LEFT JOIN cum_san c ON s.cum_san_id = c.id
        LEFT JOIN loai_san l ON s.loai_san_id = l.id
        {$whereClause}
    ";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages   = max(1, (int)ceil($totalRecords / $limit));

    $sql = "
        SELECT s.*, c.ten_cum_san, c.khu_vuc, c.tinh_thanh, c.gio_mo_cua, c.gio_dong_cua,
               COALESCE(NULLIF(s.dia_chi, ''), c.dia_chi) AS dia_chi, 
               COALESCE(NULLIF(s.link_google_map, ''), c.link_google_map) AS link_google_map,
               l.ten_loai 
        FROM san_bong s
        LEFT JOIN cum_san c ON s.cum_san_id = c.id
        LEFT JOIN loai_san l ON s.loai_san_id = l.id
        {$whereClause}
        {$orderBy}
        LIMIT {$limit} OFFSET {$offset}
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pitches = $stmt->fetchAll();
} catch (Throwable $e) {
    if (function_exists('bongdaLogError')) {
        bongdaLogError('SQL_SAN_BONG_PUBLIC', $e->getMessage(), __FILE__, __LINE__);
    }
    try {
        $pitches = $pdo->query("
            SELECT s.*, c.ten_cum_san, c.gio_mo_cua, c.gio_dong_cua, c.dia_chi, c.link_google_map, l.ten_loai
            FROM san_bong s
            LEFT JOIN cum_san c ON s.cum_san_id = c.id
            LEFT JOIN loai_san l ON s.loai_san_id = l.id
            ORDER BY s.id ASC
            LIMIT {$limit} OFFSET {$offset}
        ")->fetchAll();
        $totalRecords = count($pitches);
        $totalPages   = 1;
    } catch (Throwable $e2) {}
}

// Kiểm tra tình trạng còn trống thực tế cho từng sân từ Database
$checkDate = !empty($ngayDat) ? $ngayDat : date('Y-m-d');
foreach ($pitches as &$pitchItem) {
    $pitchItem['booked_slots'] = getBookedSlots((int)$pitchItem['id'], $checkDate, $pdo);
    if ($pitchItem['trang_thai'] !== 'Hoạt động') {
        $pitchItem['slot_available'] = false;
    } elseif ($hasTimeFilter) {
        $pitchItem['slot_available'] = checkPitchAvailability((int)$pitchItem['id'], $ngayDat, $gioBatDau, $gioKetThuc, $pdo);
    } else {
        $pitchItem['slot_available'] = true;
    }
}
unset($pitchItem);

// Lấy danh mục cho bộ lọc (toàn bộ cụm sân, khu vực/tỉnh thành & loại sân)
$cumSanList  = $pdo->query("SELECT * FROM cum_san ORDER BY id ASC")->fetchAll();
$loaiSanList = $pdo->query("SELECT * FROM loai_san ORDER BY id ASC")->fetchAll();

$areaSuggestions = [];
foreach ($cumSanList as $cItem) {
    if (!empty($cItem['tinh_thanh'])) $areaSuggestions[$cItem['tinh_thanh']] = true;
    if (!empty($cItem['khu_vuc'])) $areaSuggestions[$cItem['khu_vuc']] = true;
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-hero-bar">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/index.php">Trang chủ</a></li>
                <li class="breadcrumb-item active" aria-current="page">Tìm kiếm &amp; Danh sách sân bóng</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="fw-bold text-white mb-1"><i class="bi bi-grid-3x3-gap-fill text-success me-2"></i>Khám Phá Hệ Thống Sân Bóng</h2>
                <p class="text-light text-opacity-75 small mb-0">Tìm kiếm sân toàn khu vực theo tên sân, địa chỉ, loại sân 5/7 người, ngày đá và kiểm tra khung giờ trống tức thì.</p>
            </div>
            <span class="badge bg-success bg-opacity-25 border border-success text-white px-3 py-2 rounded-pill">
                Tìm thấy <strong><?php echo (int)$totalRecords; ?></strong> sân phù hợp
            </span>
        </div>
    </div>
</section>

<div class="container pb-5">

    <?php if (!empty($timeFilterError)): ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo e($timeFilterError); ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- SIDEBAR BỘ LỌC TOÀN HỆ THỐNG -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                    <h5 class="fw-bold mb-0 text-navy"><i class="bi bi-funnel-fill text-success me-2"></i> Bộ Lọc Tìm Kiếm</h5>
                    <a href="<?php echo BASE_URL; ?>/pages/san-bong.php" class="small text-danger text-decoration-none">Đặt lại</a>
                </div>

                <form action="<?php echo BASE_URL; ?>/pages/san-bong.php" method="GET">
                    <!-- Từ khóa -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Tên sân / Địa chỉ</label>
                        <input type="text" name="keyword" value="<?php echo e($keyword); ?>" class="form-control form-control-sm" placeholder="Tên sân, đường phố...">
                    </div>

                    <!-- Khu vực / Tỉnh thành -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Khu vực / Tỉnh, Thành phố</label>
                        <input type="text" name="khu_vuc" value="<?php echo e($khuVuc); ?>" list="areaListSidebar" class="form-control form-control-sm" placeholder="VD: Vinh, Nghệ An, Hà Nội...">
                        <datalist id="areaListSidebar">
                            <?php foreach (array_keys($areaSuggestions) as $aName): ?>
                                <option value="<?php echo e($aName); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <!-- Cụm sân -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Cụm sân</label>
                        <select name="cum_san_id" class="form-select form-select-sm">
                            <option value="">Tất cả cụm sân trên hệ thống</option>
                            <?php foreach ($cumSanList as $c): ?>
                                <option value="<?php echo (int)$c['id']; ?>" <?php echo $cumSanId === (int)$c['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($c['ten_cum_san']); ?><?php echo !empty($c['tinh_thanh']) ? ' (' . e($c['tinh_thanh']) . ')' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Loại sân -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Loại sân</label>
                        <select name="loai_san_id" class="form-select form-select-sm">
                            <option value="">Tất cả loại sân (5 người, 7 người...)</option>
                            <?php foreach ($loaiSanList as $l): ?>
                                <option value="<?php echo (int)$l['id']; ?>" <?php echo $loaiSanId === (int)$l['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($l['ten_loai']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Ngày & Khung giờ muốn đặt -->
                    <div class="p-2 bg-light rounded-3 border mb-3">
                        <div class="small fw-bold text-success mb-2"><i class="bi bi-calendar-check me-1"></i> Kiểm tra sân trống theo giờ</div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Ngày đá</label>
                            <input type="date" name="ngay_dat" value="<?php echo e($ngayDat); ?>" min="<?php echo date('Y-m-d'); ?>" class="form-control form-control-sm">
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small mb-1">Từ giờ</label>
                                <input type="time" name="gio_bat_dau" value="<?php echo e($gioBatDau); ?>" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1">Đến giờ</label>
                                <input type="time" name="gio_ket_thuc" value="<?php echo e($gioKetThuc); ?>" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="only_available" value="1" id="onlyAvailableChk" <?php echo $onlyAvailable ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="onlyAvailableChk">Chỉ hiển thị sân còn trống</label>
                        </div>
                    </div>

                    <!-- Khoảng giá -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Giá từ (đ/h)</label>
                            <input type="number" name="price_min" value="<?php echo $priceMin > 0 ? (int)$priceMin : ''; ?>" class="form-control form-control-sm" placeholder="200000" step="10000">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Giá đến (đ/h)</label>
                            <input type="number" name="price_max" value="<?php echo $priceMax > 0 ? (int)$priceMax : ''; ?>" class="form-control form-control-sm" placeholder="500000" step="10000">
                        </div>
                    </div>

                    <!-- Sắp xếp -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Sắp xếp theo</label>
                        <select name="sort" class="form-select form-select-sm">
                            <option value="id_asc" <?php echo $sortBy === 'id_asc' ? 'selected' : ''; ?>>Mặc định</option>
                            <option value="price_asc" <?php echo $sortBy === 'price_asc' ? 'selected' : ''; ?>>Giá: Thấp đến cao</option>
                            <option value="price_desc" <?php echo $sortBy === 'price_desc' ? 'selected' : ''; ?>>Giá: Cao đến thấp</option>
                            <option value="name_asc" <?php echo $sortBy === 'name_asc' ? 'selected' : ''; ?>>Tên sân: A - Z</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary-pitch w-100">
                        <i class="bi bi-search me-1"></i> Tìm kiếm sân bóng
                    </button>
                </form>
            </div>
        </div>

        <!-- DANH SÁCH SÂN VÀ PHÂN TRANG -->
        <div class="col-lg-9">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 bg-white p-3 rounded-4 shadow-sm">
                <div>
                    <h4 class="fw-bold mb-0">Danh Sách Sân Bóng Toàn Hệ Thống</h4>
                    <small class="text-muted">
                        Tìm thấy <strong><?php echo $totalRecords; ?></strong> sân bóng phù hợp
                        <?php if ($hasTimeFilter): ?>
                            cho khung giờ <strong class="text-success"><?php echo e($gioBatDau); ?> - <?php echo e($gioKetThuc); ?></strong> ngày <strong><?php echo formatDate($ngayDat); ?></strong>
                        <?php endif; ?>
                    </small>
                </div>
                <?php if (!empty($khuVuc)): ?>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                        <i class="bi bi-geo-alt-fill me-1"></i> Khu vực: <?php echo e($khuVuc); ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (empty($pitches)): ?>
                <div class="card border-0 shadow-sm p-5 text-center rounded-4">
                    <div class="fs-1 text-muted mb-3"><i class="bi bi-emoji-frown"></i></div>
                    <h5>Không tìm thấy sân bóng nào phù hợp!</h5>
                    <p class="text-muted">Quý khách vui lòng thử tìm kiếm với khu vực, khung giờ hoặc từ khóa khác.</p>
                    <div>
                        <a href="<?php echo BASE_URL; ?>/pages/san-bong.php" class="btn btn-outline-pitch">Xem toàn bộ sân trên hệ thống</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($pitches as $pitch): 
                        $img = getPitchMainImage($pitch['id'], $pitch['cum_san_id'], $pdo);
                        $bookingParams = ['san_bong_id' => (int)$pitch['id']];
                        if (!empty($ngayDat)) $bookingParams['ngay_dat'] = $ngayDat;
                        if ($hasTimeFilter) {
                            $bookingParams['gio_bat_dau']  = $gioBatDau;
                            $bookingParams['gio_ket_thuc'] = $gioKetThuc;
                        }
                        $bookUrl = BASE_URL . '/pages/dat-san.php?' . http_build_query($bookingParams);
                        $areaLabel = trim(implode(', ', array_filter([$pitch['khu_vuc'] ?? '', $pitch['tinh_thanh'] ?? ''])));
                    ?>
                        <div class="col-md-6">
                            <div class="pitch-card">
                                <div class="pitch-img-wrapper">
                                    <img src="<?php echo e($img); ?>" alt="<?php echo e($pitch['ten_san']); ?>" loading="lazy">
                                    <span class="pitch-badge-type"><?php echo e($pitch['ten_loai']); ?></span>
                                    <span class="pitch-badge-status">
                                        <?php if ($pitch['trang_thai'] !== 'Hoạt động'): ?>
                                            <?php echo renderPitchStatusBadge($pitch['trang_thai']); ?>
                                        <?php elseif ($hasTimeFilter): ?>
                                            <?php if ($pitch['slot_available']): ?>
                                                <span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i>Còn trống</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger px-2 py-1"><i class="bi bi-x-circle-fill me-1"></i>Đã có người đặt</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i>Còn trống (<?php echo count($pitch['booked_slots']); ?> lượt đặt <?php echo formatDate($checkDate); ?>)
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="pitch-body">
                                    <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$pitch['id']; ?>" class="pitch-title">
                                        <?php echo e($pitch['ten_san']); ?>
                                    </a>
                                    <div class="pitch-location">
                                        <i class="bi bi-geo-alt-fill text-danger flex-shrink-0 mt-1"></i>
                                        <span>
                                            <strong><?php echo e($pitch['ten_cum_san']); ?></strong>
                                            <?php if ($areaLabel !== ''): ?>
                                                <span class="badge bg-light text-secondary border ms-1"><?php echo e($areaLabel); ?></span>
                                            <?php endif; ?>
                                            <span class="d-block"><?php echo e($pitch['dia_chi']); ?></span>
                                        </span>
                                    </div>

                                    <?php if ($hasTimeFilter && !$pitch['slot_available'] && $pitch['trang_thai'] === 'Hoạt động'): ?>
                                        <div class="alert alert-danger py-2 px-3 small mb-2">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                            Khung giờ <strong><?php echo e($gioBatDau); ?> - <?php echo e($gioKetThuc); ?></strong> ngày <?php echo formatDate($ngayDat); ?> đã có người đặt.
                                        </div>
                                    <?php elseif (!empty($pitch['booked_slots'])): ?>
                                        <div class="small text-muted mb-2">
                                            <i class="bi bi-clock-history me-1"></i> Đã đặt (<?php echo formatDate($checkDate); ?>):
                                            <?php foreach (array_slice($pitch['booked_slots'], 0, 3) as $sl): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle me-1">
                                                    <?php echo substr($sl['gio_bat_dau'], 0, 5); ?>-<?php echo substr($sl['gio_ket_thuc'], 0, 5); ?>
                                                </span>
                                            <?php endforeach; ?>
                                            <?php if (count($pitch['booked_slots']) > 3): ?>
                                                <span class="text-muted">+<?php echo count($pitch['booked_slots']) - 3; ?> khung khác</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($pitch['ghi_chu'])): ?>
                                        <p class="text-muted small mb-3"><?php echo e(mb_strimwidth($pitch['ghi_chu'], 0, 110, '...')); ?></p>
                                    <?php endif; ?>

                                    <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
                                        <div class="pitch-price-tag">
                                            <?php echo formatCurrency($pitch['gia_theo_gio']); ?>
                                            <small>/ giờ</small>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$pitch['id']; ?>" class="btn btn-outline-secondary btn-sm">
                                                Chi tiết
                                            </a>
                                            <?php if ($pitch['trang_thai'] === 'Hoạt động'): ?>
                                                <a href="<?php echo e($bookUrl); ?>" class="btn <?php echo ($hasTimeFilter && !$pitch['slot_available']) ? 'btn-outline-danger' : 'btn-primary-pitch'; ?> btn-sm">
                                                    <?php echo ($hasTimeFilter && !$pitch['slot_available']) ? 'Chọn giờ khác' : 'Đặt sân'; ?>
                                                </a>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-secondary btn-sm" disabled>Bảo trì</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- PHÂN TRANG -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-5">
                        <ul class="pagination justify-content-center">
                            <?php $queryParams = $_GET; ?>
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <?php $queryParams['page'] = $page - 1; ?>
                                <a class="page-link" href="?<?php echo http_build_query($queryParams); ?>">Trước</a>
                            </li>

                            <?php for ($i = 1; $i <= $totalPages; $i++): 
                                $queryParams['page'] = $i;
                            ?>
                                <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query($queryParams); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <?php $queryParams['page'] = $page + 1; ?>
                                <a class="page-link" href="?<?php echo http_build_query($queryParams); ?>">Tiếp</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
