<?php
/**
 * Trang chủ Website Đặt Sân Bóng Đá BongDa16h - Premium Sports Platform
 * 100% dữ liệu sân bóng, giá thuê, ảnh đại diện và thống kê thực tế từ Database
 */
$pageTitle = 'Trang Chủ';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = getDBConnection();

$cumSanList      = [];
$loaiSanList     = [];
$featuredPitches = [];
$pitches5        = [];
$pitches7        = [];
$popularPitches  = [];
$dichVuList      = [];
$totalActivePitches = 0;
$totalComplexCount  = 0;
$totalBookingCount  = 0;
$todayBookedMap     = [];

try {
    // 1. Cụm sân & Loại sân thực tế
    $cumSanList = $pdo->query("
        SELECT c.*, (SELECT COUNT(*) FROM san_bong s WHERE s.cum_san_id = c.id) AS total_pitches
        FROM cum_san c
        ORDER BY c.id ASC
    ")->fetchAll();

    $loaiSanList = $pdo->query("SELECT * FROM loai_san ORDER BY id ASC")->fetchAll();

    // 2. Thống kê tổng quan thực tế từ Database
    $totalActivePitches = (int)$pdo->query("SELECT COUNT(*) FROM san_bong WHERE trang_thai = 'Hoạt động'")->fetchColumn();
    $totalComplexCount  = count($cumSanList);
    $totalBookingCount  = (int)$pdo->query("SELECT COUNT(*) FROM dat_san WHERE trang_thai_dat != 'Đã hủy'")->fetchColumn();

    // 3. Danh sách sân bóng nổi bật (đang Hoạt động)
    $featuredPitches = $pdo->query("
        SELECT s.*, c.ten_cum_san,
               COALESCE(NULLIF(s.dia_chi, ''), c.dia_chi) AS dia_chi,
               COALESCE(NULLIF(s.link_google_map, ''), c.link_google_map) AS link_google_map,
               l.ten_loai,
               (SELECT COUNT(*) FROM dat_san d WHERE d.san_bong_id = s.id AND d.trang_thai_dat != 'Đã hủy') AS booking_count
        FROM san_bong s
        JOIN cum_san c ON s.cum_san_id = c.id
        JOIN loai_san l ON s.loai_san_id = l.id
        WHERE s.trang_thai = 'Hoạt động'
        ORDER BY s.id ASC
        LIMIT 6
    ")->fetchAll();

    // 4. Sân 5 người
    $pitches5 = $pdo->query("
        SELECT s.*, c.ten_cum_san,
               COALESCE(NULLIF(s.dia_chi, ''), c.dia_chi) AS dia_chi,
               COALESCE(NULLIF(s.link_google_map, ''), c.link_google_map) AS link_google_map,
               l.ten_loai
        FROM san_bong s
        JOIN cum_san c ON s.cum_san_id = c.id
        JOIN loai_san l ON s.loai_san_id = l.id
        WHERE s.loai_san_id = 1 AND s.trang_thai = 'Hoạt động'
        ORDER BY s.id ASC
    ")->fetchAll();

    // 5. Sân 7 người
    $pitches7 = $pdo->query("
        SELECT s.*, c.ten_cum_san,
               COALESCE(NULLIF(s.dia_chi, ''), c.dia_chi) AS dia_chi,
               COALESCE(NULLIF(s.link_google_map, ''), c.link_google_map) AS link_google_map,
               l.ten_loai
        FROM san_bong s
        JOIN cum_san c ON s.cum_san_id = c.id
        JOIN loai_san l ON s.loai_san_id = l.id
        WHERE s.loai_san_id = 2 AND s.trang_thai = 'Hoạt động'
        ORDER BY s.id ASC
    ")->fetchAll();

    // 6. Sân được đặt nhiều / yêu thích nhất theo dữ liệu thực tế
    $popularPitches = $pdo->query("
        SELECT s.*, c.ten_cum_san,
               COALESCE(NULLIF(s.dia_chi, ''), c.dia_chi) AS dia_chi,
               COALESCE(NULLIF(s.link_google_map, ''), c.link_google_map) AS link_google_map,
               l.ten_loai,
               (SELECT COUNT(*) FROM dat_san d WHERE d.san_bong_id = s.id AND d.trang_thai_dat != 'Đã hủy') AS booking_count
        FROM san_bong s
        JOIN cum_san c ON s.cum_san_id = c.id
        JOIN loai_san l ON s.loai_san_id = l.id
        WHERE s.trang_thai = 'Hoạt động'
        ORDER BY booking_count DESC, s.id DESC
        LIMIT 3
    ")->fetchAll();

    // 7. Số khung giờ đã đặt hôm nay của từng sân (hiển thị tình trạng thực tế)
    $todayStmt = $pdo->prepare("
        SELECT san_bong_id, COUNT(*) AS cnt
        FROM dat_san
        WHERE ngay_dat = ? AND trang_thai_dat != 'Đã hủy'
        GROUP BY san_bong_id
    ");
    $todayStmt->execute([date('Y-m-d')]);
    foreach ($todayStmt->fetchAll() as $tr) {
        $todayBookedMap[(int)$tr['san_bong_id']] = (int)$tr['cnt'];
    }

    // 8. Dịch vụ đi kèm thực tế
    $dichVuList = $pdo->query("SELECT * FROM dich_vu ORDER BY id ASC")->fetchAll();
} catch (Throwable $e) {
    if (function_exists('bongdaLogError')) {
        bongdaLogError('SQL_HOME', $e->getMessage(), __FILE__, __LINE__);
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- CINEMATIC STADIUM HERO SECTION -->
<section class="hero-section text-center">
    <div class="container">
        <div class="hero-kicker mb-3">
            <span class="hero-live-dot"></span>
            <span>Nền tảng đặt sân bóng đá trực tuyến chuẩn FIFA</span>
        </div>

        <h1 class="hero-title">
            ĐẶT SÂN BÓNG ĐÁ <span class="hero-title-gradient">TRONG 60 GIÂY</span><br>
            BỨT PHÁ ĐAM MÊ SÂN CỎ
        </h1>

        <p class="hero-subtitle">
            Tra cứu lịch trống thời gian thực trên toàn hệ thống cụm sân cỏ nhân tạo chất lượng cao. Giá minh bạch từ chủ sân, chống trùng khung giờ tuyệt đối và thanh toán linh hoạt.
        </p>

        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="<?php echo BASE_URL; ?>/pages/dat-san.php" class="btn btn-primary-pitch btn-lg px-4 py-3 fs-6">
                <i class="bi bi-lightning-charge-fill me-2"></i> ĐẶT SÂN NGAY
            </a>
            <a href="<?php echo BASE_URL; ?>/pages/san-bong.php" class="btn btn-glass-light btn-lg px-4 py-3 fs-6">
                <i class="bi bi-search me-2"></i> Khám phá tất cả sân
            </a>
        </div>

        <!-- Live Real-DB Stats Strip -->
        <div class="hero-stats-strip">
            <div class="hero-stat-pill">
                <strong class="tabular-nums"><?php echo $totalActivePitches; ?>+</strong>
                <span>Sân đang hoạt động</span>
            </div>
            <div class="hero-stat-pill">
                <strong class="tabular-nums"><?php echo $totalComplexCount; ?></strong>
                <span>Cụm sân đối tác</span>
            </div>
            <div class="hero-stat-pill">
                <strong class="tabular-nums"><?php echo $totalBookingCount; ?>+</strong>
                <span>Lượt đặt sân thành công</span>
            </div>
            <div class="hero-stat-pill">
                <strong>100%</strong>
                <span>Chống trùng lịch thực tế</span>
            </div>
        </div>
    </div>
</section>

<!-- FLOATING GLASS SEARCH BAR -->
<div class="container">
    <div class="search-box-card">
        <form action="<?php echo BASE_URL; ?>/pages/san-bong.php" method="GET" class="row g-3 align-items-end">
            <div class="col-lg-3 col-md-6">
                <label class="form-label fw-bold text-secondary small mb-1"><i class="bi bi-search text-success me-1"></i> Tên sân / Địa chỉ</label>
                <input type="text" name="keyword" class="form-control" placeholder="Tên sân, đường phố, cụm sân...">
            </div>
            <div class="col-lg-2 col-md-6">
                <label class="form-label fw-bold text-secondary small mb-1"><i class="bi bi-geo-alt text-danger me-1"></i> Khu vực / Tỉnh thành</label>
                <input type="text" name="khu_vuc" class="form-control" list="areaSuggestionsHome" placeholder="Tất cả khu vực...">
                <datalist id="areaSuggestionsHome">
                    <?php
                    $homeAreas = [];
                    foreach ($cumSanList as $cum) {
                        if (!empty($cum['tinh_thanh'])) $homeAreas[$cum['tinh_thanh']] = true;
                        if (!empty($cum['khu_vuc'])) $homeAreas[$cum['khu_vuc']] = true;
                        if (!empty($cum['ten_cum_san'])) $homeAreas[$cum['ten_cum_san']] = true;
                    }
                    foreach (array_keys($homeAreas) as $areaOpt): ?>
                        <option value="<?php echo e($areaOpt); ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label fw-bold text-secondary small mb-1"><i class="bi bi-people text-primary me-1"></i> Loại sân</label>
                <select name="loai_san_id" class="form-select">
                    <option value="">-- Tất cả --</option>
                    <?php foreach ($loaiSanList as $loai): ?>
                        <option value="<?php echo (int)$loai['id']; ?>"><?php echo e($loai['ten_loai']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label fw-bold text-secondary small mb-1"><i class="bi bi-calendar-event text-warning me-1"></i> Ngày đá</label>
                <input type="date" name="ngay_dat" class="form-control" value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="col-lg-3 col-md-4">
                <label class="form-label fw-bold text-secondary small mb-1"><i class="bi bi-clock text-success me-1"></i> Khung giờ muốn đặt</label>
                <div class="input-group">
                    <input type="time" name="gio_bat_dau" class="form-control" value="" title="Giờ bắt đầu">
                    <span class="input-group-text bg-light border-start-0 border-end-0 px-2">-</span>
                    <input type="time" name="gio_ket_thuc" class="form-control" value="" title="Giờ kết thúc">
                    <button type="submit" class="btn btn-primary-pitch px-3" title="Tìm kiếm toàn hệ thống">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- SÂN BÓNG NỔI BẬT (100% REAL DB DATA) -->
<section class="py-5 mt-2">
    <div class="container">
        <div class="section-header reveal-up">
            <span class="section-badge"><i class="bi bi-stars"></i> Chất lượng hàng đầu</span>
            <h2 class="section-title">Sân Bóng Nổi Bật Hôm Nay</h2>
            <p class="section-desc">Hệ thống mặt cỏ nhân tạo đạt chuẩn, đèn pha chống chói và vị trí thuận tiện — cập nhật giá &amp; ảnh trực tiếp từ hệ thống quản trị</p>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredPitches as $pitch):
                $imgUrl = getPitchMainImage($pitch['id'], $pitch['cum_san_id'], $pdo);
                $bookedTodayCnt = $todayBookedMap[(int)$pitch['id']] ?? 0;
            ?>
                <div class="col-lg-4 col-md-6 reveal-up">
                    <article class="pitch-card">
                        <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$pitch['id']; ?>" class="pitch-img-wrapper d-block text-decoration-none">
                            <img src="<?php echo e($imgUrl); ?>" alt="<?php echo e($pitch['ten_san']); ?>" loading="lazy">
                            <span class="pitch-badge-type"><i class="bi bi-people-fill me-1 text-success"></i> <?php echo e($pitch['ten_loai']); ?></span>
                            <span class="pitch-badge-status"><?php echo renderPitchStatusBadge($pitch['trang_thai']); ?></span>
                            <span class="pitch-badge-price-float">
                                <i class="bi bi-tag-fill text-warning me-1"></i><?php echo formatCurrency($pitch['gia_theo_gio']); ?>/h
                            </span>
                        </a>
                        <div class="pitch-body">
                            <div class="d-flex align-items-center justify-content-between mb-1 small">
                                <span class="text-success fw-semibold"><i class="bi bi-building me-1"></i><?php echo e($pitch['ten_cum_san']); ?></span>
                                <span class="badge bg-light text-secondary border">
                                    <?php echo $bookedTodayCnt > 0 ? $bookedTodayCnt . ' lịch hôm nay' : 'Còn nhiều khung giờ'; ?>
                                </span>
                            </div>

                            <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$pitch['id']; ?>" class="pitch-title">
                                <?php echo e($pitch['ten_san']); ?>
                            </a>

                            <div class="pitch-location">
                                <i class="bi bi-geo-alt-fill text-danger flex-shrink-0 mt-1"></i>
                                <span><?php echo e($pitch['dia_chi']); ?></span>
                            </div>

                            <?php if (!empty($pitch['ghi_chu'])): ?>
                                <p class="text-muted small mb-3" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                    <i class="bi bi-check2-circle text-success me-1"></i><?php echo e($pitch['ghi_chu']); ?>
                                </p>
                            <?php endif; ?>

                            <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
                                <div class="pitch-price-tag">
                                    <span class="price-accent"><?php echo formatCurrency($pitch['gia_theo_gio']); ?></span>
                                    <small>/ giờ</small>
                                </div>
                                <div class="pitch-card-actions">
                                    <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$pitch['id']; ?>" class="btn btn-outline-secondary btn-sm rounded-3 px-2">
                                        Chi tiết
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>/pages/dat-san.php?san_bong_id=<?php echo (int)$pitch['id']; ?>" class="btn btn-primary-pitch btn-sm px-3">
                                        <i class="bi bi-lightning-charge-fill me-1"></i> Đặt ngay
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-5 reveal-up">
            <a href="<?php echo BASE_URL; ?>/pages/san-bong.php" class="btn btn-outline-pitch px-4 py-2">
                Xem toàn bộ <?php echo $totalActivePitches; ?> sân bóng <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</section>

<!-- PHÂN LOẠI SÂN 5 & SÂN 7 -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="section-header reveal-up">
            <span class="section-badge"><i class="bi bi-diagram-3"></i> Quy mô đa dạng</span>
            <h2 class="section-title">Chọn Nhanh Sân 5 Người &amp; Sân 7 Người</h2>
            <p class="section-desc">Phân loại trực quan giúp đội bóng chọn đúng quy mô sân cho trận giao hữu hoặc giải đấu phong trào</p>
        </div>

        <div class="text-center mb-4">
            <ul class="nav nav-pills nav-pills-premium" id="pitchTypeTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pitch5-tab" data-bs-toggle="pill" data-bs-target="#pitch5" type="button" role="tab">
                        <i class="bi bi-people me-1"></i> Sân 5 Người (<?php echo count($pitches5); ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pitch7-tab" data-bs-toggle="pill" data-bs-target="#pitch7" type="button" role="tab">
                        <i class="bi bi-diagram-3 me-1"></i> Sân 7 Người (<?php echo count($pitches7); ?>)
                    </button>
                </li>
            </ul>
        </div>

        <div class="tab-content" id="pitchTypeTabContent">
            <!-- TAB SÂN 5 -->
            <div class="tab-pane fade show active" id="pitch5" role="tabpanel">
                <div class="row g-4">
                    <?php foreach ($pitches5 as $p):
                        $img = getPitchMainImage($p['id'], $p['cum_san_id'], $pdo);
                    ?>
                        <div class="col-lg-4 col-md-6">
                            <article class="pitch-card">
                                <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$p['id']; ?>" class="pitch-img-wrapper d-block text-decoration-none">
                                    <img src="<?php echo e($img); ?>" alt="<?php echo e($p['ten_san']); ?>" loading="lazy">
                                    <span class="pitch-badge-type">Sân 5 người</span>
                                    <span class="pitch-badge-status"><?php echo renderPitchStatusBadge($p['trang_thai']); ?></span>
                                </a>
                                <div class="pitch-body">
                                    <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$p['id']; ?>" class="pitch-title"><?php echo e($p['ten_san']); ?></a>
                                    <div class="pitch-location">
                                        <i class="bi bi-geo-alt-fill text-danger flex-shrink-0 mt-1"></i>
                                        <span><?php echo e($p['ten_cum_san']); ?> · <?php echo e($p['dia_chi']); ?></span>
                                    </div>
                                    <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
                                        <span class="pitch-price-tag"><span class="price-accent"><?php echo formatCurrency($p['gia_theo_gio']); ?></span> <small>/h</small></span>
                                        <div class="pitch-card-actions">
                                            <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-outline-secondary btn-sm rounded-3">Chi tiết</a>
                                            <a href="<?php echo BASE_URL; ?>/pages/dat-san.php?san_bong_id=<?php echo (int)$p['id']; ?>" class="btn btn-primary-pitch btn-sm">Đặt sân</a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- TAB SÂN 7 -->
            <div class="tab-pane fade" id="pitch7" role="tabpanel">
                <div class="row g-4">
                    <?php foreach ($pitches7 as $p):
                        $img = getPitchMainImage($p['id'], $p['cum_san_id'], $pdo);
                    ?>
                        <div class="col-lg-4 col-md-6">
                            <article class="pitch-card">
                                <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$p['id']; ?>" class="pitch-img-wrapper d-block text-decoration-none">
                                    <img src="<?php echo e($img); ?>" alt="<?php echo e($p['ten_san']); ?>" loading="lazy">
                                    <span class="pitch-badge-type">Sân 7 người</span>
                                    <span class="pitch-badge-status"><?php echo renderPitchStatusBadge($p['trang_thai']); ?></span>
                                </a>
                                <div class="pitch-body">
                                    <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$p['id']; ?>" class="pitch-title"><?php echo e($p['ten_san']); ?></a>
                                    <div class="pitch-location">
                                        <i class="bi bi-geo-alt-fill text-danger flex-shrink-0 mt-1"></i>
                                        <span><?php echo e($p['ten_cum_san']); ?> · <?php echo e($p['dia_chi']); ?></span>
                                    </div>
                                    <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
                                        <span class="pitch-price-tag"><span class="price-accent"><?php echo formatCurrency($p['gia_theo_gio']); ?></span> <small>/h</small></span>
                                        <div class="pitch-card-actions">
                                            <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-outline-secondary btn-sm rounded-3">Chi tiết</a>
                                            <a href="<?php echo BASE_URL; ?>/pages/dat-san.php?san_bong_id=<?php echo (int)$p['id']; ?>" class="btn btn-primary-pitch btn-sm">Đặt sân</a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SÂN ĐƯỢC YÊU THÍCH / ĐẶT NHIỀU NHẤT -->
<?php if (!empty($popularPitches)): ?>
<section class="py-5">
    <div class="container">
        <div class="section-header reveal-up">
            <span class="section-badge"><i class="bi bi-fire"></i> Được lựa chọn nhiều</span>
            <h2 class="section-title">Sân Bóng Được Yêu Thích Nhất</h2>
            <p class="section-desc">Xếp hạng dựa trên lượt đặt sân thực tế của cộng đồng cầu thủ trên hệ thống BongDa16h</p>
        </div>

        <div class="row g-4">
            <?php foreach ($popularPitches as $rankIdx => $pop):
                $popImg = getPitchMainImage($pop['id'], $pop['cum_san_id'], $pdo);
            ?>
                <div class="col-lg-4 col-md-6 reveal-up">
                    <article class="pitch-card">
                        <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$pop['id']; ?>" class="pitch-img-wrapper d-block text-decoration-none">
                            <img src="<?php echo e($popImg); ?>" alt="<?php echo e($pop['ten_san']); ?>" loading="lazy">
                            <span class="pitch-badge-type">
                                <i class="bi bi-trophy-fill text-warning me-1"></i> Top #<?php echo $rankIdx + 1; ?> · <?php echo e($pop['ten_loai']); ?>
                            </span>
                            <span class="pitch-badge-price-float">
                                <i class="bi bi-calendar2-check text-success me-1"></i><?php echo (int)$pop['booking_count']; ?> lượt đặt
                            </span>
                        </a>
                        <div class="pitch-body">
                            <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-san.php?id=<?php echo (int)$pop['id']; ?>" class="pitch-title"><?php echo e($pop['ten_san']); ?></a>
                            <div class="pitch-location">
                                <i class="bi bi-geo-alt-fill text-danger flex-shrink-0 mt-1"></i>
                                <span><?php echo e($pop['ten_cum_san']); ?> - <?php echo e($pop['dia_chi']); ?></span>
                            </div>
                            <div class="mt-auto d-flex align-items-center justify-content-between pt-3 border-top">
                                <div class="pitch-price-tag"><span class="price-accent"><?php echo formatCurrency($pop['gia_theo_gio']); ?></span> <small>/ giờ</small></div>
                                <a href="<?php echo BASE_URL; ?>/pages/dat-san.php?san_bong_id=<?php echo (int)$pop['id']; ?>" class="btn btn-primary-pitch btn-sm">
                                    Đặt ngay <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CỤM SÂN THỂ THAO ĐỐI TÁC -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="section-header reveal-up">
            <span class="section-badge"><i class="bi bi-geo-alt-fill"></i> Địa điểm rộng khắp</span>
            <h2 class="section-title">Các Cụm Sân Thể Thao Đối Tác</h2>
            <p class="section-desc">Bãi đỗ xe rộng rãi, căn tin giải khát, hệ thống chỉ đường Google Maps chính xác từng địa điểm</p>
        </div>

        <div class="row g-4">
            <?php foreach ($cumSanList as $cum):
                $mapUrl   = getGoogleMapUrl($cum);
                $totalSub = (int)($cum['total_pitches'] ?? 0);
                $cumImg   = getPitchMainImage(0, $cum['id'], $pdo);
            ?>
                <div class="col-lg-4 col-md-6 reveal-up">
                    <div class="complex-card">
                        <img src="<?php echo e($cumImg); ?>" alt="<?php echo e($cum['ten_cum_san']); ?>" class="complex-img" loading="lazy">
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">
                                    <?php echo $totalSub; ?> sân bóng
                                </span>
                                <small class="text-muted fw-semibold">
                                    <i class="bi bi-clock text-success me-1"></i><?php echo formatTime($cum['gio_mo_cua'] ?? ''); ?> - <?php echo formatTime($cum['gio_dong_cua'] ?? ''); ?>
                                </small>
                            </div>

                            <h5 class="fw-bold text-navy mb-2"><?php echo e($cum['ten_cum_san']); ?></h5>
                            <p class="text-muted small mb-2"><i class="bi bi-geo-alt-fill text-danger me-1"></i> <?php echo e($cum['dia_chi']); ?></p>
                            <p class="text-muted small mb-3"><i class="bi bi-telephone-fill text-primary me-1"></i> <?php echo e($cum['so_dien_thoai_lien_he'] ?: '0981 122 334'); ?></p>

                            <div class="mt-auto d-flex gap-2 pt-3 border-top">
                                <a href="<?php echo e($mapUrl); ?>" target="_blank" class="btn btn-outline-danger btn-sm flex-fill rounded-3">
                                    <i class="bi bi-map-fill me-1"></i> Google Maps
                                </a>
                                <a href="<?php echo BASE_URL; ?>/pages/chi-tiet-cum-san.php?id=<?php echo (int)$cum['id']; ?>" class="btn btn-outline-pitch btn-sm flex-fill">
                                    Xem sân
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- LỢI ÍCH NỀN TẢNG & DỊCH VỤ ĐI KÈM -->
<section class="py-5">
    <div class="container">
        <div class="section-header reveal-up">
            <span class="section-badge"><i class="bi bi-shield-check"></i> Vì sao chọn BongDa16h</span>
            <h2 class="section-title">Trải Nghiệm Đặt Sân Đẳng Cấp</h2>
            <p class="section-desc">Mọi quy trình từ kiểm tra khung giờ trống đến thanh toán và đối soát đều được tự động hóa chuẩn xác</p>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-lg-3 col-md-6 reveal-up">
                <div class="benefit-card">
                    <div class="benefit-icon bg-success-subtle text-success"><i class="bi bi-calendar2-check-fill"></i></div>
                    <h5 class="fw-bold text-navy mb-2">Khóa lịch chống trùng</h5>
                    <p class="text-muted small mb-0">Kiểm tra lịch trực tiếp trong Database theo từng phút, cam kết giữ sân 100% sau khi xác nhận.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 reveal-up">
                <div class="benefit-card">
                    <div class="benefit-icon bg-warning-subtle text-warning"><i class="bi bi-cash-coin"></i></div>
                    <h5 class="fw-bold text-navy mb-2">Giá niêm yết minh bạch</h5>
                    <p class="text-muted small mb-0">Tính tiền tự động theo giá chuẩn từ chủ sân và thời lượng thực tế, không phụ thu ẩn.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 reveal-up">
                <div class="benefit-card">
                    <div class="benefit-icon bg-primary-subtle text-primary"><i class="bi bi-qr-code-scan"></i></div>
                    <h5 class="fw-bold text-navy mb-2">Thanh toán đa kênh</h5>
                    <p class="text-muted small mb-0">Hỗ trợ Tiền mặt tại sân, VietQR, ví MoMo và VNPAY kèm mã đơn tra cứu lịch sử rõ ràng.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 reveal-up">
                <div class="benefit-card">
                    <div class="benefit-icon bg-danger-subtle text-danger"><i class="bi bi-people-fill"></i></div>
                    <h5 class="fw-bold text-navy mb-2">Tìm đối giao lưu nhanh</h5>
                    <p class="text-muted small mb-0">Kết nối đội bóng cùng trình độ ngay quanh cụm sân yêu thích chỉ với một chạm.</p>
                </div>
            </div>
        </div>

        <?php if (!empty($dichVuList)): ?>
            <div class="p-4 p-md-5 bg-white rounded-4 border shadow-sm reveal-up">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <span class="section-badge mb-1"><i class="bi bi-cup-straw"></i> Tiện ích tại sân</span>
                        <h4 class="fw-bold text-navy mb-0">Dịch Vụ Bổ Sung Sẵn Có</h4>
                    </div>
                    <a href="<?php echo BASE_URL; ?>/pages/dat-san.php" class="btn btn-outline-pitch btn-sm">Chọn kèm khi đặt sân</a>
                </div>
                <div class="row g-3">
                    <?php foreach ($dichVuList as $dv): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between gap-3 h-100">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="rounded-3 bg-success-subtle text-success d-inline-flex align-items-center justify-content-center" style="width:44px;height:44px;">
                                        <i class="bi bi-cup-straw fs-5"></i>
                                    </span>
                                    <div>
                                        <div class="fw-bold text-navy"><?php echo e($dv['ten_dich_vu']); ?></div>
                                        <small class="text-muted">Đơn vị: <?php echo e($dv['don_vi_tinh'] ?? 'Chai/Bộ'); ?></small>
                                    </div>
                                </div>
                                <strong class="text-success fs-6 tabular-nums text-nowrap"><?php echo formatCurrency($dv['don_gia']); ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- BANNER TÌM ĐỐI ĐÁ BÓNG -->
<section class="py-5" style="background: radial-gradient(circle at 80% 30%, rgba(34,197,94,0.28), transparent 50%), linear-gradient(135deg, #0b1220 0%, #064e3b 100%); color: white;">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8 reveal-up">
                <span class="hero-kicker mb-3">
                    <i class="bi bi-broadcast-pin"></i> Cộng đồng bóng đá phong trào
                </span>
                <h2 class="display-6 fw-bold mb-3 text-white">Tìm Đối Đá Bóng — Ghép Kèo Quanh Khu Vực</h2>
                <p class="text-light text-opacity-75 fs-6 mb-4" style="max-width: 640px;">
                    Thiếu đối thủ cọ xát cuối tuần hay cần tìm đội đá cùng trình độ quanh sân gần bạn? Đăng tin tìm đối miễn phí và kết nối trực tiếp với hàng chục đội bóng mỗi ngày.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?php echo BASE_URL; ?>/pages/tim-doi-bong.php" class="btn btn-primary-pitch btn-lg px-4">
                        <i class="bi bi-broadcast me-1"></i> Khám Phá Kèo Giao Lưu
                    </a>
                    <a href="<?php echo BASE_URL; ?>/pages/tim-doi-bong.php" class="btn btn-glass-light btn-lg px-4">
                        <i class="bi bi-plus-circle me-1"></i> Đăng Tin Tìm Đối
                    </a>
                </div>
            </div>
            <div class="col-lg-4 text-center reveal-up">
                <div class="p-4 rounded-4 border border-white border-opacity-25 shadow-lg" style="background: rgba(255,255,255,0.08); backdrop-filter: blur(12px);">
                    <div class="display-3 text-warning mb-2"><i class="bi bi-trophy-fill"></i></div>
                    <h5 class="fw-bold text-white mb-2">Ghép Trận Văn Minh</h5>
                    <p class="text-light text-opacity-75 small mb-0">Lọc theo loại sân 5/7 người, trình độ Giao lưu – Phong trào – Khá và bán kính gần sân của bạn.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- QUY TRÌNH ĐẶT SÂN 4 BƯỚC -->
<section class="py-5">
    <div class="container">
        <div class="section-header reveal-up">
            <span class="section-badge"><i class="bi bi-list-ol"></i> Nhanh gọn trong 60 giây</span>
            <h2 class="section-title">Quy Trình Đặt Sân Tại BongDa16h</h2>
            <p class="section-desc">4 bước trực quan để sở hữu khung giờ vàng cùng đồng đội</p>
        </div>

        <div class="row g-4 text-center">
            <div class="col-lg-3 col-md-6 reveal-up">
                <div class="benefit-card text-center">
                    <div class="benefit-icon bg-success-subtle text-success mx-auto"><i class="bi bi-search"></i></div>
                    <h5 class="fw-bold text-navy">1. Chọn sân ưng ý</h5>
                    <p class="text-muted small mb-0">Tìm kiếm theo khu vực, loại sân 5/7 người và xem ảnh thực tế từng sân.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 reveal-up">
                <div class="benefit-card text-center">
                    <div class="benefit-icon bg-primary-subtle text-primary mx-auto"><i class="bi bi-clock-history"></i></div>
                    <h5 class="fw-bold text-navy">2. Chọn ngày &amp; giờ</h5>
                    <p class="text-muted small mb-0">Xem ngay khung giờ đã đặt, chọn giờ trống và xem tạm tính tức thì.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 reveal-up">
                <div class="benefit-card text-center">
                    <div class="benefit-icon bg-warning-subtle text-warning mx-auto"><i class="bi bi-check2-circle"></i></div>
                    <h5 class="fw-bold text-navy">3. Dịch vụ &amp; Xác nhận</h5>
                    <p class="text-muted small mb-0">Thêm nước uống, áo tập và chọn phương thức thanh toán thuận tiện nhất.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 reveal-up">
                <div class="benefit-card text-center">
                    <div class="benefit-icon bg-danger-subtle text-danger mx-auto"><i class="bi bi-trophy"></i></div>
                    <h5 class="fw-bold text-navy">4. Ra sân tỏa sáng</h5>
                    <p class="text-muted small mb-0">Đến sân đúng giờ với mã đơn #BD16H và tận hưởng trận cầu đỉnh cao.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
