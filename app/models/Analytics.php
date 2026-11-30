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

    public function reportSummary(string $from, string $to, int $categoryId = 0): array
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
                SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_bookings,
                COALESCE(SUM(CASE WHEN b.status != 'cancelled' THEN b.quantity ELSE 0 END), 0) AS total_guests,
                COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS total_revenue,
                COALESCE(SUM(CASE WHEN b.status != 'cancelled' THEN b.discount_amount ELSE 0 END), 0) AS total_discount
             FROM bookings b
             JOIN tours t ON t.id = b.tour_id
             $where"
        );
        $s->execute($args);
        $r = $s->fetch() ?: [];

        $total = (int)($r['total_bookings'] ?? 0);
        $confirmed = (int)($r['confirmed_bookings'] ?? 0);
        $cancelled = (int)($r['cancelled_bookings'] ?? 0);
        $revenue = (float)($r['total_revenue'] ?? 0);

        return [
            'total_bookings' => $total,
            'confirmed_bookings' => $confirmed,
            'cancelled_bookings' => $cancelled,
            'total_guests' => (int)($r['total_guests'] ?? 0),
            'total_revenue' => $revenue,
            'total_discount' => (float)($r['total_discount'] ?? 0),
            'avg_order_value' => $confirmed > 0 ? $revenue / $confirmed : 0.0,
            'cancel_rate' => $total > 0 ? round(($cancelled / $total) * 100, 1) : 0.0,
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
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS revenue
             FROM bookings b
             JOIN tours t ON t.id = b.tour_id
             $where
             GROUP BY ym
             ORDER BY ym ASC"
        );
        $s->execute($args);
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
            "SELECT t.id, t.name, t.destination,
                    COUNT(b.id) AS bookings,
                    COALESCE(SUM(b.quantity), 0) AS guests,
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS revenue
             FROM tours t
             LEFT JOIN bookings b ON b.tour_id = t.id $where
             $tourWhere
             GROUP BY t.id
             ORDER BY revenue DESC, guests DESC"
        );
        $s->execute($args);
        return $s->fetchAll();
    }

    public function byDestination(string $from, string $to): array
    {
        $s = $this->db->prepare(
            "SELECT COALESCE(d.name, t.destination) AS destination_name,
                    COALESCE(d.region, 'Việt Nam') AS region,
                    COUNT(b.id) AS bookings,
                    COALESCE(SUM(b.quantity), 0) AS guests,
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed','completed') THEN b.total_amount ELSE 0 END), 0) AS revenue
             FROM bookings b
             JOIN tours t ON t.id = b.tour_id
             LEFT JOIN destinations d ON d.id = t.destination_id
             WHERE DATE(b.created_at) BETWEEN ? AND ? AND b.status != 'cancelled'
             GROUP BY destination_name, region
             ORDER BY guests DESC, revenue DESC"
        );
        $s->execute([$from, $to]);
        return $s->fetchAll();
    }

    public function statusBreakdown(string $from, string $to): array
    {
        $s = $this->db->prepare(
            'SELECT status, COUNT(*) AS total, COALESCE(SUM(total_amount), 0) AS amount
             FROM bookings
             WHERE DATE(created_at) BETWEEN ? AND ?
             GROUP BY status'
        );
        $s->execute([$from, $to]);
        return $s->fetchAll();
    }

    public function paymentMethodBreakdown(string $from, string $to): array
    {
        $s = $this->db->prepare(
            'SELECT payment_method, COUNT(*) AS total, COALESCE(SUM(total_amount), 0) AS amount
             FROM bookings
             WHERE DATE(created_at) BETWEEN ? AND ? AND status != "cancelled"
             GROUP BY payment_method
             ORDER BY amount DESC'
        );
        $s->execute([$from, $to]);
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
