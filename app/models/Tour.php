<?php

class Tour
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function all(string $q = ''): array
    {
        return $this->search(['q' => $q]);
    }

    public function departureLocations(): array
    {
        return $this->db->query(
            'SELECT DISTINCT departure_location FROM tours WHERE status = "active" AND departure_location IS NOT NULL AND departure_location != "" ORDER BY departure_location ASC'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function search(array $filters = [], ?int $limit = null, int $offset = 0): array
    {
        [$whereSql, $args] = $this->buildSearchWhere($filters);

        $sort = (string)($filters['sort'] ?? 'popular');
        $orderBy = match ($sort) {
            'price_asc' => 't.price ASC',
            'price_desc' => 't.price DESC',
            'rating_desc' => 'avg_rating DESC, review_count DESC',
            'newest' => 't.created_at DESC, t.id DESC',
            default => 't.is_featured DESC, booking_count DESC, avg_rating DESC, t.id DESC',
        };

        $sql = 'SELECT t.*,
                    c.name AS category_name,
                    d.name AS destination_name,
                    d.region AS destination_region,
                    COALESCE(r.avg_rating, 0) AS avg_rating,
                    COALESCE(r.review_count, 0) AS review_count,
                    COALESCE(bk.booking_count, 0) AS booking_count,
                    (SELECT p.code FROM promotions p
                     WHERE p.status = "active"
                       AND CURDATE() BETWEEN p.start_date AND p.end_date
                       AND p.used_count < p.usage_limit
                       AND (p.tour_id = t.id OR (p.code = "QUOCTE1TR" AND t.category_id = 6))
                     ORDER BY (p.tour_id IS NOT NULL) DESC, p.discount_value DESC
                     LIMIT 1) AS promo_code
                FROM tours t
                LEFT JOIN categories c ON c.id = t.category_id
                LEFT JOIN destinations d ON d.id = t.destination_id
                LEFT JOIN (
                    SELECT tour_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                    FROM reviews
                    GROUP BY tour_id
                ) r ON r.tour_id = t.id
                LEFT JOIN (
                    SELECT tour_id, COUNT(*) AS booking_count
                    FROM bookings
                    WHERE status != "cancelled"
                    GROUP BY tour_id
                ) bk ON bk.tour_id = t.id ' . $whereSql . ' ORDER BY ' . $orderBy;

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        }

        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public function countSearch(array $filters = []): int
    {
        [$whereSql, $args] = $this->buildSearchWhere($filters);
        $sql = 'SELECT COUNT(*) FROM tours t LEFT JOIN destinations d ON d.id = t.destination_id ' . $whereSql;
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return (int)$s->fetchColumn();
    }

    private function buildSearchWhere(array $filters): array
    {
        $sql = 'WHERE t.status = "active"';
        $args = [];

        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $sql .= ' AND (t.name LIKE ? OR t.destination LIKE ? OR t.description LIKE ? OR d.region LIKE ? OR t.departure_location LIKE ?)';
            $like = '%' . $q . '%';
            array_push($args, $like, $like, $like, $like, $like);
        }

        $categoryId = (int)($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $sql .= ' AND t.category_id = ?';
            $args[] = $categoryId;
        }

        $destinationId = (int)($filters['destination_id'] ?? 0);
        if ($destinationId > 0) {
            $sql .= ' AND t.destination_id = ?';
            $args[] = $destinationId;
        }

        $departureLoc = trim((string)($filters['departure_location'] ?? ''));
        if ($departureLoc !== '') {
            $sql .= ' AND t.departure_location = ?';
            $args[] = $departureLoc;
        }

        $minPrice = ($filters['min_price'] ?? '') !== '' ? (float)$filters['min_price'] : null;
        if ($minPrice !== null && $minPrice >= 0) {
            $sql .= ' AND t.price >= ?';
            $args[] = $minPrice;
        }

        $maxPrice = ($filters['max_price'] ?? '') !== '' ? (float)$filters['max_price'] : null;
        if ($maxPrice !== null && $maxPrice > 0) {
            $sql .= ' AND t.price <= ?';
            $args[] = $maxPrice;
        }

        $daysRange = (string)($filters['days'] ?? '');
        if ($daysRange === '1-2') {
            $sql .= ' AND t.days BETWEEN 1 AND 2';
        } elseif ($daysRange === '3-4') {
            $sql .= ' AND t.days BETWEEN 3 AND 4';
        } elseif ($daysRange === '5+') {
            $sql .= ' AND t.days >= 5';
        }

        return [$sql, $args];
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT t.*,
                    c.name AS category_name,
                    d.name AS destination_name,
                    d.region AS destination_region,
                    d.description AS destination_description,
                    COALESCE(r.avg_rating, 0) AS avg_rating,
                    COALESCE(r.review_count, 0) AS review_count
             FROM tours t
             LEFT JOIN categories c ON c.id = t.category_id
             LEFT JOIN destinations d ON d.id = t.destination_id
             LEFT JOIN (
                 SELECT tour_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                 FROM reviews
                 GROUP BY tour_id
             ) r ON r.tour_id = t.id
             WHERE t.id = ?'
        );
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function adminAll(string $q = ''): array
    {
        $sql = 'SELECT t.*,
                    c.name AS category_name,
                    d.name AS destination_name,
                    (SELECT COUNT(*) FROM tour_itineraries ti WHERE ti.tour_id = t.id) AS itinerary_count,
                    (SELECT COUNT(*) FROM tour_departures td WHERE td.tour_id = t.id AND td.departure_date >= CURDATE() AND td.status != "closed") AS departure_count,
                    (SELECT COUNT(*) FROM tour_images img WHERE img.tour_id = t.id) AS image_count,
                    (SELECT COUNT(*) FROM bookings b WHERE b.tour_id = t.id) AS booking_count
                FROM tours t
                LEFT JOIN categories c ON c.id = t.category_id
                LEFT JOIN destinations d ON d.id = t.destination_id';
        $args = [];
        if ($q !== '') {
            $sql .= ' WHERE t.name LIKE ? OR t.destination LIKE ? OR t.departure_location LIKE ?';
            $like = '%' . $q . '%';
            $args = [$like, $like, $like];
        }
        $sql .= ' ORDER BY t.id DESC';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public function save(array $d): int
    {
        $id = (int)($d['id'] ?? 0);
        $name = trim($d['name'] ?? '');
        $categoryId = (int)($d['category_id'] ?? 0) ?: null;
        $destinationId = (int)($d['destination_id'] ?? 0) ?: null;
        $destinationText = trim($d['destination'] ?? '');
        $departureLocation = trim($d['departure_location'] ?? 'TP. Hồ Chí Minh') ?: 'TP. Hồ Chí Minh';
        $transport = trim($d['transport'] ?? 'Máy bay & Xe du lịch') ?: 'Máy bay & Xe du lịch';
        $isFeatured = !empty($d['is_featured']) ? 1 : 0;

        if ($destinationId) {
            $ds = $this->db->prepare('SELECT name FROM destinations WHERE id = ?');
            $ds->execute([$destinationId]);
            $destRow = $ds->fetch();
            if ($destRow) {
                $destinationText = $destRow['name'];
            }
        }

        if ($name === '' || $destinationText === '') {
            throw new RuntimeException('Tên tour và điểm đến không được để trống.');
        }

        $days = max(1, (int)($d['days'] ?? 1));
        $price = max(0, (float)($d['price'] ?? 0));
        $capacity = max(1, (int)($d['capacity'] ?? 20));
        $description = trim($d['description'] ?? '');
        $image = trim($d['image'] ?? '') ?: 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?w=900';
        $status = in_array($d['status'] ?? 'active', ['active', 'inactive'], true) ? $d['status'] : 'active';

        if ($id > 0) {
            $s = $this->db->prepare(
                'UPDATE tours
                 SET category_id = ?, destination_id = ?, name = ?, destination = ?, departure_location = ?, transport = ?,
                     days = ?, price = ?, capacity = ?, description = ?, image = ?, is_featured = ?, status = ?
                 WHERE id = ?'
            );
            $s->execute([
                $categoryId, $destinationId, $name, $destinationText, $departureLocation, $transport,
                $days, $price, $capacity, $description, $image, $isFeatured, $status, $id,
            ]);
            if (isset($d['gallery_urls']) && is_array($d['gallery_urls'])) {
                $this->saveImages($id, $d['gallery_urls'], $d['gallery_captions'] ?? [], $image);
            }
            return $id;
        }

        $s = $this->db->prepare(
            'INSERT INTO tours(category_id, destination_id, name, destination, departure_location, transport, days, price, capacity, description, image, is_featured, status)
             VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $s->execute([
            $categoryId, $destinationId, $name, $destinationText, $departureLocation, $transport,
            $days, $price, $capacity, $description, $image, $isFeatured, $status,
        ]);
        $newId = (int)$this->db->lastInsertId();
        if (isset($d['gallery_urls']) && is_array($d['gallery_urls'])) {
            $this->saveImages($newId, $d['gallery_urls'], $d['gallery_captions'] ?? [], $image);
        }
        return $newId;
    }

    public function getImages(int $tourId): array
    {
        $s = $this->db->prepare(
            'SELECT id, tour_id, image_url, caption, sort_order
             FROM tour_images
             WHERE tour_id = ?
             ORDER BY sort_order ASC, id ASC'
        );
        $s->execute([$tourId]);
        $rows = $s->fetchAll();

        if (!$rows) {
            $t = $this->db->prepare('SELECT image, name FROM tours WHERE id = ?');
            $t->execute([$tourId]);
            $tour = $t->fetch();
            if ($tour && !empty($tour['image'])) {
                return [[
                    'id' => 0,
                    'tour_id' => $tourId,
                    'image_url' => $tour['image'],
                    'caption' => $tour['name'],
                    'sort_order' => 1,
                ]];
            }
        }
        return $rows;
    }

    public function saveImages(int $tourId, array $urls, array $captions = [], string $fallbackMain = ''): void
    {
        $items = [];
        for ($i = 0; $i < 5; $i++) {
            $u = trim((string)($urls[$i] ?? ''));
            if ($u === '' && $i === 0 && $fallbackMain !== '') {
                $u = trim($fallbackMain);
            }
            if ($u !== '') {
                $cap = trim((string)($captions[$i] ?? ''));
                $items[] = ['url' => $u, 'caption' => $cap !== '' ? $cap : null];
            }
        }

        if (!$items) {
            return;
        }

        $this->db->prepare('DELETE FROM tour_images WHERE tour_id = ?')->execute([$tourId]);
        $ins = $this->db->prepare(
            'INSERT INTO tour_images(tour_id, image_url, caption, sort_order) VALUES(?, ?, ?, ?)'
        );
        foreach ($items as $idx => $item) {
            $ins->execute([$tourId, $item['url'], $item['caption'], $idx + 1]);
        }

        // Đồng bộ ảnh đầu tiên làm ảnh đại diện chính của tour
        $this->db->prepare('UPDATE tours SET image = ? WHERE id = ?')->execute([$items[0]['url'], $tourId]);
    }

    public function toggleStatus(int $id): void
    {
        $s = $this->db->prepare('UPDATE tours SET status = IF(status = "active", "inactive", "active") WHERE id = ?');
        $s->execute([$id]);
    }

    public function delete(int $id): bool
    {
        $check = $this->db->prepare('SELECT COUNT(*) FROM bookings WHERE tour_id = ?');
        $check->execute([$id]);
        if ((int)$check->fetchColumn() > 0) {
            $this->db->prepare('UPDATE tours SET status = "inactive" WHERE id = ?')->execute([$id]);
            return false;
        }
        $this->db->prepare('DELETE FROM tours WHERE id = ?')->execute([$id]);
        return true;
    }

    public function getItineraries(int $tourId): array
    {
        $s = $this->db->prepare('SELECT * FROM tour_itineraries WHERE tour_id = ? ORDER BY day_number ASC');
        $s->execute([$tourId]);
        return $s->fetchAll();
    }

    public function saveItinerary(int $tourId, array $d): void
    {
        $id = (int)($d['id'] ?? 0);
        $day = max(1, (int)($d['day_number'] ?? 1));
        $title = trim($d['title'] ?? '');
        $description = trim($d['description'] ?? '');
        $meals = trim($d['meals'] ?? '');
        $accommodation = trim($d['accommodation'] ?? '');

        if ($title === '' || $description === '') {
            throw new RuntimeException('Tiêu đề và mô tả lịch trình không được để trống.');
        }

        if ($id > 0) {
            $s = $this->db->prepare(
                'UPDATE tour_itineraries SET day_number = ?, title = ?, description = ?, meals = ?, accommodation = ? WHERE id = ? AND tour_id = ?'
            );
            $s->execute([$day, $title, $description, $meals ?: null, $accommodation ?: null, $id, $tourId]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO tour_itineraries(tour_id, day_number, title, description, meals, accommodation)
                 VALUES(?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description), meals = VALUES(meals), accommodation = VALUES(accommodation)'
            );
            $s->execute([$tourId, $day, $title, $description, $meals ?: null, $accommodation ?: null]);
        }
    }

    public function deleteItinerary(int $itineraryId, int $tourId): void
    {
        $s = $this->db->prepare('DELETE FROM tour_itineraries WHERE id = ? AND tour_id = ?');
        $s->execute([$itineraryId, $tourId]);
    }

    public function availability(int $tourId, string $departureDate): array
    {
        $t = $this->db->prepare('SELECT capacity FROM tours WHERE id = ?');
        $t->execute([$tourId]);
        $capacity = (int)$t->fetchColumn();

        $b = $this->db->prepare(
            'SELECT COALESCE(SUM(quantity), 0) FROM bookings WHERE tour_id = ? AND departure_date = ? AND status != "cancelled"'
        );
        $b->execute([$tourId, $departureDate]);
        $booked = (int)$b->fetchColumn();

        return [
            'capacity' => $capacity,
            'booked' => $booked,
            'remaining' => max(0, $capacity - $booked),
        ];
    }
}
