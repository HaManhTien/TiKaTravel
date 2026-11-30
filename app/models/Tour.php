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
        $q = trim((string)($filters['q'] ?? ''));
        $sort = (string)($filters['sort'] ?? 'popular');

        [$whereSql, $args] = $this->buildNonKeywordWhere($filters);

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
                    d.country AS destination_country,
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

        if ($q === '' && $limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        }

        $s = $this->db->prepare($sql);
        $s->execute($args);
        $rows = $s->fetchAll();

        if ($q !== '') {
            $rows = $this->filterAndRankByKeyword($rows, $q, $sort);
            if ($limit !== null) {
                $rows = array_slice($rows, max(0, $offset), max(1, $limit));
            }
        }

        return $rows;
    }

    public function countSearch(array $filters = []): int
    {
        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            return count($this->search($filters, null, 0));
        }

        [$whereSql, $args] = $this->buildNonKeywordWhere($filters);
        $sql = 'SELECT COUNT(*) FROM tours t LEFT JOIN destinations d ON d.id = t.destination_id ' . $whereSql;
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return (int)$s->fetchColumn();
    }

    private function filterAndRankByKeyword(array $rows, string $q, string $sort): array
    {
        $parsed = parse_search_query($q);
        $tokens = $parsed['tokens'];
        $phrase = $parsed['phrase'];
        $wantsDep = (bool)$parsed['wants_departure'];
        $dayHint = $parsed['day_hint'];

        if (!$tokens && $dayHint === null) {
            return $rows;
        }

        $wordMatch = static function (string $haystack, string $token): int {
            if ($haystack === '' || $token === '') {
                return 0;
            }
            // Khớp nguyên từ (ưu tiên cao nhất)
            if (preg_match('/(?:^|\s)' . preg_quote($token, '/') . '(?:\s|$)/u', $haystack)) {
                return 2;
            }
            // Khớp đầu từ (hỗ trợ gõ dở từ, VD: "phu qu" -> "phu quoc", tránh khớp rác giữa từ)
            if (mb_strlen($token, 'UTF-8') >= 2 && preg_match('/(?:^|\s)' . preg_quote($token, '/') . '/u', $haystack)) {
                return 1;
            }
            return 0;
        };

        $primaryMatches = [];
        $secondaryMatches = [];

        foreach ($rows as $idx => $row) {
            $nameNorm = normalize_search_text((string)($row['name'] ?? ''));
            $destNorm = normalize_search_text(
                trim(
                    ($row['destination'] ?? '') . ' ' .
                    ($row['destination_name'] ?? '') . ' ' .
                    ($row['destination_country'] ?? '') . ' ' .
                    ($row['destination_region'] ?? '')
                )
            );
            $catNorm = normalize_search_text((string)($row['category_name'] ?? ''));
            $depNorm = normalize_search_text((string)($row['departure_location'] ?? ''));
            $transNorm = normalize_search_text((string)($row['transport'] ?? ''));
            $descNorm = normalize_search_text((string)($row['description'] ?? ''));

            $daysMatch = ($dayHint !== null && (int)($row['days'] ?? 0) === $dayHint);
            if ($dayHint !== null && !$daysMatch) {
                continue;
            }

            if (!$tokens && $daysMatch) {
                $row['_relevance'] = 100;
                $row['_orig_idx'] = $idx;
                $primaryMatches[] = $row;
                continue;
            }

            $primaryText = trim($nameNorm . ' ' . $destNorm . ' ' . $catNorm);
            $depFullText = trim($depNorm . ' ' . $primaryText);
            $allText = trim($primaryText . ' ' . $depNorm . ' ' . $transNorm . ' ' . $descNorm);

            // Kiểm tra điều kiện: MỌI từ khóa có nghĩa đều phải khớp đầu từ/nguyên từ
            $allInPrimary = true;
            $allInDep = true;
            $hasDepHit = false;
            $allInAny = true;
            $score = $daysMatch ? 35 : 0;

            foreach ($tokens as $tok) {
                $mName = $wordMatch($nameNorm, $tok);
                $mDest = $wordMatch($destNorm, $tok);
                $mCat = $wordMatch($catNorm, $tok);
                $mDep = $wordMatch($depNorm, $tok);
                $mTrans = $wordMatch($transNorm, $tok);
                $mDesc = $wordMatch($descNorm, $tok);

                if ($mDep > 0) {
                    $hasDepHit = true;
                }
                if ($mName === 0 && $mDest === 0 && $mCat === 0) {
                    $allInPrimary = false;
                }
                if ($mDep === 0 && $mName === 0 && $mDest === 0 && $mCat === 0) {
                    $allInDep = false;
                }
                if ($mName === 0 && $mDest === 0 && $mCat === 0 && $mDep === 0 && $mTrans === 0 && $mDesc === 0) {
                    $allInAny = false;
                    break;
                }

                // Tính điểm độ liên quan theo trọng số từng trường
                $score += ($mDest === 2 ? 46 : ($mDest === 1 ? 26 : 0));
                $score += ($mName === 2 ? 42 : ($mName === 1 ? 24 : 0));
                $score += ($mCat === 2 ? 30 : ($mCat === 1 ? 16 : 0));
                if ($wantsDep) {
                    $score += ($mDep === 2 ? 52 : ($mDep === 1 ? 28 : 0));
                } else {
                    $score += ($mDep === 2 ? 8 : 0);
                }
                $score += ($mTrans === 2 ? 14 : ($mTrans === 1 ? 7 : 0));
                $score += ($mDesc === 2 ? 8 : ($mDesc === 1 ? 3 : 0));
            }

            if (!$allInAny) {
                continue;
            }

            // Điểm thưởng lớn khi khớp nguyên cụm từ liền mạch (VD: "phu quoc", "da lat", "ha long")
            if ($phrase !== '') {
                $phraseRx = '/(?:^|\s)' . preg_quote($phrase, '/') . '(?:\s|$)/u';
                $phrasePrefixRx = '/(?:^|\s)' . preg_quote($phrase, '/') . '/u';
                if (preg_match($phraseRx, $destNorm)) {
                    $score += 130;
                } elseif (preg_match($phrasePrefixRx, $destNorm)) {
                    $score += 85;
                }
                if (preg_match($phraseRx, $nameNorm)) {
                    $score += 115;
                } elseif (preg_match($phrasePrefixRx, $nameNorm)) {
                    $score += 75;
                }
                if (preg_match($phraseRx, $catNorm)) {
                    $score += 70;
                }
                if ($wantsDep && preg_match($phrasePrefixRx, $depNorm)) {
                    $score += 120;
                }
                if (preg_match($phraseRx, $descNorm)) {
                    $score += 18;
                }
            }

            $row['_relevance'] = $score;
            $row['_orig_idx'] = $idx;

            if ($wantsDep) {
                if ($allInDep && $hasDepHit) {
                    $primaryMatches[] = $row;
                }
                continue;
            }

            if ($allInPrimary) {
                $primaryMatches[] = $row;
            } else {
                // Chỉ nhận kết quả thứ cấp (mô tả/phương tiện) nếu khớp nguyên cụm từ hoặc khớp chặt mọi từ khóa
                if ($phrase !== '' && (str_contains($allText, $phrase) || count($tokens) >= 1)) {
                    $secondaryMatches[] = $row;
                }
            }
        }

        // Nếu có kết quả khớp trực tiếp Tên / Điểm đến / Danh mục thì ưu tiên trả đúng nhóm đó (không lẫn nhiễu từ nơi khởi hành hay mô tả)
        $matched = $primaryMatches ?: $secondaryMatches;

        if ($sort === 'popular') {
            usort($matched, static function (array $a, array $b): int {
                $cmp = ($b['_relevance'] ?? 0) <=> ($a['_relevance'] ?? 0);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return ($a['_orig_idx'] ?? 0) <=> ($b['_orig_idx'] ?? 0);
            });
        }

        foreach ($matched as &$m) {
            unset($m['_relevance'], $m['_orig_idx']);
        }
        unset($m);

        return $matched;
    }

    private function buildNonKeywordWhere(array $filters): array
    {
        $sql = 'WHERE t.status = "active"';
        $args = [];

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
            if (!empty($d['has_itinerary_editor'])) {
                $this->saveItinerariesBulk(
                    $id,
                    is_array($d['itinerary_days'] ?? null) ? $d['itinerary_days'] : [],
                    is_array($d['itinerary_titles'] ?? null) ? $d['itinerary_titles'] : [],
                    is_array($d['itinerary_descriptions'] ?? null) ? $d['itinerary_descriptions'] : [],
                    is_array($d['itinerary_meals'] ?? null) ? $d['itinerary_meals'] : [],
                    is_array($d['itinerary_accommodations'] ?? null) ? $d['itinerary_accommodations'] : []
                );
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
        if (!empty($d['has_itinerary_editor'])) {
            $this->saveItinerariesBulk(
                $newId,
                is_array($d['itinerary_days'] ?? null) ? $d['itinerary_days'] : [],
                is_array($d['itinerary_titles'] ?? null) ? $d['itinerary_titles'] : [],
                is_array($d['itinerary_descriptions'] ?? null) ? $d['itinerary_descriptions'] : [],
                is_array($d['itinerary_meals'] ?? null) ? $d['itinerary_meals'] : [],
                is_array($d['itinerary_accommodations'] ?? null) ? $d['itinerary_accommodations'] : []
            );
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

    public function saveItinerariesBulk(
        int $tourId,
        array $days,
        array $titles,
        array $descriptions,
        array $meals = [],
        array $accommodations = []
    ): void {
        $count = max(count($days), count($titles), count($descriptions));
        $items = [];
        $usedDays = [];

        for ($i = 0; $i < $count; $i++) {
            $title = trim((string)($titles[$i] ?? ''));
            $desc = trim((string)($descriptions[$i] ?? ''));
            $meal = trim((string)($meals[$i] ?? ''));
            $acc = trim((string)($accommodations[$i] ?? ''));

            if ($title === '' && $desc === '') {
                continue;
            }

            $dayNum = max(1, (int)($days[$i] ?? ($i + 1)));
            while (isset($usedDays[$dayNum])) {
                $dayNum++;
            }
            $usedDays[$dayNum] = true;

            if ($title === '') {
                $title = 'Ngày ' . $dayNum . ' – Hoạt động tham quan';
            }
            if ($desc === '') {
                $desc = $title;
            }

            $items[] = [
                'day_number' => $dayNum,
                'title' => $title,
                'description' => $desc,
                'meals' => $meal !== '' ? $meal : null,
                'accommodation' => $acc !== '' ? $acc : null,
            ];
        }

        usort($items, static fn(array $a, array $b): int => $a['day_number'] <=> $b['day_number']);

        $this->db->prepare('DELETE FROM tour_itineraries WHERE tour_id = ?')->execute([$tourId]);
        if (!$items) {
            return;
        }

        $ins = $this->db->prepare(
            'INSERT INTO tour_itineraries(tour_id, day_number, title, description, meals, accommodation)
             VALUES(?, ?, ?, ?, ?, ?)'
        );
        foreach ($items as $item) {
            $ins->execute([
                $tourId,
                $item['day_number'],
                $item['title'],
                $item['description'],
                $item['meals'],
                $item['accommodation'],
            ]);
        }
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
