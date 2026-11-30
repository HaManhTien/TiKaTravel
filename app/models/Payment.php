<?php

class Payment
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM payments WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findByTxCode(string $txCode): ?array
    {
        $s = $this->db->prepare('SELECT * FROM payments WHERE transaction_code = ? ORDER BY id DESC LIMIT 1');
        $s->execute([$txCode]);
        return $s->fetch() ?: null;
    }

    public function findByPayosOrderCode(string $orderCode): ?array
    {
        $clean = preg_replace('/\D+/', '', $orderCode);
        if ($clean === '') {
            return null;
        }
        $txCode = 'PAYOS' . $clean;
        $s = $this->db->prepare(
            'SELECT * FROM payments WHERE method = "payos" AND (transaction_code = ? OR gateway_ref = ?) ORDER BY id DESC LIMIT 1'
        );
        $s->execute([$txCode, $clean]);
        return $s->fetch() ?: null;
    }

    /**
     * Khởi tạo phiên thanh toán payOS thực tế với orderCode nguyên dương duy nhất.
     */
    public function initiatePayOS(int $bookingId, int $userId): array
    {
        $this->db->beginTransaction();
        try {
            $bStmt = $this->db->prepare(
                'SELECT b.*, t.name AS tour_name, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
                 FROM bookings b
                 JOIN tours t ON t.id = b.tour_id
                 JOIN users u ON u.id = b.user_id
                 WHERE b.id = ? AND b.user_id = ?
                 FOR UPDATE'
            );
            $bStmt->execute([$bookingId, $userId]);
            $booking = $bStmt->fetch();

            if (!$booking) {
                throw new RuntimeException('Không tìm thấy đơn đặt tour.');
            }
            if ($booking['status'] === 'cancelled') {
                throw new RuntimeException('Đơn đặt tour đã bị hủy, không thể thanh toán.');
            }
            if ($booking['payment_status'] === 'paid') {
                throw new RuntimeException('Đơn đặt tour này đã được thanh toán.');
            }

            // Mã orderCode nguyên dương duy nhất cho payOS (11 chữ số, an toàn trong int64 & JS Number)
            $orderCode = (int)(substr((string)time(), -6) . str_pad((string)($bookingId % 1000), 3, '0', STR_PAD_LEFT) . random_int(10, 99));
            $txCode = 'PAYOS' . $orderCode;

            $ins = $this->db->prepare(
                'INSERT INTO payments(booking_id, user_id, amount, method, transaction_code, gateway_ref, status, note)
                 VALUES(?, ?, ?, "payos", ?, ?, "processing", ?)'
            );
            $ins->execute([
                $bookingId,
                $userId,
                $booking['total_amount'],
                $txCode,
                (string)$orderCode,
                'Đang chờ thanh toán qua cổng payOS (OrderCode #' . $orderCode . ')',
            ]);
            $paymentId = (int)$this->db->lastInsertId();

            $this->db->prepare('UPDATE bookings SET payment_method = "payos" WHERE id = ?')
                ->execute([$bookingId]);

            $this->db->commit();
            return [
                'payment_id' => $paymentId,
                'order_code' => $orderCode,
                'transaction_code' => $txCode,
                'booking' => $booking,
            ];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Đánh dấu thanh toán payOS thành công (idempotent — dùng chung cho returnUrl, webhook & nút đồng bộ).
     */
    public function markPayOSPaid(string $orderCode, string $bankRef = '', string $note = ''): ?array
    {
        $clean = preg_replace('/\D+/', '', $orderCode);
        if ($clean === '') {
            return null;
        }
        $txCode = 'PAYOS' . $clean;

        $this->db->beginTransaction();
        try {
            $pStmt = $this->db->prepare(
                'SELECT * FROM payments WHERE method = "payos" AND (transaction_code = ? OR gateway_ref = ?) ORDER BY id DESC LIMIT 1 FOR UPDATE'
            );
            $pStmt->execute([$txCode, $clean]);
            $payment = $pStmt->fetch();

            if (!$payment) {
                $this->db->commit();
                return null;
            }

            $bookingId = (int)$payment['booking_id'];
            if ($payment['status'] === 'paid') {
                $this->db->commit();
                return ['booking_id' => $bookingId, 'status' => 'paid', 'transaction_code' => $payment['transaction_code']];
            }

            $ref = $bankRef !== '' ? ('PAYOS-' . $clean . '-' . $bankRef) : ('PAYOS-' . $clean);
            $msg = $note !== '' ? $note : 'Thanh toán tự động qua cổng payOS thành công';

            $this->db->prepare(
                'UPDATE payments SET status = "paid", gateway_ref = ?, paid_at = NOW(), note = ? WHERE id = ?'
            )->execute([$ref, $msg, (int)$payment['id']]);

            $this->db->prepare(
                'UPDATE bookings SET payment_method = "payos", payment_status = "paid", status = IF(status = "pending", "confirmed", status) WHERE id = ?'
            )->execute([$bookingId]);

            $this->db->commit();
            return [
                'booking_id' => $bookingId,
                'status' => 'paid',
                'transaction_code' => $payment['transaction_code'],
                'gateway_ref' => $ref,
            ];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Đánh dấu giao dịch payOS đã hủy / thất bại (không bao giờ ghi đè giao dịch đã paid).
     */
    public function markPayOSFailedOrCancelled(string $orderCode, string $status = 'cancelled', string $reason = ''): ?array
    {
        $clean = preg_replace('/\D+/', '', $orderCode);
        if ($clean === '') {
            return null;
        }
        $txCode = 'PAYOS' . $clean;
        $targetStatus = in_array($status, ['cancelled', 'failed'], true) ? $status : 'cancelled';

        $this->db->beginTransaction();
        try {
            $pStmt = $this->db->prepare(
                'SELECT * FROM payments WHERE method = "payos" AND (transaction_code = ? OR gateway_ref = ?) ORDER BY id DESC LIMIT 1 FOR UPDATE'
            );
            $pStmt->execute([$txCode, $clean]);
            $payment = $pStmt->fetch();

            if (!$payment) {
                $this->db->commit();
                return null;
            }
            if ($payment['status'] === 'paid') {
                $this->db->commit();
                return ['booking_id' => (int)$payment['booking_id'], 'status' => 'paid', 'transaction_code' => $payment['transaction_code']];
            }

            $msg = $reason !== '' ? $reason : 'Khách hàng đã hủy thanh toán tại cổng payOS';
            $this->db->prepare('UPDATE payments SET status = ?, note = ? WHERE id = ?')
                ->execute([$targetStatus, $msg, (int)$payment['id']]);

            $this->db->commit();
            return [
                'booking_id' => (int)$payment['booking_id'],
                'status' => $targetStatus,
                'transaction_code' => $payment['transaction_code'],
            ];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findByBooking(int $bookingId): ?array
    {
        $s = $this->db->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY id DESC LIMIT 1');
        $s->execute([$bookingId]);
        return $s->fetch() ?: null;
    }

    public function allByBooking(int $bookingId): array
    {
        $s = $this->db->prepare(
            'SELECT p.*, v.name AS verifier_name
             FROM payments p
             LEFT JOIN users v ON v.id = p.verified_by
             WHERE p.booking_id = ?
             ORDER BY p.id DESC'
        );
        $s->execute([$bookingId]);
        return $s->fetchAll();
    }

    /**
     * Khởi tạo giao dịch cổng thanh toán trực tuyến (VNPay / MoMo) ở trạng thái processing.
     */
    public function initiateGateway(int $bookingId, int $userId, string $method): array
    {
        if (!in_array($method, ['vnpay', 'momo'], true)) {
            throw new RuntimeException('Cổng thanh toán trực tuyến không hợp lệ.');
        }

        $this->db->beginTransaction();
        try {
            $bStmt = $this->db->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE');
            $bStmt->execute([$bookingId, $userId]);
            $booking = $bStmt->fetch();

            if (!$booking) {
                throw new RuntimeException('Không tìm thấy đơn đặt tour.');
            }
            if ($booking['status'] === 'cancelled') {
                throw new RuntimeException('Đơn đặt tour đã bị hủy, không thể thanh toán.');
            }
            if ($booking['payment_status'] === 'paid') {
                throw new RuntimeException('Đơn đặt tour này đã được thanh toán.');
            }

            $txCode = strtoupper($method === 'vnpay' ? 'VNP' : 'MOMO') . date('ymdHis') . str_pad((string)$bookingId, 3, '0', STR_PAD_LEFT);
            $ins = $this->db->prepare(
                'INSERT INTO payments(booking_id, user_id, amount, method, transaction_code, status, note)
                 VALUES(?, ?, ?, ?, ?, "processing", ?)'
            );
            $ins->execute([
                $bookingId,
                $userId,
                $booking['total_amount'],
                $method,
                $txCode,
                'Đang chờ xác thực tại cổng ' . payment_method_label($method),
            ]);

            $this->db->prepare('UPDATE bookings SET payment_method = ? WHERE id = ?')
                ->execute([$method, $bookingId]);

            $this->db->commit();
            return ['transaction_code' => $txCode, 'booking_id' => $bookingId];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Xử lý callback từ cổng thanh toán mô phỏng (VNPay / MoMo): thành công hoặc thất bại/hủy.
     */
    public function completeGateway(string $txCode, int $userId, bool $success, string $gatewayRef = '', string $reason = ''): array
    {
        $this->db->beginTransaction();
        try {
            $pStmt = $this->db->prepare('SELECT * FROM payments WHERE transaction_code = ? AND user_id = ? FOR UPDATE');
            $pStmt->execute([$txCode, $userId]);
            $payment = $pStmt->fetch();

            if (!$payment) {
                throw new RuntimeException('Không tìm thấy phiên giao dịch thanh toán.');
            }
            if ($payment['status'] === 'paid') {
                $this->db->commit();
                return ['booking_id' => (int)$payment['booking_id'], 'status' => 'paid', 'transaction_code' => $txCode];
            }

            $bookingId = (int)$payment['booking_id'];

            if ($success) {
                $ref = $gatewayRef !== '' ? $gatewayRef : (strtoupper(substr($payment['method'], 0, 3)) . 'AUTH' . random_int(100000, 999999));
                $note = 'Thanh toán thành công qua ' . payment_method_label($payment['method']);
                $this->db->prepare(
                    'UPDATE payments SET status = "paid", gateway_ref = ?, paid_at = NOW(), note = ? WHERE id = ?'
                )->execute([$ref, $note, (int)$payment['id']]);

                $this->db->prepare(
                    'UPDATE bookings SET payment_method = ?, payment_status = "paid", status = IF(status = "pending", "confirmed", status) WHERE id = ?'
                )->execute([$payment['method'], $bookingId]);

                $this->db->commit();
                return ['booking_id' => $bookingId, 'status' => 'paid', 'transaction_code' => $txCode, 'gateway_ref' => $ref];
            }

            $failNote = $reason !== '' ? $reason : 'Khách hàng hủy hoặc giao dịch không thành công tại cổng thanh toán';
            $this->db->prepare('UPDATE payments SET status = "failed", note = ? WHERE id = ?')
                ->execute([$failNote, (int)$payment['id']]);

            $this->db->commit();
            return ['booking_id' => $bookingId, 'status' => 'failed', 'transaction_code' => $txCode];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Xử lý Chuyển khoản ngân hàng (có lưu ảnh chứng từ) hoặc Tiền mặt tại văn phòng.
     */
    public function processOffline(int $bookingId, int $userId, string $method, string $referenceNote = '', ?string $proofPath = null): array
    {
        if (!in_array($method, ['bank', 'cash'], true)) {
            throw new RuntimeException('Phương thức thanh toán không hợp lệ.');
        }

        $this->db->beginTransaction();
        try {
            $bStmt = $this->db->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE');
            $bStmt->execute([$bookingId, $userId]);
            $booking = $bStmt->fetch();

            if (!$booking) {
                throw new RuntimeException('Không tìm thấy đơn đặt tour.');
            }
            if ($booking['status'] === 'cancelled') {
                throw new RuntimeException('Đơn đặt tour đã bị hủy, không thể thanh toán.');
            }
            if ($booking['payment_status'] === 'paid') {
                throw new RuntimeException('Đơn đặt tour này đã được thanh toán.');
            }

            $txCode = strtoupper($method === 'bank' ? 'BNK' : 'CSH') . date('ymdHis') . str_pad((string)$bookingId, 3, '0', STR_PAD_LEFT);
            $payStatus = $method === 'bank' ? 'pending_verification' : 'pending';
            $bookingPayStatus = $method === 'bank' ? 'pending_verification' : 'unpaid';
            $note = $method === 'bank'
                ? ('Khách đã báo chuyển khoản' . ($referenceNote !== '' ? ' – ' . $referenceNote : ''))
                : ('Đăng ký giữ chỗ & thanh toán tiền mặt tại văn phòng' . ($referenceNote !== '' ? ' – ' . $referenceNote : ''));

            $ins = $this->db->prepare(
                'INSERT INTO payments(booking_id, user_id, amount, method, transaction_code, status, proof_image, note)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([
                $bookingId,
                $userId,
                $booking['total_amount'],
                $method,
                $txCode,
                $payStatus,
                $proofPath,
                $note,
            ]);

            $this->db->prepare(
                'UPDATE bookings SET payment_method = ?, payment_status = ? WHERE id = ?'
            )->execute([$method, $bookingPayStatus, $bookingId]);

            $this->db->commit();
            return [
                'transaction_code' => $txCode,
                'payment_status' => $bookingPayStatus,
                'booking_status' => $booking['status'],
            ];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Tương thích cho script test hoặc gọi trực tiếp.
     */
    public function process(int $bookingId, int $userId, string $method, string $referenceNote = ''): array
    {
        if (in_array($method, ['vnpay', 'momo'], true)) {
            $init = $this->initiateGateway($bookingId, $userId, $method);
            $done = $this->completeGateway($init['transaction_code'], $userId, true);
            return [
                'transaction_code' => $done['transaction_code'],
                'payment_status' => 'paid',
                'booking_status' => 'confirmed',
            ];
        }
        return $this->processOffline($bookingId, $userId, $method, $referenceNote);
    }

    // =========================================================================
    // QUẢN LÝ & ĐỐI SOÁT GIAO DỊCH (NHÂN VIÊN & QUẢN TRỊ VIÊN)
    // =========================================================================
    public function allForAdmin(array $filters = []): array
    {
        $sql = 'SELECT p.*,
                    b.departure_date, b.status AS booking_status,
                    u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                    t.name AS tour_name,
                    v.name AS verifier_name
                FROM payments p
                JOIN bookings b ON b.id = p.booking_id
                JOIN users u ON u.id = p.user_id
                JOIN tours t ON t.id = b.tour_id
                LEFT JOIN users v ON v.id = p.verified_by
                WHERE 1 = 1';
        $args = [];

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $sql .= ' AND (p.transaction_code LIKE ? OR u.name LIKE ? OR t.name LIKE ? OR CAST(p.booking_id AS CHAR) = ?)';
            $like = '%' . $q . '%';
            array_push($args, $like, $like, $like, $q);
        }
        $status = (string)($filters['status'] ?? '');
        if (in_array($status, ['pending', 'processing', 'pending_verification', 'paid', 'failed', 'refunded', 'cancelled'], true)) {
            $sql .= ' AND p.status = ?';
            $args[] = $status;
        }
        $method = (string)($filters['method'] ?? '');
        if (in_array($method, ['payos', 'vnpay', 'momo', 'bank', 'cash'], true)) {
            $sql .= ' AND p.method = ?';
            $args[] = $method;
        }

        $sql .= ' ORDER BY FIELD(p.status, "pending_verification", "pending", "processing", "paid", "failed", "refunded", "cancelled"), p.id DESC';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public function adminSummary(): array
    {
        return [
            'paid_total' => (float)$this->db->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = "paid"')->fetchColumn(),
            'pending_verify_count' => (int)$this->db->query('SELECT COUNT(*) FROM payments WHERE status = "pending_verification"')->fetchColumn(),
            'pending_verify_amount' => (float)$this->db->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = "pending_verification"')->fetchColumn(),
            'unpaid_count' => (int)$this->db->query('SELECT COUNT(*) FROM bookings WHERE payment_status = "unpaid" AND status != "cancelled"')->fetchColumn(),
            'refunded_total' => (float)$this->db->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = "refunded"')->fetchColumn(),
        ];
    }

    public function verifyAction(int $paymentId, string $action, int $handlerId, string $note = ''): void
    {
        $this->db->beginTransaction();
        try {
            $p = $this->find($paymentId);
            if (!$p) {
                throw new RuntimeException('Không tìm thấy giao dịch.');
            }
            $bookingId = (int)$p['booking_id'];

            if ($action === 'approve') {
                $msg = $note !== '' ? $note : 'Đã đối soát & xác nhận nhận tiền thành công';
                $this->db->prepare('UPDATE payments SET status = "paid", verified_by = ?, paid_at = COALESCE(paid_at, NOW()), note = ? WHERE id = ?')
                    ->execute([$handlerId, $msg, $paymentId]);
                $this->db->prepare('UPDATE bookings SET payment_status = "paid", status = IF(status = "pending", "confirmed", status), processed_by = ? WHERE id = ?')
                    ->execute([$handlerId, $bookingId]);
            } elseif ($action === 'reject') {
                $msg = $note !== '' ? $note : 'Từ chối đối soát: chưa nhận được khoản chuyển khoản hợp lệ';
                $this->db->prepare('UPDATE payments SET status = "failed", verified_by = ?, note = ? WHERE id = ?')
                    ->execute([$handlerId, $msg, $paymentId]);
                $this->db->prepare('UPDATE bookings SET payment_status = "unpaid", processed_by = ? WHERE id = ?')
                    ->execute([$handlerId, $bookingId]);
            } elseif ($action === 'refund') {
                $msg = $note !== '' ? $note : 'Đã hoàn tiền cho khách hàng';
                $this->db->prepare('UPDATE payments SET status = "refunded", verified_by = ?, note = ? WHERE id = ?')
                    ->execute([$handlerId, $msg, $paymentId]);
                $this->db->prepare('UPDATE bookings SET payment_status = "refunded", status = "cancelled", processed_by = ? WHERE id = ?')
                    ->execute([$handlerId, $bookingId]);
            } else {
                throw new RuntimeException('Hành động đối soát không hợp lệ.');
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
