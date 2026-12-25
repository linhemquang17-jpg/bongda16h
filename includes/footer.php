<?php
/**
 * Footer giao diện người dùng - Premium Sports Platform
 * Dự án: BongDa16h
 */
?>
<!-- Executive Stadium Footer -->
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="brand-icon"><i class="bi bi-dribbble"></i></span>
                    <span class="fs-4 fw-bold text-white font-display">BongDa<span class="text-success">16h</span></span>
                </div>
                <p class="text-light text-opacity-75 small mb-3" style="line-height: 1.7;">
                    Nền tảng đặt sân bóng đá cỏ nhân tạo trực tuyến thế hệ mới — kiểm tra lịch trống thời gian thực, giá minh bạch, đặt sân nhanh trong 60 giây và kết nối cộng đồng bóng đá phong trào.
                </p>
                <div class="d-flex gap-2">
                    <a href="<?php echo BASE_URL; ?>/pages/lien-he.php" class="footer-social-btn" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="<?php echo BASE_URL; ?>/pages/lien-he.php" class="footer-social-btn" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    <a href="<?php echo BASE_URL; ?>/pages/lien-he.php" class="footer-social-btn" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                    <a href="tel:0898785001" class="footer-social-btn" aria-label="Hotline"><i class="bi bi-telephone-fill"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h5>Khám phá</h5>
                <ul class="list-unstyled mb-0">
                    <li><a href="<?php echo BASE_URL; ?>/index.php" class="footer-link"><i class="bi bi-chevron-right small"></i> Trang chủ</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/pages/san-bong.php" class="footer-link"><i class="bi bi-chevron-right small"></i> Tìm sân bóng</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/pages/cum-san.php" class="footer-link"><i class="bi bi-chevron-right small"></i> Cụm sân đối tác</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/pages/dat-san.php" class="footer-link"><i class="bi bi-chevron-right small"></i> Đặt sân trực tuyến</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/pages/tim-doi-bong.php" class="footer-link"><i class="bi bi-chevron-right small"></i> Tìm đối đá bóng</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6 col-6">
                <h5>Quy mô &amp; Tiện ích</h5>
                <ul class="list-unstyled mb-0">
                    <li><a href="<?php echo BASE_URL; ?>/pages/san-bong.php?loai_san_id=1" class="footer-link"><i class="bi bi-chevron-right small"></i> Sân 5 người tiêu chuẩn</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/pages/san-bong.php?loai_san_id=2" class="footer-link"><i class="bi bi-chevron-right small"></i> Sân 7 người tiêu chuẩn</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/pages/dat-san.php" class="footer-link"><i class="bi bi-chevron-right small"></i> Dịch vụ nước uống &amp; áo tập</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/pages/lich-su-dat-san.php" class="footer-link"><i class="bi bi-chevron-right small"></i> Tra cứu lịch sử đặt sân</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/pages/lien-he.php" class="footer-link"><i class="bi bi-chevron-right small"></i> Liên hệ hỗ trợ 24/7</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h5>Thông tin liên hệ</h5>
                <ul class="list-unstyled text-light text-opacity-75 small mb-0">
                    <li class="mb-2 d-flex align-items-start gap-2"><i class="bi bi-geo-alt-fill text-success mt-1"></i> <span>TP. Vinh, Nghệ An</span></li>
                    <li class="mb-2 d-flex align-items-center gap-2"><i class="bi bi-telephone-fill text-success"></i> <a href="tel:0898785001" class="text-decoration-none text-white fw-semibold">Hotline: 0898 785 001</a></li>
                    <li class="mb-2 d-flex align-items-center gap-2"><i class="bi bi-envelope-fill text-success"></i> <a href="mailto:contact@bongda16h.vn" class="text-decoration-none text-light text-opacity-75">contact@bongda16h.vn</a></li>
                    <li class="mb-0 d-flex align-items-center gap-2"><i class="bi bi-clock-fill text-success"></i> <span>Mở cửa: 05:30 - 23:00 hàng ngày</span></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 text-light text-opacity-50">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> BongDa16h. Nền tảng đặt sân bóng đá trực tuyến chuyên nghiệp.</p>
            <div class="small">Cam kết giữ sân 100% · Thanh toán minh bạch</div>
        </div>
    </div>
</footer>

<!-- Floating Back-to-top Button -->
<button type="button" id="backToTopBtn" class="back-to-top-btn" aria-label="Cuộn lên đầu trang" title="Lên đầu trang">
    <i class="bi bi-arrow-up fs-5"></i>
</button>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Main App JS -->
<script src="<?php echo BASE_URL; ?>/assets/js/main.js?v=<?php echo @filemtime(__DIR__ . '/../assets/js/main.js') ?: '20261218'; ?>"></script>
<?php if (isset($extraJs)) echo $extraJs; ?>
</body>
</html>
