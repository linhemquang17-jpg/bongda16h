<?php
/**
 * Thư viện Quản Lý Doanh Thu, Chia Hoa Hồng 2% & Phân Quyền Chủ Sân
 * Dự án: BongDa16h
 * - 98% tiền thuê sân thuộc về chủ sân, 2% hoa hồng thuộc về hệ thống website
 * - Tính hoa hồng idempotent (mỗi đơn chỉ tính 1 lần), hỗ trợ hoàn tiền / hủy đơn
 * - Tương thích MySQL/MariaDB (XAMPP & InfinityFree) và SQLite (kiểm thử)
 */

if (!defined('WEBSITE_COMMISSION_RATE')) {
    define('WEBSITE_COMMISSION_RATE', 2.00);
}

/**
 * Tự động đồng bộ schema Database cho khu vực, chủ sân, doanh thu & hoa hồng 2%
 * Chạy an toàn 1 lần/request, không xóa dữ liệu cũ
 */
function ensureRevenueCommissionSchema(PDO $pdo, $force = false) {
    static $synced = false;
    if ($synced && !$force) {
        return;
    }
    if (!$force && !empty($_SESSION['_rev_schema_synced_v1'])) {
        $synced = true;
        return;
    }
    $synced = true;

    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver !== 'mysql') {
            return;
        }

        // 1. Đảm bảo vai trò Chủ sân (id = 4) tồn tại
        try {
            $pdo->exec("INSERT IGNORE INTO `vai_tro` (`id`, `ten_vai_tro`) VALUES (4, 'Chủ sân')");
        } catch (Throwable $e) {}

        // 2. Bổ sung khu_vuc, tinh_thanh, chu_san_id vào cum_san (không dùng AFTER dễ lỗi nếu thứ tự cột khác nhau)
        try {
            $cumCols = $pdo->query("SHOW COLUMNS FROM `cum_san`")->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($cumCols)) {
                if (!in_array('khu_vuc', $cumCols, true)) {
                    $pdo->exec("ALTER TABLE `cum_san` ADD COLUMN `khu_vuc` VARCHAR(100) DEFAULT NULL");
                }
                if (!in_array('tinh_thanh', $cumCols, true)) {
                    $pdo->exec("ALTER TABLE `cum_san` ADD COLUMN `tinh_thanh` VARCHAR(100) DEFAULT NULL");
                }
                if (!in_array('chu_san_id', $cumCols, true)) {
                    $pdo->exec("ALTER TABLE `cum_san` ADD COLUMN `chu_san_id` INT(11) DEFAULT NULL");
                }
            }
        } catch (Throwable $e) {
            if (function_exists('bongdaLogError')) {
                bongdaLogError('SQL_SCHEMA', 'cum_san schema sync notice: ' . $e->getMessage(), __FILE__, __LINE__);
            }
        }

        // 3. Bổ sung chu_san_id vào san_bong
        try {
            $sanCols = $pdo->query("SHOW COLUMNS FROM `san_bong`")->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($sanCols) && !in_array('chu_san_id', $sanCols, true)) {
                $pdo->exec("ALTER TABLE `san_bong` ADD COLUMN `chu_san_id` INT(11) DEFAULT NULL");
            }
        } catch (Throwable $e) {
            if (function_exists('bongdaLogError')) {
                bongdaLogError('SQL_SCHEMA', 'san_bong chu_san_id sync notice: ' . $e->getMessage(), __FILE__, __LINE__);
            }
        }

        // 4. Bổ sung tien_thue_san vào dat_san
        try {
            $dsCols = $pdo->query("SHOW COLUMNS FROM `dat_san`")->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($dsCols) && !in_array('tien_thue_san', $dsCols, true)) {
                $pdo->exec("ALTER TABLE `dat_san` ADD COLUMN `tien_thue_san` DECIMAL(12,2) DEFAULT NULL");
            }
        } catch (Throwable $e) {
            if (function_exists('bongdaLogError')) {
                bongdaLogError('SQL_SCHEMA', 'dat_san schema sync notice: ' . $e->getMessage(), __FILE__, __LINE__);
            }
        }

        // 5. Nâng cấp bảng thanh_toan cho hoa hồng 2% & hoàn tiền (thêm từng cột độc lập an toàn)
        try {
            $ttStmt = $pdo->query("SHOW COLUMNS FROM `thanh_toan`");
            $ttColInfo = [];
            while ($r = $ttStmt->fetch()) {
                $ttColInfo[$r['Field']] = $r;
            }
            if (!empty($ttColInfo)) {
                if (isset($ttColInfo['trang_thai_thanh_toan']['Type']) && strpos($ttColInfo['trang_thai_thanh_toan']['Type'], 'Đã hoàn tiền') === false) {
                    try {
                        $pdo->exec("ALTER TABLE `thanh_toan` MODIFY COLUMN `trang_thai_thanh_toan` ENUM('Chưa thanh toán','Đã đặt cọc','Đã thanh toán đủ','Đã hoàn tiền') NOT NULL DEFAULT 'Chưa thanh toán'");
                    } catch (Throwable $e) {}
                }
                $addCols = [
                    'tien_thue_san'           => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
                    'ty_le_hoa_hong'          => "DECIMAL(5,2) NOT NULL DEFAULT 2.00",
                    'so_tien_hoa_hong'        => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
                    'tien_chu_san_nhan'       => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
                    'hoa_hong_da_tinh'        => "TINYINT(1) NOT NULL DEFAULT 0",
                    'thoi_gian_tinh_hoa_hong' => "TIMESTAMP NULL DEFAULT NULL",
                    'trang_thai_hoan_tien'    => "ENUM('Không','Đã hoàn tiền') NOT NULL DEFAULT 'Không'",
                    'so_tien_hoan'            => "DECIMAL(12,2) NOT NULL DEFAULT 0.00",
                    'ngay_hoan_tien'          => "TIMESTAMP NULL DEFAULT NULL",
                    'ly_do_hoan_tien'         => "VARCHAR(255) DEFAULT NULL"
                ];
                foreach ($addCols as $colName => $colDef) {
                    if (!isset($ttColInfo[$colName])) {
                        try {
                            $pdo->exec("ALTER TABLE `thanh_toan` ADD COLUMN `{$colName}` {$colDef}");
                        } catch (Throwable $colErr) {
                            if (function_exists('bongdaLogError')) {
                                bongdaLogError('SQL_SCHEMA', "thanh_toan add {$colName}: " . $colErr->getMessage(), __FILE__, __LINE__);
                            }
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            if (function_exists('bongdaLogError')) {
                bongdaLogError('SQL_SCHEMA', 'thanh_toan schema sync notice: ' . $e->getMessage(), __FILE__, __LINE__);
            }
        }

        // 6. Tạo bảng lich_su_giao_dich nếu chưa có
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `lich_su_giao_dich` (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `dat_san_id` INT(11) NOT NULL,
                  `thanh_toan_id` INT(11) DEFAULT NULL,
                  `san_bong_id` INT(11) DEFAULT NULL,
                  `chu_san_id` INT(11) DEFAULT NULL,
                  `loai_giao_dich` ENUM('THANH_TOAN','HOAN_TIEN','HUY_DON','DIEU_CHINH') NOT NULL DEFAULT 'THANH_TOAN',
                  `tong_tien` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                  `tien_thue_san` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                  `ty_le_hoa_hong` DECIMAL(5,2) NOT NULL DEFAULT 2.00,
                  `so_tien_hoa_hong` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                  `tien_chu_san_nhan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                  `ghi_chu` VARCHAR(255) DEFAULT NULL,
                  `nguoi_thuc_hien_id` INT(11) DEFAULT NULL,
                  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_lsgd_dat_san` (`dat_san_id`),
                  KEY `idx_lsgd_chu_san` (`chu_san_id`),
                  KEY `idx_lsgd_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (Throwable $e) {
            if (function_exists('bongdaLogError')) {
                bongdaLogError('SQL_SCHEMA', 'lich_su_giao_dich sync notice: ' . $e->getMessage(), __FILE__, __LINE__);
            }
        }

        // 7. Đồng bộ hoa hồng cho các đơn đã thanh toán từ trước (chỉ chạy cho đơn chưa tính hoa hồng)
        backfillExistingPaidCommissions($pdo);

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_rev_schema_synced_v1'] = true;
        }
    } catch (Throwable $e) {
        if (function_exists('bongdaLogError')) {
            bongdaLogError('SQL_SCHEMA', 'Revenue/Commission schema sync error: ' . $e->getMessage(), __FILE__, __LINE__);
        }
    }
}

/**
 * Công thức tính hoa hồng 2% trên tiền thuê sân và tiền chủ sân thực nhận
 * Ví dụ: Tiền thuê sân 500.000 -> Hoa hồng 2% = 10.000, Chủ sân nhận = 490.000
 */
function calculateCommissionBreakdown($pitchFee, $grandTotal, $rate = WEBSITE_COMMISSION_RATE) {
    $grandTotal = max(0.0, round((float)$grandTotal, 2));
    $pitchFee   = max(0.0, round((float)$pitchFee, 2));
    $rate       = max(0.0, round((float)$rate, 2));

    if ($pitchFee <= 0 || $pitchFee > $grandTotal) {
        $pitchFee = $grandTotal;
    }

    $commission    = round($pitchFee * ($rate / 100.0), 2);
    $ownerReceives = round($grandTotal - $commission, 2);

    return [
        'tien_thue_san'     => $pitchFee,
        'tong_tien'         => $grandTotal,
        'ty_le_hoa_hong'    => $rate,
        'so_tien_hoa_hong'  => $commission,
        'tien_chu_san_nhan' => $ownerReceives
    ];
}

/**
 * Xác định tiền thuê sân của một đơn đặt sân (tách riêng dịch vụ nếu có)
 */
function resolveBookingPitchFee(PDO $pdo, array $bookingRow) {
    $grandTotal = (float)($bookingRow['tong_tien'] ?? $bookingRow['so_tien'] ?? 0);

    if (!empty($bookingRow['tien_thue_san']) && (float)$bookingRow['tien_thue_san'] > 0) {
        return min($grandTotal, (float)$bookingRow['tien_thue_san']);
    }

    // Thử tính lại từ giá sân & khung giờ
    if (!empty($bookingRow['gia_theo_gio']) && !empty($bookingRow['gio_bat_dau']) && !empty($bookingRow['gio_ket_thuc'])) {
        if (function_exists('calculatePitchPrice')) {
            $calc = calculatePitchPrice((float)$bookingRow['gia_theo_gio'], $bookingRow['gio_bat_dau'], $bookingRow['gio_ket_thuc']);
            if (!empty($calc['valid']) && $calc['total'] > 0 && $calc['total'] <= $grandTotal) {
                return (float)$calc['total'];
            }
        }
    }

    // Hoặc trừ tiền dịch vụ trong chi_tiet_dich_vu nếu có
    if (!empty($bookingRow['id'])) {
        try {
            $svcStmt = $pdo->prepare("SELECT COALESCE(SUM(don_gia * so_luong), 0) FROM chi_tiet_dich_vu WHERE dat_san_id = ?");
            $svcStmt->execute([(int)$bookingRow['id']]);
            $svcSum = (float)$svcStmt->fetchColumn();
            if ($svcSum > 0 && $grandTotal > $svcSum) {
                return round($grandTotal - $svcSum, 2);
            }
        } catch (Throwable $e) {}
    }

    return $grandTotal;
}

/**
 * Đồng bộ trạng thái thanh toán, tự động tính hoa hồng 2% (idempotent 1 lần/đơn)
 * và xử lý điều chỉnh hoàn tiền / hủy đơn trong Transaction
 */
function syncBookingPaymentAndCommission(PDO $pdo, $bookingId, array $options = []) {
    $bookingId   = (int)$bookingId;
    $actorId     = isset($options['actor_id']) ? (int)$options['actor_id'] : null;
    $rawReason   = trim((string)($options['reason'] ?? ''));
    $reason      = function_exists('safeSubstr') ? safeSubstr($rawReason, 0, 250) : substr($rawReason, 0, 250);
    $forceRefund = !empty($options['force_refund']);
    $nowStr      = $options['now'] ?? date('Y-m-d H:i:s');

    if ($bookingId <= 0) {
        return ['success' => false, 'action' => 'INVALID_ID', 'message' => 'Mã đơn không hợp lệ.'];
    }

    $startedTx = false;
    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
        $startedTx = true;
    }

    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $lockSuffix = ($driver === 'mysql') ? ' FOR UPDATE' : '';

        // 1. Khóa dòng đơn đặt sân trực tiếp (tránh dùng FOR UPDATE kèm LEFT JOIN gây lỗi trên một số bản MySQL/MariaDB)
        $bStmt = $pdo->prepare("SELECT * FROM dat_san WHERE id = ? LIMIT 1" . $lockSuffix);
        $bStmt->execute([$bookingId]);
        $booking = $bStmt->fetch();

        if (!$booking) {
            if ($startedTx && $pdo->inTransaction()) $pdo->rollBack();
            return ['success' => false, 'action' => 'NOT_FOUND', 'message' => 'Không tìm thấy đơn đặt sân.'];
        }

        // Lấy thêm thông tin giá sân & chủ sân (không cần FOR UPDATE)
        $booking['gia_theo_gio'] = 0;
        $booking['ten_san']      = '';
        $booking['owner_id']     = null;
        try {
            $pInfoStmt = $pdo->prepare("
                SELECT s.gia_theo_gio, s.ten_san, COALESCE(s.chu_san_id, c.chu_san_id) AS owner_id
                FROM san_bong s
                LEFT JOIN cum_san c ON s.cum_san_id = c.id
                WHERE s.id = ?
                LIMIT 1
            ");
            $pInfoStmt->execute([(int)$booking['san_bong_id']]);
            $pInfo = $pInfoStmt->fetch();
            if ($pInfo) {
                $booking['gia_theo_gio'] = $pInfo['gia_theo_gio'] ?? 0;
                $booking['ten_san']      = $pInfo['ten_san'] ?? '';
                $booking['owner_id']     = $pInfo['owner_id'] ?? null;
            }
        } catch (Throwable $pInfoErr) {
            try {
                $pFallback = $pdo->prepare("SELECT gia_theo_gio, ten_san FROM san_bong WHERE id = ? LIMIT 1");
                $pFallback->execute([(int)$booking['san_bong_id']]);
                $pInfo = $pFallback->fetch();
                if ($pInfo) {
                    $booking['gia_theo_gio'] = $pInfo['gia_theo_gio'] ?? 0;
                    $booking['ten_san']      = $pInfo['ten_san'] ?? '';
                }
            } catch (Throwable $e2) {}
        }

        // 2. Lấy hoặc tạo bản ghi thanh_toan cho đơn
        $pStmt = $pdo->prepare("SELECT * FROM thanh_toan WHERE dat_san_id = ? LIMIT 1" . $lockSuffix);
        $pStmt->execute([$bookingId]);
        $payment = $pStmt->fetch();

        $pitchFee = resolveBookingPitchFee($pdo, $booking);
        $grandTotal = (float)$booking['tong_tien'];
        $ownerId = !empty($booking['owner_id']) ? (int)$booking['owner_id'] : null;
        $sanBongId = (int)$booking['san_bong_id'];

        if (!$payment) {
            $insPay = $pdo->prepare("
                INSERT INTO thanh_toan (dat_san_id, phuong_thuc_thanh_toan, so_tien, tien_thue_san, ty_le_hoa_hong, so_tien_hoa_hong, tien_chu_san_nhan, hoa_hong_da_tinh, trang_thai_thanh_toan, trang_thai_hoan_tien)
                VALUES (?, 'Tiền mặt', ?, ?, ?, 0.00, 0.00, 0, 'Chưa thanh toán', 'Không')
            ");
            $insPay->execute([$bookingId, $grandTotal, $pitchFee, WEBSITE_COMMISSION_RATE]);
            $pStmt->execute([$bookingId]);
            $payment = $pStmt->fetch();
        }

        $payId          = (int)$payment['id'];
        $payStatus      = (string)$payment['trang_thai_thanh_toan'];
        $refundStatus   = (string)($payment['trang_thai_hoan_tien'] ?? 'Không');
        $alreadyCalc    = ((int)($payment['hoa_hong_da_tinh'] ?? 0) === 1);
        $bookingStatus  = (string)$booking['trang_thai_dat'];
        $payAmount      = (float)$payment['so_tien'] > 0 ? (float)$payment['so_tien'] : $grandTotal;
        $rate           = (float)($payment['ty_le_hoa_hong'] ?? WEBSITE_COMMISSION_RATE);
        if ($rate <= 0) $rate = WEBSITE_COMMISSION_RATE;

        // Xác định trạng thái đủ điều kiện ghi nhận doanh thu & hoa hồng 2%
        $isCancelledOrRefunded = ($bookingStatus === 'Đã hủy' || $payStatus === 'Đã hoàn tiền' || $refundStatus === 'Đã hoàn tiền' || $forceRefund);
        $isEligibleForCommission = (!$isCancelledOrRefunded && $payStatus === 'Đã thanh toán đủ');

        // TRƯỜNG HỢP A: Chưa tính hoa hồng & nay đủ điều kiện thanh toán thành công -> TÍNH HOA HỒNG 1 LẦN DUY NHẤT
        if ($isEligibleForCommission && !$alreadyCalc) {
            $calc = calculateCommissionBreakdown($pitchFee, $payAmount, $rate);
            $effectivePayTime = !empty($options['preserve_pay_time']) && !empty($payment['ngay_thanh_toan'])
                ? $payment['ngay_thanh_toan']
                : $nowStr;

            $upd = $pdo->prepare("
                UPDATE thanh_toan
                SET tien_thue_san = ?,
                    ty_le_hoa_hong = ?,
                    so_tien_hoa_hong = ?,
                    tien_chu_san_nhan = ?,
                    hoa_hong_da_tinh = 1,
                    thoi_gian_tinh_hoa_hong = ?,
                    trang_thai_hoan_tien = 'Không',
                    so_tien_hoan = 0.00,
                    ngay_hoan_tien = NULL,
                    ly_do_hoan_tien = NULL,
                    ngay_thanh_toan = ?
                WHERE id = ?
            ");
            $upd->execute([
                $calc['tien_thue_san'],
                $calc['ty_le_hoa_hong'],
                $calc['so_tien_hoa_hong'],
                $calc['tien_chu_san_nhan'],
                $effectivePayTime,
                $effectivePayTime,
                $payId
            ]);

            // Lưu tiền thuê sân về dat_san nếu chưa có
            try {
                $pdo->prepare("UPDATE dat_san SET tien_thue_san = ? WHERE id = ? AND (tien_thue_san IS NULL OR tien_thue_san = 0)")
                    ->execute([$calc['tien_thue_san'], $bookingId]);
            } catch (Throwable $e) {}

            // Ghi lịch sử giao dịch đối soát
            $logNote = $reason !== '' ? $reason : "Ghi nhận thanh toán thành công & tự động tính hoa hồng {$calc['ty_le_hoa_hong']}% cho đơn #BD16H{$bookingId}";
            $pdo->prepare("
                INSERT INTO lich_su_giao_dich
                (dat_san_id, thanh_toan_id, san_bong_id, chu_san_id, loai_giao_dich, tong_tien, tien_thue_san, ty_le_hoa_hong, so_tien_hoa_hong, tien_chu_san_nhan, ghi_chu, nguoi_thuc_hien_id, created_at)
                VALUES (?, ?, ?, ?, 'THANH_TOAN', ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $bookingId,
                $payId,
                $sanBongId,
                $ownerId,
                $calc['tong_tien'],
                $calc['tien_thue_san'],
                $calc['ty_le_hoa_hong'],
                $calc['so_tien_hoa_hong'],
                $calc['tien_chu_san_nhan'],
                $logNote,
                $actorId,
                $effectivePayTime
            ]);

            if ($startedTx) $pdo->commit();
            return [
                'success' => true,
                'action'  => 'COMMISSION_RECORDED',
                'data'    => $calc
            ];
        }

        // TRƯỜNG HỢP B: Đã tính hoa hồng rồi & vẫn là đơn thanh toán hợp lệ -> KHÔNG TÍNH TRÙNG
        if ($isEligibleForCommission && $alreadyCalc) {
            if ($startedTx) $pdo->commit();
            return [
                'success' => true,
                'action'  => 'ALREADY_CALCULATED',
                'data'    => [
                    'tien_thue_san'     => (float)$payment['tien_thue_san'],
                    'tong_tien'         => (float)$payment['so_tien'],
                    'ty_le_hoa_hong'    => (float)$payment['ty_le_hoa_hong'],
                    'so_tien_hoa_hong'  => (float)$payment['so_tien_hoa_hong'],
                    'tien_chu_san_nhan' => (float)$payment['tien_chu_san_nhan']
                ]
            ];
        }

        // TRƯỜNG HỢP C: Đã tính hoa hồng trước đó, nhưng nay bị HỦY ĐƠN / HOÀN TIỀN / ĐỔI VỀ CHƯA THANH TOÁN -> ĐIỀU CHỈNH GIẢM
        if (!$isEligibleForCommission && $alreadyCalc) {
            $prevTotal   = (float)$payment['so_tien'];
            $prevPitch   = (float)$payment['tien_thue_san'];
            $prevComm    = (float)$payment['so_tien_hoa_hong'];
            $prevOwner   = (float)$payment['tien_chu_san_nhan'];

            if ($isCancelledOrRefunded) {
                $newPayStatus    = 'Đã hoàn tiền';
                $newRefundStatus = 'Đã hoàn tiền';
                $refundAmt       = $prevTotal;
                $refundTime      = $nowStr;
                $refundReason    = $reason !== '' ? $reason : ($bookingStatus === 'Đã hủy' ? 'Hoàn tiền do hủy đơn đặt sân đã thanh toán' : 'Admin xác nhận hoàn tiền đơn đặt sân');
                $logType         = $bookingStatus === 'Đã hủy' ? 'HUY_DON' : 'HOAN_TIEN';
            } else {
                // Chuyển về Chưa thanh toán hoặc Đã đặt cọc
                $newPayStatus    = $payStatus;
                $newRefundStatus = 'Không';
                $refundAmt       = 0.00;
                $refundTime      = null;
                $refundReason    = null;
                $logType         = 'DIEU_CHINH';
                $refundReasonLog = $reason !== '' ? $reason : "Điều chỉnh giảm hoa hồng do cập nhật trạng thái thanh toán về '{$payStatus}'";
            }

            $updRev = $pdo->prepare("
                UPDATE thanh_toan
                SET trang_thai_thanh_toan = ?,
                    trang_thai_hoan_tien = ?,
                    so_tien_hoan = ?,
                    ngay_hoan_tien = ?,
                    ly_do_hoan_tien = ?,
                    so_tien_hoa_hong = 0.00,
                    tien_chu_san_nhan = 0.00,
                    hoa_hong_da_tinh = 0
                WHERE id = ?
            ");
            $updRev->execute([
                $newPayStatus,
                $newRefundStatus,
                $refundAmt,
                $refundTime,
                $refundReason,
                $payId
            ]);

            $pdo->prepare("
                INSERT INTO lich_su_giao_dich
                (dat_san_id, thanh_toan_id, san_bong_id, chu_san_id, loai_giao_dich, tong_tien, tien_thue_san, ty_le_hoa_hong, so_tien_hoa_hong, tien_chu_san_nhan, ghi_chu, nguoi_thuc_hien_id, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $bookingId,
                $payId,
                $sanBongId,
                $ownerId,
                $logType,
                -$prevTotal,
                -$prevPitch,
                $rate,
                -$prevComm,
                -$prevOwner,
                $refundReason ?? ($refundReasonLog ?? 'Điều chỉnh hoàn tiền & giảm hoa hồng'),
                $actorId,
                $nowStr
            ]);

            if ($startedTx) $pdo->commit();
            return [
                'success' => true,
                'action'  => 'COMMISSION_REVERSED',
                'reversed' => [
                    'tong_tien'         => $prevTotal,
                    'so_tien_hoa_hong'  => $prevComm,
                    'tien_chu_san_nhan' => $prevOwner
                ]
            ];
        }

        // TRƯỜNG HỢP D: Chưa tính hoa hồng & chưa đủ điều kiện thanh toán (hoặc force_refund đơn chưa tính)
        if ($forceRefund) {
            $pdo->prepare("
                UPDATE thanh_toan
                SET trang_thai_thanh_toan = 'Đã hoàn tiền',
                    trang_thai_hoan_tien = 'Đã hoàn tiền',
                    so_tien_hoan = so_tien,
                    ngay_hoan_tien = ?,
                    ly_do_hoan_tien = ?,
                    so_tien_hoa_hong = 0.00,
                    tien_chu_san_nhan = 0.00,
                    hoa_hong_da_tinh = 0
                WHERE id = ?
            ")->execute([$nowStr, $reason !== '' ? $reason : 'Đã hoàn tiền', $payId]);
        } else {
            $pdo->prepare("
                UPDATE thanh_toan
                SET tien_thue_san = CASE WHEN tien_thue_san <= 0 THEN ? ELSE tien_thue_san END,
                    so_tien_hoa_hong = 0.00,
                    tien_chu_san_nhan = 0.00,
                    hoa_hong_da_tinh = 0
                WHERE id = ?
            ")->execute([$pitchFee, $payId]);
        }

        if ($startedTx) $pdo->commit();
        return ['success' => true, 'action' => 'NO_COMMISSION'];
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'action' => 'ERROR', 'message' => $e->getMessage()];
    }
}

/**
 * Tự động đồng bộ hoa hồng 2% cho các đơn đã thanh toán đủ có từ trước trong Database
 */
function backfillExistingPaidCommissions(PDO $pdo) {
    try {
        $rows = $pdo->query("
            SELECT t.dat_san_id
            FROM thanh_toan t
            JOIN dat_san d ON t.dat_san_id = d.id
            WHERE t.trang_thai_thanh_toan = 'Đã thanh toán đủ'
              AND (t.hoa_hong_da_tinh IS NULL OR t.hoa_hong_da_tinh = 0)
              AND (t.trang_thai_hoan_tien IS NULL OR t.trang_thai_hoan_tien != 'Đã hoàn tiền')
              AND d.trang_thai_dat != 'Đã hủy'
        ")->fetchAll(PDO::FETCH_COLUMN);

        foreach ($rows as $bId) {
            syncBookingPaymentAndCommission($pdo, (int)$bId, [
                'reason'            => 'Đồng bộ hoa hồng 2% cho đơn thanh toán hiện có trong CSDL',
                'preserve_pay_time' => true
            ]);
        }
    } catch (Throwable $e) {
        error_log('Backfill commissions notice: ' . $e->getMessage());
    }
}

/**
 * Lấy danh sách ID sân bóng thuộc quyền quản lý của một Chủ sân
 */
function getOwnerPitchIds(PDO $pdo, $ownerId) {
    $ownerId = (int)$ownerId;
    if ($ownerId <= 0) return [];
    try {
        $stmt = $pdo->prepare("
            SELECT s.id
            FROM san_bong s
            LEFT JOIN cum_san c ON s.cum_san_id = c.id
            WHERE s.chu_san_id = ? OR c.chu_san_id = ?
            ORDER BY s.id ASC
        ");
        $stmt->execute([$ownerId, $ownerId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Thống kê KPI doanh thu & hoa hồng 2% từ dữ liệu thực tế trong Database
 * Nếu $ownerId != null: chỉ tính riêng cho các sân thuộc chủ sân đó
 */
function getRevenueKpiStats(PDO $pdo, $ownerId = null, $referenceDate = null) {
    $refTs      = $referenceDate ? strtotime($referenceDate) : time();
    $todayDate  = date('Y-m-d', $refTs);
    $todayStart = $todayDate . ' 00:00:00';
    $todayEnd   = $todayDate . ' 23:59:59';

    // Tuần này: Thứ 2 -> Chủ Nhật
    $dow        = (int)date('N', $refTs); // 1 (Mon) .. 7 (Sun)
    $weekStart  = date('Y-m-d 00:00:00', strtotime('-' . ($dow - 1) . ' days', $refTs));
    $weekEnd    = date('Y-m-d 23:59:59', strtotime('+' . (7 - $dow) . ' days', $refTs));

    $monthStart = date('Y-m-01 00:00:00', $refTs);
    $monthEnd   = date('Y-m-t 23:59:59', $refTs);

    $yearStart  = date('Y-01-01 00:00:00', $refTs);
    $yearEnd    = date('Y-12-31 23:59:59', $refTs);

    $ownerFilterSql = '';
    $baseParams = [];
    if ($ownerId !== null) {
        $ownerFilterSql = ' AND (s.chu_san_id = :owner_id1 OR c.chu_san_id = :owner_id2)';
        $baseParams[':owner_id1'] = (int)$ownerId;
        $baseParams[':owner_id2'] = (int)$ownerId;
    }

    $stats = [
        'total_revenue'     => 0.0,
        'today_revenue'     => 0.0,
        'week_revenue'      => 0.0,
        'month_revenue'     => 0.0,
        'year_revenue'      => 0.0,
        'successful_orders' => 0,
        'total_commission'  => 0.0,
        'total_owner_net'   => 0.0,
        'pending_amount'    => 0.0,
        'deposit_amount'    => 0.0,
        'refunded_amount'   => 0.0
    ];

    // Lấy toàn bộ bản ghi thanh_toan hợp lệ thuộc phạm vi để tính chuẩn xác mọi mốc thời gian
    $rows = [];
    try {
        $sql = "
            SELECT t.so_tien, t.so_tien_hoa_hong, t.tien_chu_san_nhan, t.trang_thai_thanh_toan,
                   t.trang_thai_hoan_tien, t.so_tien_hoan, t.hoa_hong_da_tinh,
                   COALESCE(t.thoi_gian_tinh_hoa_hong, t.ngay_thanh_toan) AS tx_time,
                   d.trang_thai_dat, d.ngay_dat
            FROM thanh_toan t
            JOIN dat_san d ON t.dat_san_id = d.id
            LEFT JOIN san_bong s ON d.san_bong_id = s.id
            LEFT JOIN cum_san c ON s.cum_san_id = c.id
            WHERE 1=1 {$ownerFilterSql}
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($baseParams);
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        // Fallback an toàn nếu bảng thanh_toan trên hosting chưa có đủ các cột hoa hồng mới
        if (function_exists('bongdaLogError')) {
            bongdaLogError('SQL_FALLBACK', 'getRevenueKpiStats fallback: ' . $e->getMessage(), __FILE__, __LINE__);
        }
        if ($ownerId === null) {
            $fallbackSql = "
                SELECT t.so_tien, 0 AS so_tien_hoa_hong, 0 AS tien_chu_san_nhan, t.trang_thai_thanh_toan,
                       'Không' AS trang_thai_hoan_tien, 0 AS so_tien_hoan, 0 AS hoa_hong_da_tinh,
                       t.ngay_thanh_toan AS tx_time,
                       d.trang_thai_dat, d.ngay_dat
                FROM thanh_toan t
                JOIN dat_san d ON t.dat_san_id = d.id
            ";
            $rows = $pdo->query($fallbackSql)->fetchAll();
        }
    }

    foreach ($rows as $row) {
        $payStatus    = $row['trang_thai_thanh_toan'] ?? '';
        $refundStatus = $row['trang_thai_hoan_tien'] ?? 'Không';
        $bookStatus   = $row['trang_thai_dat'] ?? '';
        $amount       = (float)($row['so_tien'] ?? 0);

        if ($payStatus === 'Đã hoàn tiền' || $refundStatus === 'Đã hoàn tiền') {
            $stats['refunded_amount'] += (float)($row['so_tien_hoan'] > 0 ? $row['so_tien_hoan'] : $amount);
            continue;
        }

        if ($bookStatus === 'Đã hủy') {
            continue;
        }

        if ($payStatus === 'Chưa thanh toán') {
            $stats['pending_amount'] += $amount;
            continue;
        }

        if ($payStatus === 'Đã đặt cọc') {
            $stats['deposit_amount'] += $amount;
            continue;
        }

        if ($payStatus === 'Đã thanh toán đủ') {
            $comm     = (float)($row['so_tien_hoa_hong'] ?? 0);
            $ownerNet = (float)($row['tien_chu_san_nhan'] ?? 0);
            if ($ownerNet <= 0 && $amount > 0 && (int)($row['hoa_hong_da_tinh'] ?? 0) === 0) {
                $comm     = round($amount * (WEBSITE_COMMISSION_RATE / 100.0), 2);
                $ownerNet = round($amount - $comm, 2);
            }

            $stats['total_revenue']     += $amount;
            $stats['total_commission']  += $comm;
            $stats['total_owner_net']   += $ownerNet;
            $stats['successful_orders'] += 1;

            $txTime = !empty($row['tx_time']) ? $row['tx_time'] : ($row['ngay_dat'] . ' 00:00:00');
            if ($txTime >= $todayStart && $txTime <= $todayEnd) {
                $stats['today_revenue'] += $amount;
            }
            if ($txTime >= $weekStart && $txTime <= $weekEnd) {
                $stats['week_revenue'] += $amount;
            }
            if ($txTime >= $monthStart && $txTime <= $monthEnd) {
                $stats['month_revenue'] += $amount;
            }
            if ($txTime >= $yearStart && $txTime <= $yearEnd) {
                $stats['year_revenue'] += $amount;
            }
        }
    }

    return $stats;
}

/**
 * Lấy chuỗi dữ liệu biểu đồ doanh thu & hoa hồng 2% theo Ngày / Tuần / Tháng / Năm
 * 100% từ dữ liệu thực tế trong Database
 */
function getRevenueChartSeries(PDO $pdo, $period = 'day', $ownerId = null, array $filters = []) {
    $validPeriods = ['day', 'week', 'month', 'year'];
    if (!in_array($period, $validPeriods, true)) {
        $period = 'day';
    }

    $refTs       = !empty($filters['reference_date']) ? strtotime($filters['reference_date']) : time();
    $selectedYear = !empty($filters['year']) ? (int)$filters['year'] : (int)date('Y', $refTs);

    $buckets = []; // key => ['label', 'revenue', 'commission', 'owner_net', 'orders']
    $rangeStart = '';
    $rangeEnd   = '';

    if ($period === 'day') {
        // 14 ngày gần nhất tính đến ngày tham chiếu
        for ($i = 13; $i >= 0; $i--) {
            $ts  = strtotime("-{$i} days", $refTs);
            $key = date('Y-m-d', $ts);
            $buckets[$key] = [
                'label'      => date('d/m', $ts),
                'revenue'    => 0.0,
                'commission' => 0.0,
                'owner_net'  => 0.0,
                'orders'     => 0
            ];
        }
        $keys       = array_keys($buckets);
        $rangeStart = $keys[0] . ' 00:00:00';
        $rangeEnd   = end($keys) . ' 23:59:59';
    } elseif ($period === 'week') {
        // 8 tuần gần nhất (Thứ 2 -> Chủ Nhật)
        $dow = (int)date('N', $refTs);
        $currentMonTs = strtotime('-' . ($dow - 1) . ' days', strtotime(date('Y-m-d', $refTs)));
        for ($w = 7; $w >= 0; $w--) {
            $monTs = strtotime("-{$w} weeks", $currentMonTs);
            $sunTs = strtotime('+6 days', $monTs);
            $key   = date('o-W', $monTs);
            $buckets[$key] = [
                'label'      => 'Tuần ' . date('d/m', $monTs) . '-' . date('d/m', $sunTs),
                'revenue'    => 0.0,
                'commission' => 0.0,
                'owner_net'  => 0.0,
                'orders'     => 0
            ];
        }
        $rangeStart = date('Y-m-d 00:00:00', strtotime('-7 weeks', $currentMonTs));
        $rangeEnd   = date('Y-m-d 23:59:59', strtotime('+6 days', $currentMonTs));
    } elseif ($period === 'month') {
        // 12 tháng của năm chọn
        for ($m = 1; $m <= 12; $m++) {
            $key = sprintf('%04d-%02d', $selectedYear, $m);
            $buckets[$key] = [
                'label'      => 'Tháng ' . $m,
                'revenue'    => 0.0,
                'commission' => 0.0,
                'owner_net'  => 0.0,
                'orders'     => 0
            ];
        }
        $rangeStart = sprintf('%04d-01-01 00:00:00', $selectedYear);
        $rangeEnd   = sprintf('%04d-12-31 23:59:59', $selectedYear);
    } else {
        // 5 năm gần nhất
        $endYear = (int)date('Y', $refTs);
        for ($y = $endYear - 4; $y <= $endYear; $y++) {
            $key = (string)$y;
            $buckets[$key] = [
                'label'      => 'Năm ' . $y,
                'revenue'    => 0.0,
                'commission' => 0.0,
                'owner_net'  => 0.0,
                'orders'     => 0
            ];
        }
        $rangeStart = sprintf('%04d-01-01 00:00:00', $endYear - 4);
        $rangeEnd   = sprintf('%04d-12-31 23:59:59', $endYear);
    }

    $ownerSql = '';
    $params = [':r_start' => $rangeStart, ':r_end' => $rangeEnd];
    if ($ownerId !== null) {
        $ownerSql = ' AND (s.chu_san_id = :owner_id1 OR c.chu_san_id = :owner_id2)';
        $params[':owner_id1'] = (int)$ownerId;
        $params[':owner_id2'] = (int)$ownerId;
    }

    $rows = [];
    try {
        $sql = "
            SELECT t.so_tien, t.so_tien_hoa_hong, t.tien_chu_san_nhan, t.hoa_hong_da_tinh,
                   COALESCE(t.thoi_gian_tinh_hoa_hong, t.ngay_thanh_toan) AS tx_time
            FROM thanh_toan t
            JOIN dat_san d ON t.dat_san_id = d.id
            LEFT JOIN san_bong s ON d.san_bong_id = s.id
            LEFT JOIN cum_san c ON s.cum_san_id = c.id
            WHERE t.trang_thai_thanh_toan = 'Đã thanh toán đủ'
              AND (t.trang_thai_hoan_tien IS NULL OR t.trang_thai_hoan_tien != 'Đã hoàn tiền')
              AND d.trang_thai_dat != 'Đã hủy'
              AND COALESCE(t.thoi_gian_tinh_hoa_hong, t.ngay_thanh_toan) BETWEEN :r_start AND :r_end
              {$ownerSql}
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        if (function_exists('bongdaLogError')) {
            bongdaLogError('SQL_FALLBACK', 'getRevenueChartSeries fallback: ' . $e->getMessage(), __FILE__, __LINE__);
        }
        if ($ownerId === null) {
            $fbSql = "
                SELECT t.so_tien, 0 AS so_tien_hoa_hong, 0 AS tien_chu_san_nhan, 0 AS hoa_hong_da_tinh,
                       t.ngay_thanh_toan AS tx_time
                FROM thanh_toan t
                JOIN dat_san d ON t.dat_san_id = d.id
                WHERE t.trang_thai_thanh_toan = 'Đã thanh toán đủ'
                  AND d.trang_thai_dat != 'Đã hủy'
                  AND t.ngay_thanh_toan BETWEEN :r_start AND :r_end
            ";
            $fbStmt = $pdo->prepare($fbSql);
            $fbStmt->execute([':r_start' => $rangeStart, ':r_end' => $rangeEnd]);
            $rows = $fbStmt->fetchAll();
        }
    }

    $periodSummary = ['revenue' => 0.0, 'commission' => 0.0, 'owner_net' => 0.0, 'orders' => 0];

    foreach ($rows as $row) {
        $ts = strtotime($row['tx_time']);
        if (!$ts) continue;

        if ($period === 'day') {
            $key = date('Y-m-d', $ts);
        } elseif ($period === 'week') {
            $key = date('o-W', $ts);
        } elseif ($period === 'month') {
            $key = date('Y-m', $ts);
        } else {
            $key = date('Y', $ts);
        }

        if (!isset($buckets[$key])) continue;

        $amt  = (float)$row['so_tien'];
        $comm = (float)$row['so_tien_hoa_hong'];
        $net  = (float)$row['tien_chu_san_nhan'];
        if ($net <= 0 && $amt > 0 && (int)($row['hoa_hong_da_tinh'] ?? 0) === 0) {
            $comm = round($amt * (WEBSITE_COMMISSION_RATE / 100.0), 2);
            $net  = round($amt - $comm, 2);
        }

        $buckets[$key]['revenue']    += $amt;
        $buckets[$key]['commission'] += $comm;
        $buckets[$key]['owner_net']  += $net;
        $buckets[$key]['orders']     += 1;

        $periodSummary['revenue']    += $amt;
        $periodSummary['commission'] += $comm;
        $periodSummary['owner_net']  += $net;
        $periodSummary['orders']     += 1;
    }

    $labels = [];
    $revenue = [];
    $commission = [];
    $ownerNet = [];
    $orders = [];

    foreach ($buckets as $b) {
        $labels[]     = $b['label'];
        $revenue[]    = round($b['revenue'], 2);
        $commission[] = round($b['commission'], 2);
        $ownerNet[]   = round($b['owner_net'], 2);
        $orders[]     = $b['orders'];
    }

    return [
        'period'     => $period,
        'year'       => $selectedYear,
        'labels'     => $labels,
        'revenue'    => $revenue,
        'commission' => $commission,
        'owner_net'  => $ownerNet,
        'orders'     => $orders,
        'summary'    => $periodSummary
    ];
}
