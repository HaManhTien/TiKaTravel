<?php

class Category
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function active(): array
    {
        return $this->db->query('SELECT * FROM categories WHERE status = "active" ORDER BY name ASC')->fetchAll();
    }

    public function allWithCounts(): array
    {
        return $this->db->query(
            'SELECT c.*, COUNT(t.id) AS tour_count
             FROM categories c
             LEFT JOIN tours t ON t.category_id = c.id
             GROUP BY c.id
             ORDER BY c.id DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM categories WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function save(array $d): void
    {
        $id = (int)($d['id'] ?? 0);
        $name = trim($d['name'] ?? '');
        $description = trim($d['description'] ?? '');
        $status = in_array($d['status'] ?? 'active', ['active', 'inactive'], true) ? $d['status'] : 'active';

        if ($name === '') {
            throw new RuntimeException('Tên danh mục không được để trống.');
        }

        if ($id > 0) {
            $s = $this->db->prepare('UPDATE categories SET name = ?, description = ?, status = ? WHERE id = ?');
            $s->execute([$name, $description, $status, $id]);
        } else {
            $s = $this->db->prepare('INSERT INTO categories(name, description, status) VALUES(?, ?, ?)');
            $s->execute([$name, $description, $status]);
        }
    }

    public function delete(int $id): void
    {
        $s = $this->db->prepare('DELETE FROM categories WHERE id = ?');
        $s->execute([$id]);
    }
}
