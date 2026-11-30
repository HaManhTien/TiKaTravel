<?php

class Analytics
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function summary(): array
    {
        return [
            'users' => (int)$this->db->query('SELECT COUNT(*) FROM users WHERE role = "customer"')->fetchColumn(),
            'staff' => (int)$this->db->query('SELECT COUNT(*) FROM users WHERE role = "staff"')->fetchColumn(),
            'tours' => (int)$this->db->query('SELECT COUNT(*) FROM tours')->fetchColumn(),
            'destinations' => (int)$this->db->query('SELECT COUNT(*) FROM destinations')->fetchColumn(),
            'promotions' => (int)$this->db->query('SELECT COUNT(*) FROM promotions WHERE status = "active" AND CURDATE() BETWEEN start_date AND end_date')->fetchColumn(),
            'bookings' => (int)$this->db->query('SELECT COUNT(*) FROM bookings')->fetchColumn(),
            'pending_bookings' => (int)$this->db->query('SELECT COUNT(*) FROM bookings WHERE status = "pending"')->fetchColumn(),
            'pending_verify' => (int)$this->db->query('SELECT COUNT(*) FROM bookings WHERE payment_status = "pending_verification"')->fetchColumn(),
            'new_inquiries' => (int)$this->db->query('SELECT COUNT(*) FROM contact_messages WHERE status = "new"')->fetchColumn(),
            'reviews' => (int)$this->db->query('SELECT COUNT(*) FROM reviews')->fetchColumn(),
            'revenue' => (float)$this->db->query('SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status IN ("confirmed","completed")')->fetchColumn(),
        ];
    }

    private function queryPeriodCore(string $from, string $to, int $categoryId = 0): array
    {
        $where = 'WHERE DATE(b.created_at) BETWEEN ? AND ?';
        $args = [$from, $to];
        if ($categoryId > 0) {
            $where .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }

        $s = $this->db->prepare(
            "SELECT
                COUNT(b.id) AS total_bookings,
                SUM(CASE WHEN b.status IN ('confirmed','completed') THEN 1 ELSE 0 END) AS confirmed_bookings,
                SUM(CASE WHEN b.status = 'pending' THEN 1 ELSE 0 END) AS pending_bookings,
                SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed_bookings,
                SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_bookings,
                SUM(CASE WHEN b.status != 'cancelled' AND b.promotion_id IS NOT NULL THEN 1 ELSE 0 END) AS promo_orders,
                COALESCE(SUM(CASE WHEN b.status != 'cancelled' THEN b.quantity ELSE 0 END), 0) AS total_guests,
                COALESCE(SUM(CASE WHEN b.status != 'cancelled' THEN b.adults ELSE 0 END), 0) AS adults_total,
                COALESCE(SUM(CASE WHEN b.status != 'cancelled' THEN b.children ELSE 0 END), 0) AS children_total,
                COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.subtotal ELSE 0 END), 0) AS gross_revenue,
                COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS total_revenue,
                COALESCE(SUM(CASE WHEN b.status = 'pending' THEN b.total_amount ELSE 0 END), 0) AS pending_revenue,
                COALESCE(SUM(CASE WHEN b.payment_status = 'paid' AND b.status != 'cancelled' THEN b.total_amount ELSE 0 END), 0) AS paid_revenue,
                COALESCE(SUM(CASE WHEN b.status != 'cancelled' THEN b.discount_amount ELSE 0 END), 0) AS total_discount
             FROM bookings b
             JOIN tours t ON t.id = b.tour_id
             $where"
        );
        $s->execute($args);
        return $s->fetch() ?: [];
    }

    private function calcGrowthPct(float $current, float $previous): ?float
    {
        if ($previous <= 0.0) {
            return $current > 0.0 ? 100.0 : null;
        }
        return round((($current - $previous) / $previous) * 100.0, 1);
    }

    public function reportSummary(string $from, string $to, int $categoryId = 0): array
    {
        $r = $this->queryPeriodCore($from, $to, $categoryId);

        // Tính kỳ so sánh liền trước có cùng số ngày
        $fromTs = strtotime($from) ?: time();
        $toTs = strtotime($to) ?: time();
        $spanDays = max(1, (int)round(($toTs - $fromTs) / 86400) + 1);
        $prevTo = date('Y-m-d', $fromTs - 86400);
        $prevFrom = date('Y-m-d', $fromTs - $spanDays * 86400);
        $prev = $this->queryPeriodCore($prevFrom, $prevTo, $categoryId);

        $total = (int)($r['total_bookings'] ?? 0);
        $confirmed = (int)($r['confirmed_bookings'] ?? 0);
        $cancelled = (int)($r['cancelled_bookings'] ?? 0);
        $guests = (int)($r['total_guests'] ?? 0);
        $revenue = (float)($r['total_revenue'] ?? 0);
        $grossRevenue = (float)($r['gross_revenue'] ?? 0);
        $discount = (float)($r['total_discount'] ?? 0);

        $prevRevenue = (float)($prev['total_revenue'] ?? 0);
        $prevBookings = (int)($prev['total_bookings'] ?? 0);
        $prevGuests = (int)($prev['total_guests'] ?? 0);

        return [
            'total_bookings' => $total,
            'confirmed_bookings' => $confirmed,
            'pending_bookings' => (int)($r['pending_bookings'] ?? 0),
            'completed_bookings' => (int)($r['completed_bookings'] ?? 0),
            'cancelled_bookings' => $cancelled,
            'promo_orders' => (int)($r['promo_orders'] ?? 0),
            'total_guests' => $guests,
            'adults_total' => (int)($r['adults_total'] ?? 0),
            'children_total' => (int)($r['children_total'] ?? 0),
            'gross_revenue' => $grossRevenue,
            'total_revenue' => $revenue,
            'pending_revenue' => (float)($r['pending_revenue'] ?? 0),
            'paid_revenue' => (float)($r['paid_revenue'] ?? 0),
            'total_discount' => $discount,
            'avg_order_value' => $confirmed > 0 ? $revenue / $confirmed : 0.0,
            'cancel_rate' => $total > 0 ? round(($cancelled / $total) * 100, 1) : 0.0,
            'conversion_rate' => $total > 0 ? round(($confirmed / $total) * 100, 1) : 0.0,
            'discount_rate' => $grossRevenue > 0 ? round(($discount / $grossRevenue) * 100, 1) : 0.0,
            'span_days' => $spanDays,
            'prev_from' => $prevFrom,
            'prev_to' => $prevTo,
            'prev_revenue' => $prevRevenue,
            'revenue_growth_pct' => $this->calcGrowthPct($revenue, $prevRevenue),
            'bookings_growth_pct' => $this->calcGrowthPct((float)$total, (float)$prevBookings),
            'guests_growth_pct' => $this->calcGrowthPct((float)$guests, (float)$prevGuests),
        ];
    }

    public function monthlySeries(string $from, string $to, int $categoryId = 0): array
    {
        $where = 'WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status != "cancelled"';
        $args = [$from, $to];
        if ($categoryId > 0) {
            $where .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }

        $s = $this->db->prepare(
            "SELECT DATE_FORMAT(b.created_at, '%Y-%m') AS ym,
                    COUNT(b.id) AS bookings,
                    COALESCE(SUM(b.quantity), 0) AS guests,
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS revenue,
                    COALESCE(SUM(b.discount_amount), 0) AS discount
             FROM bookings b
             JOIN tours t ON t.id = b.tour_id
             $where
             GROUP BY ym
             ORDER BY ym ASC"
        );
        $s->execute($args);
        return $s->fetchAll();
    }

    public function byCategory(string $from, string $to): array
    {
        $s = $this->db->prepare(
            "SELECT c.id, c.name,
                    COUNT(b.id) AS bookings,
                    COALESCE(SUM(b.quantity), 0) AS guests,
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS revenue
             FROM categories c
             LEFT JOIN tours t ON t.category_id = c.id
             LEFT JOIN bookings b ON b.tour_id = t.id
                  AND DATE(b.created_at) BETWEEN ? AND ?
                  AND b.status != 'cancelled'
             GROUP BY c.id
             ORDER BY revenue DESC, guests DESC"
        );
        $s->execute([$from, $to]);
        return $s->fetchAll();
    }

    public function topTours(string $from, string $to, int $categoryId = 0): array
    {
        $where = 'AND DATE(b.created_at) BETWEEN ? AND ? AND b.status != "cancelled"';
        $args = [$from, $to];
        $tourWhere = '';
        if ($categoryId > 0) {
            $tourWhere = 'WHERE t.category_id = ?';
            $args[] = $categoryId;
        }

        $s = $this->db->prepare(
            "SELECT t.id, t.name, t.destination, t.image,
                    COALESCE(c.name, 'Chưa phân loại') AS category_name,
                    COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.tour_id = t.id), 0) AS avg_rating,
                    COUNT(b.id) AS bookings,
                    COALESCE(SUM(b.quantity), 0) AS guests,
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS revenue
             FROM tours t
             LEFT JOIN categories c ON c.id = t.category_id
             LEFT JOIN bookings b ON b.tour_id = t.id $where
             $tourWhere
             GROUP BY t.id
             ORDER BY revenue DESC, guests DESC"
        );
        $s->execute($args);
        return $s->fetchAll();
    }

    public function byDestination(string $from, string $to, int $categoryId = 0): array
    {
        $where = "WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status != 'cancelled'";
        $args = [$from, $to];
        if ($categoryId > 0) {
            $where .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }

        $s = $this->db->prepare(
            "SELECT COALESCE(d.name, t.destination) AS destination_name,
                    COALESCE(d.region, 'Việt Nam') AS region,
                    COUNT(b.id) AS bookings,
                    COALESCE(SUM(b.quantity), 0) AS guests,
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS revenue
             FROM bookings b
             JOIN tours t ON t.id = b.tour_id
             LEFT JOIN destinations d ON d.id = t.destination_id
             $where
             GROUP BY destination_name, region
             ORDER BY revenue DESC, guests DESC"
        );
        $s->execute($args);
        return $s->fetchAll();
    }

    public function statusBreakdown(string $from, string $to, int $categoryId = 0): array
    {
        $where = 'WHERE DATE(b.created_at) BETWEEN ? AND ?';
        $args = [$from, $to];
        if ($categoryId > 0) {
            $where .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }

        $s = $this->db->prepare(
            "SELECT b.status, COUNT(*) AS total, COALESCE(SUM(b.total_amount), 0) AS amount
             FROM bookings b
             JOIN tours t ON t.id = b.tour_id
             $where
             GROUP BY b.status"
        );
        $s->execute($args);
        return $s->fetchAll();
    }

    public function paymentMethodBreakdown(string $from, string $to, int $categoryId = 0): array
    {
        $where = 'WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status != "cancelled"';
        $args = [$from, $to];
        if ($categoryId > 0) {
            $where .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }

        $s = $this->db->prepare(
            "SELECT b.payment_method, COUNT(*) AS total, COALESCE(SUM(b.total_amount), 0) AS amount
             FROM bookings b
             JOIN tours t ON t.id = b.tour_id
             $where
             GROUP BY b.payment_method
             ORDER BY amount DESC"
        );
        $s->execute($args);
        return $s->fetchAll();
    }

    public function departureOccupancy(string $from, string $to, int $categoryId = 0): array
    {
        $where = 'WHERE td.departure_date >= CURDATE() AND td.status != "closed"';
        $args = [];
        if ($categoryId > 0) {
            $where .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }

        $s = $this->db->prepare(
            "SELECT td.id, td.tour_id, t.name AS tour_name, t.destination,
                    td.departure_date, td.return_date, td.capacity, td.price, td.status,
                    COALESCE((
                        SELECT SUM(b.quantity)
                        FROM bookings b
                        WHERE b.tour_id = td.tour_id
                          AND b.status != 'cancelled'
                          AND (b.departure_id = td.id OR (b.departure_id IS NULL AND b.departure_date = td.departure_date))
                    ), 0) AS booked_guests
             FROM tour_departures td
             JOIN tours t ON t.id = td.tour_id
             $where
             ORDER BY td.departure_date ASC
             LIMIT 20"
        );
        $s->execute($args);
        $rows = $s->fetchAll();
        foreach ($rows as &$r) {
            $cap = max(1, (int)$r['capacity']);
            $booked = (int)$r['booked_guests'];
            $r['remaining'] = max(0, $cap - $booked);
            $r['fill_rate'] = min(100.0, round(($booked / $cap) * 100.0, 1));
        }
        unset($r);
        return $rows;
    }

    public function promotionPerformance(string $from, string $to, int $categoryId = 0): array
    {
        $where = 'WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status != "cancelled" AND b.promotion_id IS NOT NULL';
        $args = [$from, $to];
        if ($categoryId > 0) {
            $where .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }

        $s = $this->db->prepare(
            "SELECT p.code, p.name, p.discount_type, p.discount_value, p.used_count, p.usage_limit,
                    COUNT(b.id) AS orders,
                    COALESCE(SUM(b.discount_amount), 0) AS total_discount,
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS attributed_revenue
             FROM bookings b
             JOIN promotions p ON p.id = b.promotion_id
             JOIN tours t ON t.id = b.tour_id
             $where
             GROUP BY p.id
             ORDER BY attributed_revenue DESC, orders DESC"
        );
        $s->execute($args);
        return $s->fetchAll();
    }

    public function topCustomers(string $from, string $to, int $categoryId = 0): array
    {
        $where = 'WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status != "cancelled"';
        $args = [$from, $to];
        if ($categoryId > 0) {
            $where .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }

        $s = $this->db->prepare(
            "SELECT u.id, u.name, u.email, u.phone,
                    COUNT(b.id) AS orders,
                    COALESCE(SUM(b.quantity), 0) AS total_guests,
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS total_spent,
                    MAX(b.created_at) AS last_booking_at
             FROM bookings b
             JOIN users u ON u.id = b.user_id
             JOIN tours t ON t.id = b.tour_id
             $where
             GROUP BY u.id
             ORDER BY total_spent DESC, orders DESC
             LIMIT 10"
        );
        $s->execute($args);
        return $s->fetchAll();
    }

    public function exportRows(string $from, string $to, int $categoryId = 0): array
    {
        $where = 'WHERE DATE(b.created_at) BETWEEN ? AND ?';
        $args = [$from, $to];
        if ($categoryId > 0) {
            $where .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }
        $s = $this->db->prepare(
            "SELECT b.id, b.created_at, u.name AS customer_name, u.email,
                    t.name AS tour_name, t.destination, b.departure_date,
                    b.adults, b.children, b.quantity, b.subtotal, b.discount_amount, b.total_amount,
                    b.payment_method, b.payment_status, b.status
             FROM bookings b
             JOIN users u ON u.id = b.user_id
             JOIN tours t ON t.id = b.tour_id
             $where
             ORDER BY b.created_at DESC"
        );
        $s->execute($args);
        return $s->fetchAll();
    }
}
