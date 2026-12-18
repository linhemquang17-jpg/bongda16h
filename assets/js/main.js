/**
 * JavaScript dùng chung & Trải nghiệm tương tác cao cấp cho BongDa16h
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Hiệu ứng Navbar Glass nâng chiều sâu khi cuộn trang
    const navbar = document.querySelector('.navbar-custom');
    const backToTopBtn = document.getElementById('backToTopBtn');

    function handleScrollEffects() {
        const y = window.scrollY || window.pageYOffset || 0;
        if (navbar) {
            navbar.classList.toggle('navbar-scrolled', y > 24);
        }
        if (backToTopBtn) {
            backToTopBtn.classList.toggle('show', y > 360);
        }
    }
    window.addEventListener('scroll', handleScrollEffects, { passive: true });
    handleScrollEffects();

    if (backToTopBtn) {
        backToTopBtn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // 2. Hiệu ứng xuất hiện mượt khi cuộn trang (IntersectionObserver)
    const revealEls = document.querySelectorAll('.reveal-up');
    if (revealEls.length > 0 && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

        revealEls.forEach(function (el) {
            observer.observe(el);
        });
    } else {
        revealEls.forEach(function (el) {
            el.classList.add('is-visible');
        });
    }

    // 3. Tắt hiệu ứng skeleton shimmer khi ảnh sân bóng tải hoàn tất
    document.querySelectorAll('.pitch-img-wrapper img').forEach(function (img) {
        const markLoaded = function () {
            if (img.parentElement) {
                img.parentElement.classList.add('img-loaded');
            }
        };
        if (img.complete) {
            markLoaded();
        } else {
            img.addEventListener('load', markLoaded, { once: true });
            img.addEventListener('error', markLoaded, { once: true });
        }
    });

    // 4. Tự động ẩn alert thông thường sau 6 giây
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                if (bsAlert) {
                    bsAlert.close();
                }
            }
        }, 6500);
    });

    // 5. Xác nhận thao tác nguy hiểm qua data-confirm
    document.querySelectorAll('[data-confirm]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            const message = this.getAttribute('data-confirm') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });

    // 6. Bật / ẩn mật khẩu cho các nút .toggle-password-btn
    document.querySelectorAll('.toggle-password-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            const isPwd = input.type === 'password';
            input.type = isPwd ? 'text' : 'password';
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    // 7. Kích hoạt Bootstrap tooltips
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).forEach(function (el) {
            new bootstrap.Tooltip(el);
        });
    }
});

/**
 * Hiển thị thông báo Toast hiện đại (không chặn giao diện)
 */
function showToast(type, message) {
    let container = document.getElementById('bdToastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'bdToastContainer';
        container.className = 'bd-toast-container';
        document.body.appendChild(container);
    }

    const colorMap = {
        success: '#10b981',
        danger: '#ef4444',
        warning: '#f59e0b',
        info: '#3b82f6'
    };
    const iconMap = {
        success: 'bi-check-circle-fill text-success',
        danger: 'bi-exclamation-triangle-fill text-danger',
        warning: 'bi-exclamation-circle-fill text-warning',
        info: 'bi-info-circle-fill text-info'
    };

    const toast = document.createElement('div');
    toast.className = 'bd-toast-item';
    toast.style.borderLeftColor = colorMap[type] || '#10b981';
    const icon = document.createElement('i');
    icon.className = 'bi fs-5 ' + (iconMap[type] || iconMap.info);
    const text = document.createElement('div');
    text.textContent = String(message || '');
    toast.appendChild(icon);
    toast.appendChild(text);
    container.appendChild(toast);

    setTimeout(function () {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(24px)';
        toast.style.transition = 'all 0.25s ease';
        setTimeout(function () {
            if (toast.parentNode) toast.parentNode.removeChild(toast);
        }, 260);
    }, 4000);
}

/**
 * Định dạng số thành tiền tệ VNĐ hiển thị trên client
 */
function formatVND(amount) {
    return new Intl.NumberFormat('vi-VN').format(amount) + ' đ';
}
