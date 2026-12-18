<?php
/**
 * Footer giao diện Quản trị Admin
 * Dự án: BongDa16h
 */
?>
        </div> <!-- End .admin-content -->
    </div> <!-- End .admin-main -->
</div> <!-- End .admin-wrapper -->

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Main App JS -->
<script src="<?php echo BASE_URL; ?>/assets/js/main.js?v=<?php echo @filemtime(__DIR__ . '/../assets/js/main.js') ?: '20261218'; ?>"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('adminSidebar');
        const backdrop = document.getElementById('adminSidebarBackdrop');
        function closeSidebar() {
            if (sidebar) sidebar.classList.remove('show');
            if (backdrop) backdrop.classList.remove('show');
        }
        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', function() {
                const isOpen = sidebar.classList.toggle('show');
                if (backdrop) backdrop.classList.toggle('show', isOpen);
            });
        }
        if (backdrop) {
            backdrop.addEventListener('click', closeSidebar);
        }
    });
</script>
</body>
</html>

