<?php
class Analytics {
    private PDO $db;
    public function __construct(){ $this->db=Database::connect(); }
    public function summary(): array {
        return [
            'users'=>(int)$this->db->query('SELECT COUNT(*) FROM users WHERE role="customer"')->fetchColumn(),
            'tours'=>(int)$this->db->query('SELECT COUNT(*) FROM tours')->fetchColumn(),
            'bookings'=>(int)$this->db->query('SELECT COUNT(*) FROM bookings')->fetchColumn(),
            'revenue'=>(float)$this->db->query('SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status IN ("confirmed","completed")')->fetchColumn()
        ];
    }
    public function demand(): array {
        return $this->db->query('SELECT t.id,t.name,t.destination,COUNT(b.id) bookings,COALESCE(SUM(b.quantity),0) guests,COALESCE(SUM(b.total_amount),0) revenue FROM tours t LEFT JOIN bookings b ON b.tour_id=t.id GROUP BY t.id ORDER BY bookings DESC LIMIT 8')->fetchAll();
    }
}
