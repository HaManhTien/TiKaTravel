<?php

class Review
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function add(int $userId, int $tourId, int $rating, string $content): void
    {
        $s = $this->db->prepare(
            'INSERT INTO reviews(user_id, tour_id, rating, content)
             VALUES(?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), content = VALUES(content), updated_at = CURRENT_TIMESTAMP'
        );
        $s->execute([$userId, $tourId, $rating, $content]);
    }

    public function forTour(int $tourId): array
    {
        $s = $this->db->prepare(
            'SELECT r.*, u.name,
                    (SELECT COUNT(*) FROM bookings b WHERE b.user_id = r.user_id AND b.tour_id = r.tour_id AND b.status IN ("confirmed","completed")) AS is_verified
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             WHERE r.tour_id = ?
             ORDER BY r.created_at DESC'
        );
        $s->execute([$tourId]);
        return $s->fetchAll();
    }

    public function byUser(int $userId): array
    {
        $s = $this->db->prepare(
            'SELECT r.*, t.name AS tour_name, t.destination
             FROM reviews r
             JOIN tours t ON t.id = r.tour_id
             WHERE r.user_id = ?
             ORDER BY r.created_at DESC'
        );
        $s->execute([$userId]);
        return $s->fetchAll();
    }

    public function allForModeration(string $q = '', int $rating = 0): array
    {
        $sql = 'SELECT r.*, u.name AS customer_name, u.email AS customer_email, t.name AS tour_name
                FROM reviews r
                JOIN users u ON u.id = r.user_id
                JOIN tours t ON t.id = r.tour_id
                WHERE 1 = 1';
        $args = [];

        if ($q !== '') {
            $sql .= ' AND (u.name LIKE ? OR t.name LIKE ? OR r.content LIKE ?)';
            $like = '%' . $q . '%';
            array_push($args, $like, $like, $like);
        }
        if ($rating >= 1 && $rating <= 5) {
            $sql .= ' AND r.rating = ?';
            $args[] = $rating;
        }
        $sql .= ' ORDER BY r.created_at DESC';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public function delete(int $reviewId, int $userId, bool $canModerate = false): void
    {
        if ($canModerate) {
            $s = $this->db->prepare('DELETE FROM reviews WHERE id = ?');
            $s->execute([$reviewId]);
        } else {
            $s = $this->db->prepare('DELETE FROM reviews WHERE id = ? AND user_id = ?');
            $s->execute([$reviewId, $userId]);
        }
    }
}
