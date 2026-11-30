<?php

class Promotion
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT p.*, t.name AS tour_name
             FROM promotions p
             LEFT JOIN tours t ON t.id = p.tour_id
             ORDER BY p.id DESC'
        )->fetchAll();
    }

    public function activePublic(): array
    {
        return $this->db->query(
            'SELECT p.*, t.name AS tour_name
             FROM promotions p
             LEFT JOIN tours t ON t.id = p.tour_id
             WHERE p.status = "active"
               AND CURDATE() BETWEEN p.start_date AND p.end_date
               AND p.used_count < p.usage_limit
             ORDER BY p.discount_value DESC'
        )->fetchAll();
    }

    public function publicCatalog(array $filters = []): array
    {
        $sql = 'SELECT p.*, t.name AS tour_name, t.destination AS tour_destination, t.price AS tour_price
                FROM promotions p
                LEFT JOIN tours t ON t.id = p.tour_id
                WHERE p.status = "active"
                  AND p.end_date >= CURDATE()';
        $params = [];

        $scope = trim((string)($filters['scope'] ?? ''));
        if ($scope === 'all_tours') {
            $sql .= ' AND p.tour_id IS NULL';
        } elseif ($scope === 'specific_tour') {
            $sql .= ' AND p.tour_id IS NOT NULL';
        }

        $type = trim((string)($filters['type'] ?? ''));
        if (in_array($type, ['percent', 'fixed'], true)) {
            $sql .= ' AND p.discount_type = ?';
            $params[] = $type;
        }

        $sort = trim((string)($filters['sort'] ?? 'best'));
        $orderBy = match ($sort) {
            'expiring' => ' (CURDATE() BETWEEN p.start_date AND p.end_date AND p.used_count < p.usage_limit) DESC, p.end_date ASC, p.id DESC',
            'newest' => ' (CURDATE() BETWEEN p.start_date AND p.end_date AND p.used_count < p.usage_limit) DESC, p.id DESC',
            default => ' (CURDATE() BETWEEN p.start_date AND p.end_date AND p.used_count < p.usage_limit) DESC, (p.discount_type = "percent") DESC, p.discount_value DESC, p.end_date ASC',
        };
        $sql .= ' ORDER BY' . $orderBy;

        $s = $this->db->prepare($sql);
        $s->execute($params);
        $rows = $s->fetchAll();

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $normQ = normalize_search_text($q);
            $tokens = array_values(array_filter(explode(' ', $normQ), static fn($t) => $t !== ''));
            if ($tokens) {
                $rows = array_values(array_filter($rows, static function (array $r) use ($tokens): bool {
                    $hay = normalize_search_text(
                        ($r['code'] ?? '') . ' ' .
                        ($r['name'] ?? '') . ' ' .
                        ($r['description'] ?? '') . ' ' .
                        ($r['tour_name'] ?? '') . ' ' .
                        ($r['tour_destination'] ?? '')
                    );
                    foreach ($tokens as $tok) {
                        if (!preg_match('/(?:^|\s)' . preg_quote($tok, '/') . '/u', $hay)) {
                            return false;
                        }
                    }
                    return true;
                }));
            }
        }

        return $rows;
    }

    public function activeForTour(int $tourId): array
    {
        $s = $this->db->prepare(
            'SELECT p.*
             FROM promotions p
             WHERE p.status = "active"
               AND CURDATE() BETWEEN p.start_date AND p.end_date
               AND p.used_count < p.usage_limit
               AND (p.tour_id IS NULL OR p.tour_id = ?)
             ORDER BY (p.tour_id IS NOT NULL) DESC, p.discount_value DESC'
        );
        $s->execute([$tourId]);
        return $s->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM promotions WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findByCode(string $code): ?array
    {
        $s = $this->db->prepare('SELECT * FROM promotions WHERE UPPER(code) = UPPER(?)');
        $s->execute([trim($code)]);
        return $s->fetch() ?: null;
    }

    public function validateAndCalculate(string $code, int $tourId, float $subtotal): array
    {
        $promo = $this->findByCode($code);
        if (!$promo) {
            throw new RuntimeException('Mã khuyến mãi không tồn tại.');
        }
        if ($promo['status'] !== 'active') {
            throw new RuntimeException('Mã khuyến mãi hiện đã tạm ngưng.');
        }
        $today = date('Y-m-d');
        if ($today < $promo['start_date'] || $today > $promo['end_date']) {
            throw new RuntimeException('Mã khuyến mãi chưa đến hạn hoặc đã hết hạn.');
        }
        if ((int)$promo['used_count'] >= (int)$promo['usage_limit']) {
            throw new RuntimeException('Mã khuyến mãi đã hết lượt sử dụng.');
        }
        if (!empty($promo['tour_id']) && (int)$promo['tour_id'] !== $tourId) {
            throw new RuntimeException('Mã khuyến mãi này không áp dụng cho tour đã chọn.');
        }
        if ($subtotal < (float)$promo['min_order_amount']) {
            throw new RuntimeException(
                'Đơn đặt tour tối thiểu ' . money($promo['min_order_amount']) . ' mới áp dụng được mã ' . $promo['code'] . '.'
            );
        }

        if ($promo['discount_type'] === 'percent') {
            $discount = $subtotal * ((float)$promo['discount_value'] / 100.0);
            if (!empty($promo['max_discount']) && (float)$promo['max_discount'] > 0) {
                $discount = min($discount, (float)$promo['max_discount']);
            }
        } else {
            $discount = (float)$promo['discount_value'];
        }

        $discount = min($subtotal, max(0, round($discount, 0)));

        return [
            'promotion' => $promo,
            'discount' => $discount,
        ];
    }

    public function save(array $d): void
    {
        $id = (int)($d['id'] ?? 0);
        $code = strtoupper(trim($d['code'] ?? ''));
        $name = trim($d['name'] ?? '');
        $description = trim($d['description'] ?? '');
        $discountType = in_array($d['discount_type'] ?? 'percent', ['percent', 'fixed'], true) ? $d['discount_type'] : 'percent';
        $discountValue = max(0, (float)($d['discount_value'] ?? 0));
        $minOrder = max(0, (float)($d['min_order_amount'] ?? 0));
        $maxDiscount = ($d['max_discount'] ?? '') !== '' ? max(0, (float)$d['max_discount']) : null;
        $usageLimit = max(1, (int)($d['usage_limit'] ?? 100));
        $startDate = trim($d['start_date'] ?? date('Y-m-d'));
        $endDate = trim($d['end_date'] ?? date('Y-m-d', strtotime('+30 days')));
        $tourId = (int)($d['tour_id'] ?? 0) ?: null;
        $status = in_array($d['status'] ?? 'active', ['active', 'inactive'], true) ? $d['status'] : 'active';

        if ($code === '' || $name === '') {
            throw new RuntimeException('Mã và tên khuyến mãi không được để trống.');
        }
        if ($discountType === 'percent' && ($discountValue <= 0 || $discountValue > 90)) {
            throw new RuntimeException('Mức giảm phần trăm phải nằm trong khoảng 1% – 90%.');
        }
        if ($endDate < $startDate) {
            throw new RuntimeException('Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.');
        }

        if ($id > 0) {
            $s = $this->db->prepare(
                'UPDATE promotions
                 SET code = ?, name = ?, description = ?, discount_type = ?, discount_value = ?,
                     min_order_amount = ?, max_discount = ?, usage_limit = ?, start_date = ?, end_date = ?, tour_id = ?, status = ?
                 WHERE id = ?'
            );
            $s->execute([
                $code, $name, $description, $discountType, $discountValue,
                $minOrder, $maxDiscount, $usageLimit, $startDate, $endDate, $tourId, $status, $id,
            ]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO promotions(code, name, description, discount_type, discount_value, min_order_amount, max_discount, usage_limit, start_date, end_date, tour_id, status)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $s->execute([
                $code, $name, $description, $discountType, $discountValue,
                $minOrder, $maxDiscount, $usageLimit, $startDate, $endDate, $tourId, $status,
            ]);
        }
    }

    public function toggleStatus(int $id): void
    {
        $s = $this->db->prepare('UPDATE promotions SET status = IF(status = "active", "inactive", "active") WHERE id = ?');
        $s->execute([$id]);
    }

    public function delete(int $id): void
    {
        $s = $this->db->prepare('DELETE FROM promotions WHERE id = ?');
        $s->execute([$id]);
    }
}
