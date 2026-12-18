<?php
/**
 * Thư viện xử lý nghiệp vụ Xóa & Ẩn danh hóa tài khoản khách hàng
 * Dự án: BongDa16h
 * Bảo đảm toàn vẹn dữ liệu đặt sân, thanh toán, đối soát và chống xóa nhầm Admin
 */

/**
 * Tự động đồng bộ cấu trúc cột/bảng cần thiết cho chức năng xóa tài khoản (an toàn, chỉ chạy 1 lần/request)
 */
function ensureAccountDeletionSchema(PDO $pdo, $force = false) {
    static $synced = false;
    if ($synced && !$force) {
        return;
    }
    if (!$force && !empty($_SESSION['_del_schema_synced_v1'])) {
        $synced = true;
        return;
    }
    $synced = true;

    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver !== 'mysql') {
            return;
        }

        // 1. Bổ sung cột trạng thái & deleted_at vào nguoi_dung nếu chưa có
        $cols = $pdo->query("SHOW COLUMNS FROM `nguoi_dung`")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($cols)) {
            if (!in_array('trang_thai', $cols, true)) {
                $pdo->exec("ALTER TABLE `nguoi_dung` ADD COLUMN `trang_thai` ENUM('Hoạt động', 'Chờ xóa', 'Đã xóa') NOT NULL DEFAULT 'Hoạt động'");
            }
            if (!in_array('deleted_at', $cols, true)) {
                $pdo->exec("ALTER TABLE `nguoi_dung` ADD COLUMN `deleted_at` TIMESTAMP NULL DEFAULT NULL");
            }
        }

        // 2. Tạo bảng yeu_cau_xoa_tai_khoan nếu chưa có
        $hasTable = (bool)$pdo->query("SHOW TABLES LIKE 'yeu_cau_xoa_tai_khoan'")->fetchColumn();
        if (!$hasTable) {
            $createSql = "
                CREATE TABLE IF NOT EXISTS `yeu_cau_xoa_tai_khoan` (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `nguoi_dung_id` INT(11) DEFAULT NULL,
                  `user_id_goc` INT(11) NOT NULL,
                  `thong_tin_an_danh` VARCHAR(150) DEFAULT NULL,
                  `ly_do` TEXT DEFAULT NULL,
                  `so_don_dat_san` INT(11) NOT NULL DEFAULT 0,
                  `so_don_hoat_dong` INT(11) NOT NULL DEFAULT 0,
                  `hinh_thuc` ENUM('Tự xóa ngay', 'Chờ Admin duyệt', 'Admin xóa trực tiếp') NOT NULL DEFAULT 'Tự xóa ngay',
                  `trang_thai` ENUM('Chờ duyệt', 'Đã hoàn thành', 'Đã từ chối') NOT NULL DEFAULT 'Chờ duyệt',
                  `ghi_chu_xu_ly` TEXT DEFAULT NULL,
                  `nguoi_xu_ly_id` INT(11) DEFAULT NULL,
                  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `processed_at` TIMESTAMP NULL DEFAULT NULL,
                  PRIMARY KEY (`id`),
                  KEY `idx_ycx_nguoi_dung` (`nguoi_dung_id`),
                  KEY `idx_ycx_trang_thai` (`trang_thai`),
                  CONSTRAINT `fk_ycx_nguoi_dung` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ";
            try {
                $pdo->exec($createSql);
            } catch (Throwable $fkErr) {
                // Fallback nếu bảng nguoi_dung trên hosting dùng MyISAM không hỗ trợ FK
                $fallbackSql = str_replace(
                    ",\n                  CONSTRAINT `fk_ycx_nguoi_dung` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL ON UPDATE CASCADE",
                    '',
                    $createSql
                );
                $pdo->exec($fallbackSql);
            }
        } else {
            // Đảm bảo ENUM hinh_thuc hỗ trợ 'Admin xóa trực tiếp' nếu bảng đã được tạo từ phiên bản trước
            try {
                $colStmt = $pdo->query("SHOW COLUMNS FROM `yeu_cau_xoa_tai_khoan` LIKE 'hinh_thuc'");
                $colInfo = $colStmt->fetch();
                if ($colInfo && isset($colInfo['Type']) && strpos($colInfo['Type'], 'Admin xóa trực tiếp') === false) {
                    $pdo->exec("ALTER TABLE `yeu_cau_xoa_tai_khoan` MODIFY COLUMN `hinh_thuc` ENUM('Tự xóa ngay', 'Chờ Admin duyệt', 'Admin xóa trực tiếp') NOT NULL DEFAULT 'Tự xóa ngay'");
                }
            } catch (Throwable $enumErr) {
                error_log('Account deletion hinh_thuc upgrade notice: ' . $enumErr->getMessage());
            }
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_del_schema_synced_v1'] = true;
        }
    } catch (Throwable $e) {
        if (function_exists('bongdaLogError')) {
            bongdaLogError('SQL_SCHEMA', 'Account deletion schema sync notice: ' . $e->getMessage(), __FILE__, __LINE__);
        } else {
            error_log('Account deletion schema sync notice: ' . $e->getMessage());
        }
    }
}

