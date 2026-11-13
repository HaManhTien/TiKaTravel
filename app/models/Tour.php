<?php
class Tour {
    private PDO $db;
    public function __construct(){ $this->db=Database::connect(); }
    public function all(string $q=''): array {
        $sql='SELECT t.*, c.name category_name FROM tours t LEFT JOIN categories c ON c.id=t.category_id WHERE t.status="active"';
        $args=[];
        if ($q!=='') { $sql.=' AND (t.name LIKE ? OR t.destination LIKE ?)'; $args=['%'.$q.'%','%'.$q.'%']; }
        $sql.=' ORDER BY t.created_at DESC';
        $s=$this->db->prepare($sql); $s->execute($args); return $s->fetchAll();
    }
    public function find(int $id): ?array { $s=$this->db->prepare('SELECT t.*,c.name category_name FROM tours t LEFT JOIN categories c ON c.id=t.category_id WHERE t.id=?'); $s->execute([$id]); return $s->fetch() ?: null; }
    public function adminAll(): array { return $this->db->query('SELECT t.*,c.name category_name FROM tours t LEFT JOIN categories c ON c.id=t.category_id ORDER BY t.id DESC')->fetchAll(); }
    public function save(array $d): void {
        $s=$this->db->prepare('INSERT INTO tours(category_id,name,destination,days,price,capacity,description,image,status) VALUES(?,?,?,?,?,?,?,?,?)');
        $s->execute([(int)$d['category_id'],$d['name'],$d['destination'],(int)$d['days'],(float)$d['price'],(int)$d['capacity'],$d['description'],$d['image'] ?: 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?w=900','active']);
    }
}
