<?php

class Destination
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function active(): array
    {
        return $this->db->query('SELECT * FROM destinations WHERE status = "active" ORDER BY name ASC')->fetchAll();
    }

    public function allWithCounts(): array
    {
        return $this->db->query(
            'SELECT d.*, COUNT(t.id) AS tour_count
             FROM destinations d
             LEFT JOIN tours t ON t.destination_id = d.id
             GROUP BY d.id
             ORDER BY d.id DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM destinations WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function save(array $d): void
    {
        $id = (int)($d['id'] ?? 0);
        $name = trim($d['name'] ?? '');
        $region = trim($d['region'] ?? 'Việt Nam');
        $country = trim($d['country'] ?? 'Việt Nam');
        $description = trim($d['description'] ?? '');
        $image = trim($d['image'] ?? '');
        $status = in_array($d['status'] ?? 'active', ['active', 'inactive'], true) ? $d['status'] : 'active';

        if ($name === '') {
            throw new RuntimeException('Tên điểm đến không được để trống.');
        }

        if ($id > 0) {
            $s = $this->db->prepare(
                'UPDATE destinations SET name = ?, region = ?, country = ?, description = ?, image = ?, status = ? WHERE id = ?'
            );
            $s->execute([$name, $region, $country, $description, $image ?: null, $status, $id]);

            // Đồng bộ tên điểm đến trên bảng tours
            $sync = $this->db->prepare('UPDATE tours SET destination = ? WHERE destination_id = ?');
            $sync->execute([$name, $id]);
        } else {
            $s = $this->db->prepare(
                'INSERT INTO destinations(name, region, country, description, image, status) VALUES(?, ?, ?, ?, ?, ?)'
            );
            $s->execute([$name, $region, $country, $description, $image ?: null, $status]);
        }
    }

    public function delete(int $id): void
    {
        $s = $this->db->prepare('DELETE FROM destinations WHERE id = ?');
        $s->execute([$id]);
    }
}
