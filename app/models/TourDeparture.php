<?php

class TourDeparture
{
    private PDO $db;
    private static bool $expiredClosedThisRequest = false;

    public function __construct()
    {
        $this->db = Database::connect();
        $this->closeExpired();
    }

    /**
     * Tự động đóng toàn bộ các đợt khởi hành đã qua ngày (departure_date < hôm nay).
     * Chạy tối đa 1 lần mỗi request để luôn đồng bộ trạng thái CSDL mà không cần cron thủ công.
     */
    public function closeExpired(bool $force = false): int
    {
        if (self::$expiredClosedThisRequest && !$force) {
            return 0;
        }
        self::$expiredClosedThisRequest = true;
        $stmt = $this->db->prepare(
            'UPDATE tour_departures
             SET status = "closed"
             WHERE status != "closed" AND departure_date < CURDATE()'
        );
        $stmt->execute();
        return $stmt->rowCount();
    }

    public function upcomingForTour(int $tourId): array
    {
        $s = $this->db->prepare(
            'SELECT td.*,
                    COALESCE((
                        SELECT SUM(b.quantity)
                        FROM bookings b
                        WHERE b.tour_id = td.tour_id
                          AND b.status != "cancelled"
                          AND (b.departure_id = td.id OR (b.departure_id IS NULL AND b.departure_date = td.departure_date))
                    ), 0) AS booked_guests
             FROM tour_departures td
             WHERE td.tour_id = ?
               AND td.departure_date >= CURDATE()
               AND td.status != "closed"
             ORDER BY td.departure_date ASC'
        );
        $s->execute([$tourId]);
        $rows = $s->fetchAll();

        foreach ($rows as &$r) {
            $r['booked_guests'] = (int)$r['booked_guests'];
            $r['capacity'] = (int)$r['capacity'];
            $r['remaining'] = max(0, $r['capacity'] - $r['booked_guests']);
            $r['is_full'] = ($r['status'] === 'full' || $r['remaining'] <= 0);
        }
        unset($r);

        return $rows;
    }

    /**
     * Lấy danh sách tối đa 3 đợt khởi hành sắp tới cho nhiều tour trong 1 truy vấn (tránh N+1).
     */
    public function upcomingMapForTours(array $tourIds, int $limitPerTour = 3): array
    {
        $tourIds = array_values(array_unique(array_filter(array_map('intval', $tourIds))));
        if (!$tourIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($tourIds), '?'));
        $sql = "SELECT td.*,
                    COALESCE((
                        SELECT SUM(b.quantity)
                        FROM bookings b
                        WHERE b.tour_id = td.tour_id
                          AND b.status != 'cancelled'
                          AND (b.departure_id = td.id OR (b.departure_id IS NULL AND b.departure_date = td.departure_date))
                    ), 0) AS booked_guests
                FROM tour_departures td
                WHERE td.tour_id IN ($placeholders)
                  AND td.departure_date >= CURDATE()
                  AND td.status != 'closed'
                ORDER BY td.departure_date ASC";

