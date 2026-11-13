<?php
class Booking {
    private PDO $db;
    public function __construct(){ $this->db=Database::connect(); }
    public function create(int $user,int $tour,int $qty,string $date,string $payment): int {
        $t=$this->db->prepare('SELECT price FROM tours WHERE id=? AND status="active"'); $t->execute([$tour]); $row=$t->fetch();
        if(!$row) throw new RuntimeException('Tour không tồn tại.');
        $s=$this->db->prepare('INSERT INTO bookings(user_id,tour_id,quantity,total_amount,departure_date,payment_method,status) VALUES(?,?,?,?,?,?,?)');
        $s->execute([$user,$tour,$qty,$row['price']*$qty,$date,$payment,'pending']); return (int)$this->db->lastInsertId();
    }
    public function byUser(int $id): array { $s=$this->db->prepare('SELECT b.*,t.name tour_name,t.destination FROM bookings b JOIN tours t ON t.id=b.tour_id WHERE b.user_id=? ORDER BY b.created_at DESC'); $s->execute([$id]); return $s->fetchAll(); }
    public function all(): array { return $this->db->query('SELECT b.*,u.name customer,t.name tour_name FROM bookings b JOIN users u ON u.id=b.user_id JOIN tours t ON t.id=b.tour_id ORDER BY b.created_at DESC')->fetchAll(); }
}
