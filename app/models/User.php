<?php
class User {
    private PDO $db;
    public function __construct(){ $this->db = Database::connect(); }
    public function findByEmail(string $email): ?array { $s=$this->db->prepare('SELECT * FROM users WHERE email=?'); $s->execute([$email]); return $s->fetch() ?: null; }
    public function create(string $name,string $email,string $password): bool {
        $s=$this->db->prepare('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)');
        return $s->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),'customer']);
    }
}