        $s = $this->db->prepare($sql);
        $s->execute($tourIds);
        $rows = $s->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $tid = (int)$r['tour_id'];
            if (isset($map[$tid]) && count($map[$tid]) >= $limitPerTour) {
                continue;
            }
            $r['booked_guests'] = (int)$r['booked_guests'];
            $r['capacity'] = (int)$r['capacity'];
            $r['remaining'] = max(0, $r['capacity'] - $r['booked_guests']);
            $r['is_full'] = ($r['status'] === 'full' || $r['remaining'] <= 0);
            $map[$tid][] = $r;
        }
        return $map;
    }

    public function allForTourAdmin(int $tourId): array
    {
        $s = $this->db->prepare(
            'SELECT td.*,
                    COALESCE((
                        SELECT SUM(b.quantity)
                        FROM bookings b
                        WHERE b.tour_id = td.tour_id
                          AND b.status != "cancelled"
                          AND (b.departure_id = td.id OR (b.departure_id IS NULL AND b.departure_date = td.departure_date))
                    ), 0) AS booked_guests,
                    COALESCE((
                        SELECT COUNT(*)
                        FROM bookings b
                        WHERE b.tour_id = td.tour_id
                          AND b.status != "cancelled"
                          AND (b.departure_id = td.id OR (b.departure_id IS NULL AND b.departure_date = td.departure_date))
                    ), 0) AS booking_count
             FROM tour_departures td
             WHERE td.tour_id = ?
             ORDER BY td.departure_date DESC'
        );
        $s->execute([$tourId]);
        $rows = $s->fetchAll();

        foreach ($rows as &$r) {
            $r['booked_guests'] = (int)$r['booked_guests'];
            $r['booking_count'] = (int)$r['booking_count'];
            $r['capacity'] = (int)$r['capacity'];
            $r['remaining'] = max(0, $r['capacity'] - $r['booked_guests']);
        }
        unset($r);
        return $rows;
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT td.*,
                    COALESCE((
                        SELECT SUM(b.quantity)
                        FROM bookings b
                        WHERE b.tour_id = td.tour_id
                          AND b.status != "cancelled"
                          AND (b.departure_id = td.id OR (b.departure_id IS NULL AND b.departure_date = td.departure_date))
                    ), 0) AS booked_guests
             FROM tour_departures td
             WHERE td.id = ?'
        );
        $s->execute([$id]);
        $row = $s->fetch();
        if (!$row) {
            return null;
        }
        $row['booked_guests'] = (int)$row['booked_guests'];
        $row['capacity'] = (int)$row['capacity'];
        $row['remaining'] = max(0, $row['capacity'] - $row['booked_guests']);
        return $row;
    }

    public function save(int $tourId, array $d): int
    {
        $id = (int)($d['id'] ?? 0);
        $depDate = trim($d['departure_date'] ?? '');
        $retDate = trim($d['return_date'] ?? '');
        $price = max(0, (float)($d['price'] ?? 0));
        $capacity = max(1, (int)($d['capacity'] ?? 20));
        $note = trim($d['note'] ?? '');
        $status = in_array($d['status'] ?? 'open', ['open', 'full', 'closed'], true) ? $d['status'] : 'open';

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $depDate)) {
            throw new RuntimeException('Ngày khởi hành không hợp lệ.');
        }

        $today = date('Y-m-d');
        if ($id === 0 && $depDate < $today) {
            throw new RuntimeException('Không thể mở đợt khởi hành cho ngày đã qua (' . format_date($depDate) . ').');
        }
        if ($depDate < $today) {
            $status = 'closed';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $retDate) || $retDate < $depDate) {
            $tStmt = $this->db->prepare('SELECT days FROM tours WHERE id = ?');
            $tStmt->execute([$tourId]);
            $days = max(1, (int)$tStmt->fetchColumn());
            $retDate = date('Y-m-d', strtotime($depDate . ' +' . ($days - 1) . ' days'));
        }

        if ($id > 0) {
            $s = $this->db->prepare(
                'UPDATE tour_departures
                 SET departure_date = ?, return_date = ?, price = ?, capacity = ?, note = ?, status = ?
                 WHERE id = ? AND tour_id = ?'
            );
            $s->execute([$depDate, $retDate, $price, $capacity, $note ?: null, $status, $id, $tourId]);
            $this->syncStatus($id);
            return $id;
        }

        $s = $this->db->prepare(
            'INSERT INTO tour_departures(tour_id, departure_date, return_date, price, capacity, note, status)
             VALUES(?, ?, ?, ?, ?, ?, ?)'
        );
        try {
            $s->execute([$tourId, $depDate, $retDate, $price, $capacity, $note ?: null, $status]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Tour này đã có đợt khởi hành vào ngày ' . format_date($depDate) . '.');
            }
            throw $e;
        }
        return (int)$this->db->lastInsertId();
    }

    public function toggleStatus(int $id, int $tourId): void
    {
        $row = $this->find($id);
        if (!$row || (int)$row['tour_id'] !== $tourId) {
            return;
        }
        if ($row['departure_date'] < date('Y-m-d')) {
            if ($row['status'] !== 'closed') {
                $this->db->prepare('UPDATE tour_departures SET status = "closed" WHERE id = ? AND tour_id = ?')
                    ->execute([$id, $tourId]);
            }
            throw new RuntimeException('Đợt khởi hành ngày ' . format_date($row['departure_date']) . ' đã qua ngày nên hệ thống tự động đóng, không thể mở lại.');
        }
        $next = $row['status'] === 'closed'
            ? ($row['remaining'] <= 0 ? 'full' : 'open')
            : 'closed';
        $this->db->prepare('UPDATE tour_departures SET status = ? WHERE id = ? AND tour_id = ?')
            ->execute([$next, $id, $tourId]);
    }

    public function delete(int $id, int $tourId): bool
    {
        $row = $this->find($id);
        if (!$row || (int)$row['tour_id'] !== $tourId) {
            return false;
        }
        if ($row['booked_guests'] > 0) {
            $this->db->prepare('UPDATE tour_departures SET status = "closed" WHERE id = ? AND tour_id = ?')
                ->execute([$id, $tourId]);
            return false;
        }
        $this->db->prepare('DELETE FROM tour_departures WHERE id = ? AND tour_id = ?')
            ->execute([$id, $tourId]);
        return true;
    }

    public function syncStatus(int $departureId): void
    {
        $row = $this->find($departureId);
        if (!$row) {
            return;
        }
        if ($row['departure_date'] < date('Y-m-d')) {
            if ($row['status'] !== 'closed') {
                $this->db->prepare('UPDATE tour_departures SET status = "closed" WHERE id = ?')->execute([$departureId]);
            }
            return;
        }
        if ($row['status'] === 'closed') {
            return;
        }
        $newStatus = $row['remaining'] <= 0 ? 'full' : 'open';
        if ($newStatus !== $row['status']) {
            $this->db->prepare('UPDATE tour_departures SET status = ? WHERE id = ?')->execute([$newStatus, $departureId]);
        }
    }
}