/**
 * Thống kê tổng đơn đặt sân và các đơn đang chờ xác nhận / đang hoặc sắp diễn ra của tài khoản
 */
function getUserBookingSummary(PDO $pdo, $userId, $today = null, $nowTime = null) {
    $userId = (int)$userId;
    $today = $today ?: date('Y-m-d');
    $nowTime = $nowTime ?: date('H:i:s');

    $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM dat_san WHERE nguoi_dung_id = ?");
    $totalStmt->execute([$userId]);
    $totalBookings = (int)$totalStmt->fetchColumn();

    $activeStmt = $pdo->prepare("
        SELECT d.id, d.ngay_dat, d.gio_bat_dau, d.gio_ket_thuc, d.trang_thai_dat, d.tong_tien,
               s.ten_san
        FROM dat_san d
        LEFT JOIN san_bong s ON d.san_bong_id = s.id
        WHERE d.nguoi_dung_id = ?
          AND (
              d.trang_thai_dat = 'Chờ xác nhận'
              OR (
                  d.trang_thai_dat = 'Đã xác nhận'
                  AND (d.ngay_dat > ? OR (d.ngay_dat = ? AND d.gio_ket_thuc >= ?))
              )
          )
        ORDER BY d.ngay_dat ASC, d.gio_bat_dau ASC
    ");
    $activeStmt->execute([$userId, $today, $today, $nowTime]);
    $activeBookings = $activeStmt->fetchAll();

    return [
        'total_bookings'  => $totalBookings,
        'active_bookings' => $activeBookings,
        'active_count'    => count($activeBookings)
    ];
}

/**
 * Kiểm tra chuỗi số điện thoại đã bị ẩn danh chưa
 */
function isAnonymizedPhone($phone) {
    if ($phone === null || $phone === '') {
        return false;
    }
    return strncmp((string)$phone, 'del_', 4) === 0 || $phone === 'Đã ẩn';
}

/**
 * Thực thi xóa hoặc ẩn danh hóa tài khoản an toàn trong Transaction
 * Không bao giờ xóa tài khoản Admin hoặc xóa dữ liệu đặt sân / thanh toán đối soát
 */
function executeAccountDeletionOrAnonymization(PDO $pdo, array $targetUser, array $options = []) {
    $targetUserId = (int)($targetUser['id'] ?? 0);
    $roleId       = (int)($targetUser['vai_tro_id'] ?? 0);
    $userStatus   = $targetUser['trang_thai'] ?? 'Hoạt động';

    $initiatedBy     = $options['initiated_by'] ?? 'customer'; // 'customer' | 'admin'
    $confirmPhone    = trim((string)($options['confirm_phone'] ?? ''));
    $rawLyDo         = trim((string)($options['ly_do'] ?? ''));
    $lyDo            = function_exists('safeSubstr') ? safeSubstr($rawLyDo, 0, 500) : substr($rawLyDo, 0, 500);
    $adminId         = isset($options['admin_id']) ? (int)$options['admin_id'] : null;
    $requestId       = isset($options['request_id']) ? (int)$options['request_id'] : null;
    $allowWithActive = !empty($options['allow_with_active']);
    $rawNote         = trim((string)($options['ghi_chu'] ?? ''));
    $customNote      = function_exists('safeSubstr') ? safeSubstr($rawNote, 0, 500) : substr($rawNote, 0, 500);
    $today           = $options['today'] ?? date('Y-m-d');
    $nowTime         = $options['now_time'] ?? date('H:i:s');
    $nowDateTime     = $options['now_datetime'] ?? date('Y-m-d H:i:s');

    if ($targetUserId <= 0) {
        return ['success' => false, 'code' => 'INVALID_USER', 'message' => 'Tài khoản không hợp lệ!'];
    }

    // 1. Bảo vệ tuyệt đối tài khoản Quản trị viên (Admin)
    if ($roleId === 1) {
        return ['success' => false, 'code' => 'ADMIN_PROTECTED', 'message' => 'Không được phép xóa tài khoản Quản trị viên hệ thống!'];
    }

    // Khách hàng tự xóa chỉ áp dụng cho vai_tro_id = 3 (Khách hàng)
    if ($initiatedBy === 'customer' && $roleId !== 3) {
        return ['success' => false, 'code' => 'ROLE_NOT_ALLOWED', 'message' => 'Tài khoản Nhân viên / Quản trị không thể tự xóa tại đây!'];
    }

    if ($userStatus === 'Đã xóa') {
        return ['success' => false, 'code' => 'ALREADY_DELETED', 'message' => 'Tài khoản này đã được xóa hoặc vô hiệu hóa trước đó!'];
    }

    // Đối chiếu chính xác số điện thoại nếu có truyền để chống xóa nhầm người dùng
    if ($confirmPhone !== '' && ($targetUser['so_dien_thoai'] ?? '') !== $confirmPhone) {
        return ['success' => false, 'code' => 'PHONE_MISMATCH', 'message' => 'Thông tin số điện thoại đối chiếu không khớp với tài khoản #' . $targetUserId . '. Đã hủy thao tác để tránh xóa nhầm!'];
    }

    // Đảm bảo schema đã đồng bộ trước khi mở Transaction (tránh DDL implicit commit)
    ensureAccountDeletionSchema($pdo);

    $startedTx = false;
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $startedTx = true;
    }

    try {
        // Khóa dòng bản ghi trong transaction (trên MySQL) để chặn submit lặp song song
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $lockSql = $driver === 'mysql'
            ? "SELECT * FROM nguoi_dung WHERE id = ? LIMIT 1 FOR UPDATE"
            : "SELECT * FROM nguoi_dung WHERE id = ? LIMIT 1";
        $lockStmt = $pdo->prepare($lockSql);
        $lockStmt->execute([$targetUserId]);
        $lockedUser = $lockStmt->fetch();

        if (!$lockedUser || ($lockedUser['trang_thai'] ?? 'Hoạt động') === 'Đã xóa') {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'code' => 'ALREADY_DELETED', 'message' => 'Tài khoản không tồn tại hoặc đã được xóa trước đó!'];
        }
        if ((int)($lockedUser['vai_tro_id'] ?? 0) === 1) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'code' => 'ADMIN_PROTECTED', 'message' => 'Không được phép xóa tài khoản Quản trị viên hệ thống!'];
        }
        if ($confirmPhone !== '' && ($lockedUser['so_dien_thoai'] ?? '') !== $confirmPhone) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'code' => 'PHONE_MISMATCH', 'message' => 'Số điện thoại đối chiếu không khớp!'];
        }

        $summary = getUserBookingSummary($pdo, $targetUserId, $today, $nowTime);
        $totalBookings = $summary['total_bookings'];
        $activeCount   = $summary['active_count'];

        // 2. Nếu còn đơn đang chờ xác nhận hoặc đang/sắp diễn ra và chưa được phép bỏ qua -> chuyển sang Chờ Admin duyệt
        if ($activeCount > 0 && !$allowWithActive) {
            if ($initiatedBy === 'customer') {
                // Kiểm tra xem đã có yêu cầu Chờ duyệt trước đó chưa
                $chkReq = $pdo->prepare("SELECT id FROM yeu_cau_xoa_tai_khoan WHERE nguoi_dung_id = ? AND trang_thai = 'Chờ duyệt' ORDER BY id DESC LIMIT 1");
                $chkReq->execute([$targetUserId]);
                $existingReqId = (int)$chkReq->fetchColumn();

                $note = "Tài khoản còn {$activeCount} đơn đặt sân đang chờ xác nhận hoặc đang/sắp diễn ra. Chờ Quản trị viên kiểm tra duyệt.";

                if ($existingReqId > 0) {
                    $updReq = $pdo->prepare("
                        UPDATE yeu_cau_xoa_tai_khoan
                        SET ly_do = ?, so_don_dat_san = ?, so_don_hoat_dong = ?, ghi_chu_xu_ly = ?
                        WHERE id = ?
                    ");
                    $updReq->execute([$lyDo !== '' ? $lyDo : null, $totalBookings, $activeCount, $note, $existingReqId]);
                    $reqId = $existingReqId;
                } else {
                    $insReq = $pdo->prepare("
                        INSERT INTO yeu_cau_xoa_tai_khoan
                        (nguoi_dung_id, user_id_goc, thong_tin_an_danh, ly_do, so_don_dat_san, so_don_hoat_dong, hinh_thuc, trang_thai, ghi_chu_xu_ly, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, 'Chờ Admin duyệt', 'Chờ duyệt', ?, ?)
                    ");
                    $insReq->execute([
                        $targetUserId,
                        $targetUserId,
                        'Khách hàng #' . $targetUserId . ' (Chờ duyệt)',
                        $lyDo !== '' ? $lyDo : null,
                        $totalBookings,
                        $activeCount,
                        $note,
                        $nowDateTime
                    ]);
                    $reqId = (int)$pdo->lastInsertId();
                }

                // Đánh dấu trạng thái Chờ xóa (vẫn cho phép đăng nhập xử lý/hủy đơn đang mở)
                $pdo->prepare("UPDATE nguoi_dung SET trang_thai = 'Chờ xóa' WHERE id = ? AND vai_tro_id = 3")
                    ->execute([$targetUserId]);

                if ($startedTx) {
                    $pdo->commit();
                }

                return [
                    'success'         => true,
                    'mode'            => 'PENDING_APPROVAL',
                    'request_id'      => $reqId,
                    'total_bookings'  => $totalBookings,
                    'active_count'    => $activeCount,
                    'active_bookings' => $summary['active_bookings']
                ];
            }

            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [
                'success' => false,
                'code'    => 'ACTIVE_BOOKINGS_EXIST',
                'message' => "Tài khoản đang có {$activeCount} đơn đặt sân chưa hoàn tất."
            ];
        }

        // 3. Xử lý dữ liệu liên quan trong tim_doi_bong (nếu có bảng) - ẩn thông tin SĐT/Zalo & hủy tin đang mở
        try {
            if ($totalBookings === 0) {
                $pdo->prepare("
                    UPDATE tim_doi_bong
                    SET nguoi_dung_id = NULL,
                        nguoi_lien_he = 'Tài khoản đã xóa',
                        so_dien_thoai = 'Đã ẩn',
                        zalo = NULL,
                        trang_thai = CASE WHEN trang_thai = 'Đang tìm đối' THEN 'Đã hủy' ELSE trang_thai END
                    WHERE nguoi_dung_id = ?
                ")->execute([$targetUserId]);
            } else {
                $pdo->prepare("
                    UPDATE tim_doi_bong
                    SET nguoi_lien_he = 'Tài khoản đã xóa',
                        so_dien_thoai = 'Đã ẩn',
                        zalo = NULL,
                        trang_thai = CASE WHEN trang_thai = 'Đang tìm đối' THEN 'Đã hủy' ELSE trang_thai END
                    WHERE nguoi_dung_id = ?
                ")->execute([$targetUserId]);
            }
        } catch (Throwable $matchErr) {
            // Bỏ qua an toàn nếu bảng tim_doi_bong chưa tồn tại
        }

        $hinhThuc = $options['hinh_thuc'] ?? ($initiatedBy === 'admin' ? ($requestId ? 'Chờ Admin duyệt' : 'Admin xóa trực tiếp') : 'Tự xóa ngay');

        if ($totalBookings > 0) {
            // 4A. CÓ LỊCH SỬ ĐẶT SÂN / GIAO DỊCH -> ẨN DANH HÓA TÀI KHOẢN, GIỮ NGUYÊN ĐƠN ĐẶT SÂN & THANH TOÁN
            $anonymizedName  = 'Khách hàng đã xóa #' . $targetUserId;
            $anonymizedPhone = 'del_' . $targetUserId;
            $invalidPassword = '*DELETED*' . bin2hex(random_bytes(20));

            $updUser = $pdo->prepare("
                UPDATE nguoi_dung
                SET ho_ten = ?,
                    email = NULL,
                    so_dien_thoai = ?,
                    mat_khau = ?,
                    trang_thai = 'Đã xóa',
                    deleted_at = ?
                WHERE id = ? AND vai_tro_id != 1
            ");
            $updUser->execute([$anonymizedName, $anonymizedPhone, $invalidPassword, $nowDateTime, $targetUserId]);

            $defaultNote = "Đã ẩn danh hóa thông tin cá nhân và vô hiệu hóa tài khoản; giữ nguyên {$totalBookings} đơn đặt sân và giao dịch thanh toán để đối soát.";
            $finalNote = $customNote !== '' ? $customNote . ' (' . $defaultNote . ')' : $defaultNote;
            $snapshotLabel = 'Đã ẩn danh #' . $targetUserId;

            if ($requestId) {
                $pdo->prepare("
                    UPDATE yeu_cau_xoa_tai_khoan
                    SET thong_tin_an_danh = ?,
                        so_don_dat_san = ?,
                        so_don_hoat_dong = ?,
                        trang_thai = 'Đã hoàn thành',
                        ghi_chu_xu_ly = ?,
                        nguoi_xu_ly_id = ?,
                        processed_at = ?
                    WHERE id = ?
                ")->execute([$snapshotLabel, $totalBookings, $activeCount, $finalNote, $adminId, $nowDateTime, $requestId]);
            } else {
                // Đóng các yêu cầu Chờ duyệt cũ nếu có khi tự xóa
                $pdo->prepare("
                    UPDATE yeu_cau_xoa_tai_khoan
                    SET trang_thai = 'Đã hoàn thành',
                        thong_tin_an_danh = ?,
                        ghi_chu_xu_ly = 'Khách hàng tự hoàn tất xóa sau khi xử lý đơn',
                        processed_at = ?
                    WHERE nguoi_dung_id = ? AND trang_thai = 'Chờ duyệt'
                ")->execute([$snapshotLabel, $nowDateTime, $targetUserId]);

                $pdo->prepare("
                    INSERT INTO yeu_cau_xoa_tai_khoan
                    (nguoi_dung_id, user_id_goc, thong_tin_an_danh, ly_do, so_don_dat_san, so_don_hoat_dong, hinh_thuc, trang_thai, ghi_chu_xu_ly, nguoi_xu_ly_id, created_at, processed_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'Đã hoàn thành', ?, ?, ?, ?)
                ")->execute([
                    $targetUserId,
                    $targetUserId,
                    $snapshotLabel,
                    $lyDo !== '' ? $lyDo : null,
                    $totalBookings,
                    $activeCount,
                    $hinhThuc,
                    $finalNote,
                    $adminId,
                    $nowDateTime,
                    $nowDateTime
                ]);
            }

            if ($startedTx) {
                $pdo->commit();
            }

            return [
                'success'        => true,
                'mode'           => 'ANONYMIZED',
                'total_bookings' => $totalBookings,
                'active_count'   => $activeCount
            ];
        } else {
            // 4B. CHƯA CÓ ĐƠN ĐẶT SÂN NÀO -> XÓA HẲN BẢN GHI NGƯỜI DÙNG & LƯU LOG ẨN DANH
            $defaultNote = 'Khách hàng chưa có lịch sử đặt sân. Đã xóa vĩnh viễn tài khoản khỏi bảng nguoi_dung.';
            $finalNote = $customNote !== '' ? $customNote . ' (' . $defaultNote . ')' : $defaultNote;
            $snapshotLabel = 'Đã xóa vĩnh viễn #' . $targetUserId;

            // Gỡ liên kết FK trước khi xóa nguoi_dung
            $pdo->prepare("
                UPDATE yeu_cau_xoa_tai_khoan
                SET nguoi_dung_id = NULL,
                    thong_tin_an_danh = ?
                WHERE nguoi_dung_id = ?
            ")->execute([$snapshotLabel, $targetUserId]);

            if ($requestId) {
                $pdo->prepare("
                    UPDATE yeu_cau_xoa_tai_khoan
                    SET nguoi_dung_id = NULL,
                        thong_tin_an_danh = ?,
                        so_don_dat_san = 0,
                        so_don_hoat_dong = 0,
                        trang_thai = 'Đã hoàn thành',
                        ghi_chu_xu_ly = ?,
                        nguoi_xu_ly_id = ?,
                        processed_at = ?
                    WHERE id = ?
                ")->execute([$snapshotLabel, $finalNote, $adminId, $nowDateTime, $requestId]);
            } else {
                $pdo->prepare("
                    INSERT INTO yeu_cau_xoa_tai_khoan
                    (nguoi_dung_id, user_id_goc, thong_tin_an_danh, ly_do, so_don_dat_san, so_don_hoat_dong, hinh_thuc, trang_thai, ghi_chu_xu_ly, nguoi_xu_ly_id, created_at, processed_at)
                    VALUES (NULL, ?, ?, ?, 0, 0, ?, 'Đã hoàn thành', ?, ?, ?, ?)
                ")->execute([
                    $targetUserId,
                    $snapshotLabel,
                    $lyDo !== '' ? $lyDo : null,
                    $hinhThuc,
                    $finalNote,
                    $adminId,
                    $nowDateTime,
                    $nowDateTime
                ]);
            }

            // Xóa tài khoản (chỉ cho phép non-Admin)
            $pdo->prepare("DELETE FROM nguoi_dung WHERE id = ? AND vai_tro_id != 1")->execute([$targetUserId]);

            if ($startedTx) {
                $pdo->commit();
            }

            return [
                'success'        => true,
                'mode'           => 'HARD_DELETED',
                'total_bookings' => 0,
                'active_count'   => 0
            ];
        }
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [
            'success' => false,
            'code'    => 'DB_ERROR',
            'message' => 'Lỗi xử lý dữ liệu: ' . $e->getMessage()
        ];
    }
}

