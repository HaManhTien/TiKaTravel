<?php

require_once __DIR__ . '/Promotion.php';
require_once __DIR__ . '/TourDeparture.php';

class Booking
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function create(
        int $userId,
        int $tourId,
        int $adults,
        int $children,
        string $departureDate,
        string $paymentMethod = 'vnpay',
        string $promoCode = '',
        string $contactName = '',
        string $contactPhone = '',
        string $note = '',
        ?int $departureId = null
    ): int {
        $adults = max(1, $adults);
        $children = max(0, $children);
        $quantity = $adults + $children;

        $this->db->beginTransaction();
        try {
            $t = $this->db->prepare('SELECT id, name, price, capacity FROM tours WHERE id = ? AND status = "active" FOR UPDATE');
            $t->execute([$tourId]);
            $tour = $t->fetch();
            if (!$tour) {
                throw new RuntimeException('Tour không tồn tại hoặc đã tạm ngưng.');
            }

            $unitPrice = (float)$tour['price'];
            $capacity = (int)$tour['capacity'];
            $resolvedDepartureId = null;

            if ($departureId !== null && $departureId > 0) {
                $dStmt = $this->db->prepare('SELECT * FROM tour_departures WHERE id = ? AND tour_id = ? FOR UPDATE');
                $dStmt->execute([$departureId, $tourId]);
                $dep = $dStmt->fetch();
                if (!$dep) {
                    throw new RuntimeException('Đợt khởi hành đã chọn không tồn tại.');
                }
                if ($dep['status'] === 'closed') {
                    throw new RuntimeException('Đợt khởi hành này đã đóng nhận khách.');
                }
                if ($dep['departure_date'] < date('Y-m-d')) {
                    throw new RuntimeException('Đợt khởi hành này đã qua. Vui lòng chọn đợt khác.');
                }
                $resolvedDepartureId = (int)$dep['id'];
                $departureDate = $dep['departure_date'];
                $unitPrice = (float)$dep['price'];
                $capacity = (int)$dep['capacity'];

                $bookedStmt = $this->db->prepare(
                    'SELECT COALESCE(SUM(quantity), 0)
                     FROM bookings
                     WHERE tour_id = ? AND status != "cancelled"
                       AND (departure_id = ? OR (departure_id IS NULL AND departure_date = ?))'
                );
                $bookedStmt->execute([$tourId, $resolvedDepartureId, $departureDate]);
                $booked = (int)$bookedStmt->fetchColumn();
            } else {
                // Nếu tour có lịch khởi hành mở sẵn nhưng người dùng gửi ngày trùng đợt -> tự nối departure_id
                if ($departureDate < date('Y-m-d')) {
                    throw new RuntimeException('Ngày khởi hành phải từ hôm nay trở đi.');
                }
                $dMatch = $this->db->prepare(
                    'SELECT * FROM tour_departures WHERE tour_id = ? AND departure_date = ? AND status != "closed" FOR UPDATE'
                );
                $dMatch->execute([$tourId, $departureDate]);
                $dep = $dMatch->fetch();
                if ($dep) {
                    $resolvedDepartureId = (int)$dep['id'];
                    $unitPrice = (float)$dep['price'];
                    $capacity = (int)$dep['capacity'];
                    $bookedStmt = $this->db->prepare(
                        'SELECT COALESCE(SUM(quantity), 0)
                         FROM bookings
                         WHERE tour_id = ? AND status != "cancelled"
                           AND (departure_id = ? OR (departure_id IS NULL AND departure_date = ?))'
                    );
                    $bookedStmt->execute([$tourId, $resolvedDepartureId, $departureDate]);
                    $booked = (int)$bookedStmt->fetchColumn();
                } else {
                    $bookedStmt = $this->db->prepare(
                        'SELECT COALESCE(SUM(quantity), 0) FROM bookings WHERE tour_id = ? AND departure_date = ? AND status != "cancelled"'
                    );
                    $bookedStmt->execute([$tourId, $departureDate]);
                    $booked = (int)$bookedStmt->fetchColumn();
                }
            }

            $remaining = $capacity - $booked;
            if ($quantity > $remaining) {
                throw new RuntimeException('Đợt khởi hành ngày ' . format_date($departureDate) . ' chỉ còn ' . max(0, $remaining) . ' chỗ trống (bạn đang chọn ' . $quantity . ' khách).');
            }

            // Trẻ em (5–11 tuổi) tính 70% giá người lớn
            $subtotal = round($adults * $unitPrice + $children * ($unitPrice * 0.7), 0);
            $discount = 0.0;
            $promotionId = null;

            if (trim($promoCode) !== '') {
                $promoModel = new Promotion();
                $calc = $promoModel->validateAndCalculate($promoCode, $tourId, $subtotal);
                $promotionId = (int)$calc['promotion']['id'];
                $discount = (float)$calc['discount'];

                $inc = $this->db->prepare('UPDATE promotions SET used_count = used_count + 1 WHERE id = ? AND used_count < usage_limit');
                $inc->execute([$promotionId]);
                if ($inc->rowCount() === 0) {
                    throw new RuntimeException('Mã khuyến mãi vừa hết lượt sử dụng.');
                }
            }

            $total = max(0, $subtotal - $discount);
            $allowedMethods = ['payos', 'bank', 'cash'];
            if (!in_array($paymentMethod, $allowedMethods, true)) {
                $paymentMethod = 'payos';
            }

            $stmt = $this->db->prepare(
                'INSERT INTO bookings(user_id, tour_id, departure_id, promotion_id, adults, children, quantity, unit_price, subtotal, discount_amount, total_amount, departure_date, contact_name, contact_phone, payment_method, payment_status, status, note)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "unpaid", "pending", ?)'
            );
            $stmt->execute([
                $userId,
                $tourId,
                $resolvedDepartureId,
                $promotionId,
                $adults,
                $children,
                $quantity,
                $unitPrice,
                $subtotal,
                $discount,
                $total,
                $departureDate,
                trim($contactName) !== '' ? trim($contactName) : null,
                trim($contactPhone) !== '' ? trim($contactPhone) : null,
                $paymentMethod,
                trim($note) !== '' ? trim($note) : null,
            ]);

            $bookingId = (int)$this->db->lastInsertId();

            $txCode = strtoupper(substr($paymentMethod, 0, 3)) . date('ymd') . str_pad((string)$bookingId, 4, '0', STR_PAD_LEFT);
            $payStmt = $this->db->prepare(
                'INSERT INTO payments(booking_id, user_id, amount, method, transaction_code, status, note)
                 VALUES(?, ?, ?, ?, ?, "pending", "Khởi tạo yêu cầu thanh toán")'
            );
            $payStmt->execute([$bookingId, $userId, $total, $paymentMethod, $txCode]);

            if ($resolvedDepartureId !== null && ($remaining - $quantity) <= 0) {
                $this->db->prepare('UPDATE tour_departures SET status = "full" WHERE id = ? AND status = "open"')
                    ->execute([$resolvedDepartureId]);
            }

            $this->db->commit();
            return $bookingId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT b.*,
                    u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                    t.name AS tour_name, t.destination, t.departure_location, t.transport, t.days, t.image AS tour_image,
                    td.return_date,
                    p.code AS promo_code, p.name AS promo_name,
                    st.name AS processed_by_name
             FROM bookings b
             JOIN users u ON u.id = b.user_id
             JOIN tours t ON t.id = b.tour_id
             LEFT JOIN tour_departures td ON td.id = b.departure_id
             LEFT JOIN promotions p ON p.id = b.promotion_id
             LEFT JOIN users st ON st.id = b.processed_by
             WHERE b.id = ?'
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function hasVerifiedBooking(int $userId, int $tourId): bool
    {
        $s = $this->db->prepare(
            'SELECT COUNT(*) FROM bookings WHERE user_id = ? AND tour_id = ? AND status IN ("confirmed", "completed")'
        );
        $s->execute([$userId, $tourId]);
        return (int)$s->fetchColumn() > 0;
    }

    public function byUser(int $userId, string $status = ''): array
    {
        $sql = 'SELECT b.*, t.name AS tour_name, t.destination, t.days, t.image AS tour_image, p.code AS promo_code
                FROM bookings b
                JOIN tours t ON t.id = b.tour_id
                LEFT JOIN promotions p ON p.id = b.promotion_id
                WHERE b.user_id = ?';
        $args = [$userId];

        if (in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            $sql .= ' AND b.status = ?';
            $args[] = $status;
        }

        $sql .= ' ORDER BY b.created_at DESC, b.id DESC';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public function all(array $filters = []): array
    {
        $sql = 'SELECT b.*,
                    u.name AS customer, u.email AS customer_email, u.phone AS customer_phone,
                    t.name AS tour_name, t.destination,
                    p.code AS promo_code,
                    st.name AS processed_by_name
                FROM bookings b
                JOIN users u ON u.id = b.user_id
                JOIN tours t ON t.id = b.tour_id
                LEFT JOIN promotions p ON p.id = b.promotion_id
                LEFT JOIN users st ON st.id = b.processed_by
                WHERE 1 = 1';
        $args = [];

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR t.name LIKE ? OR b.contact_name LIKE ? OR CAST(b.id AS CHAR) = ?)';
            $like = '%' . $q . '%';
            array_push($args, $like, $like, $like, $like, $q);
        }

        $status = (string)($filters['status'] ?? '');
        if (in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            $sql .= ' AND b.status = ?';
            $args[] = $status;
        }

        $paymentStatus = (string)($filters['payment_status'] ?? '');
        if (in_array($paymentStatus, ['unpaid', 'pending_verification', 'paid', 'refunded'], true)) {
            $sql .= ' AND b.payment_status = ?';
            $args[] = $paymentStatus;
        }

        $sql .= ' ORDER BY b.created_at DESC, b.id DESC';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public function updateStatus(int $bookingId, string $status, string $paymentStatus, ?int $handlerId = null): void
    {
        if (!in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            throw new RuntimeException('Trạng thái đơn không hợp lệ.');
        }
        if (!in_array($paymentStatus, ['unpaid', 'pending_verification', 'paid', 'refunded'], true)) {
            throw new RuntimeException('Trạng thái thanh toán không hợp lệ.');
        }

        $this->db->beginTransaction();
        try {
            $b = $this->find($bookingId);
            if (!$b) {
                throw new RuntimeException('Không tìm thấy đơn đặt tour.');
            }

            $this->db->prepare('UPDATE bookings SET status = ?, payment_status = ?, processed_by = ? WHERE id = ?')
                ->execute([$status, $paymentStatus, $handlerId, $bookingId]);

            $payStatus = match ($paymentStatus) {
                'paid' => 'paid',
                'pending_verification' => 'pending_verification',
                'refunded' => 'refunded',
                default => ($status === 'cancelled' ? 'cancelled' : 'pending'),
            };
            $paidAt = $paymentStatus === 'paid' ? date('Y-m-d H:i:s') : null;

            $this->db->prepare(
                'UPDATE payments SET status = ?, paid_at = COALESCE(paid_at, ?), note = ? WHERE booking_id = ? ORDER BY id DESC LIMIT 1'
            )->execute([$payStatus, $paidAt, 'Cập nhật bởi nhân sự vận hành', $bookingId]);

            $this->db->commit();

            if (!empty($b['departure_id'])) {
                (new TourDeparture())->syncStatus((int)$b['departure_id']);
            }
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function cancelByUser(int $bookingId, int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE');
            $s->execute([$bookingId, $userId]);
            $b = $s->fetch();

            if (!$b) {
                throw new RuntimeException('Không tìm thấy đơn đặt tour của bạn.');
            }
            if (!in_array($b['status'], ['pending', 'confirmed'], true)) {
                throw new RuntimeException('Chỉ có thể hủy đơn đang chờ xác nhận hoặc đã xác nhận.');
            }
            if ($b['departure_date'] <= date('Y-m-d')) {
                throw new RuntimeException('Không thể hủy đơn vào hoặc sau ngày khởi hành.');
            }

            $newPayStatus = $b['payment_status'] === 'paid' ? 'refunded' : 'unpaid';
            $this->db->prepare('UPDATE bookings SET status = "cancelled", payment_status = ? WHERE id = ?')
                ->execute([$newPayStatus, $bookingId]);

            $txStatus = $b['payment_status'] === 'paid' ? 'refunded' : 'cancelled';
            $this->db->prepare('UPDATE payments SET status = ?, note = "Khách hàng hủy đặt tour" WHERE booking_id = ?')
                ->execute([$txStatus, $bookingId]);

            if (!empty($b['promotion_id'])) {
                $this->db->prepare('UPDATE promotions SET used_count = GREATEST(0, used_count - 1) WHERE id = ?')
                    ->execute([(int)$b['promotion_id']]);
            }

            $this->db->commit();

            if (!empty($b['departure_id'])) {
                (new TourDeparture())->syncStatus((int)$b['departure_id']);
            }
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
