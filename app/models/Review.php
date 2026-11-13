<?php
class Review {
    private PDO $db;
    public function __construct(){ $this->db=Database::connect(); }
    public function add(int $user,int $tour,int $rating,string $content): void {
        $s=$this->db->prepare('INSERT INTO reviews(user_id,tour_id,rating,content) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),content=VALUES(content)');
        $s->execute([$user,$tour,$rating,$content]);
    }
    public function forTour(int $tour): array { $s=$this->db->prepare('SELECT r.*,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE tour_id=? ORDER BY r.created_at DESC'); $s->execute([$tour]); return $s->fetchAll(); }
}
