<?php

class Wishlist
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function toggle(int $userId, int $tourId): bool
    {
        $check = $this->db->prepare('SELECT id FROM wishlists WHERE user_id = ? AND tour_id = ?');
        $check->execute([$userId, $tourId]);
        if ($check->fetch()) {
            $this->db->prepare('DELETE FROM wishlists WHERE user_id = ? AND tour_id = ?')->execute([$userId, $tourId]);
            return false;
        }
        $this->db->prepare('INSERT IGNORE INTO wishlists(user_id, tour_id) VALUES(?, ?)')->execute([$userId, $tourId]);
        return true;
    }

    public function idsForUser(int $userId): array
    {
        $s = $this->db->prepare('SELECT tour_id FROM wishlists WHERE user_id = ?');
        $s->execute([$userId]);
        return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    }

    public function toursForUser(int $userId): array
    {
        $s = $this->db->prepare(
            'SELECT t.*, c.name AS category_name,
                    COALESCE(r.avg_rating, 0) AS avg_rating,
                    COALESCE(r.review_count, 0) AS review_count,
                    w.created_at AS saved_at
             FROM wishlists w
             JOIN tours t ON t.id = w.tour_id
             LEFT JOIN categories c ON c.id = t.category_id
             LEFT JOIN (
                 SELECT tour_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                 FROM reviews GROUP BY tour_id
             ) r ON r.tour_id = t.id
             WHERE w.user_id = ? AND t.status = "active"
             ORDER BY w.created_at DESC'
        );
        $s->execute([$userId]);
        return $s->fetchAll();
    }
}
