<?php

class ContactMessage
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function create(string $name, string $phone, string $email, string $topic, string $message): int
    {
        $allowedTopics = ['tour', 'group', 'booking', 'other'];
        if (!in_array($topic, $allowedTopics, true)) {
            $topic = 'tour';
        }
        $s = $this->db->prepare(
            'INSERT INTO contact_messages(name, phone, email, topic, message, status) VALUES(?, ?, ?, ?, ?, "new")'
        );
        $s->execute([$name, $phone ?: null, $email ?: null, $topic, $message]);
        return (int)$this->db->lastInsertId();
    }

    public function all(string $status = ''): array
    {
        $sql = 'SELECT cm.*, u.name AS handler_name
                FROM contact_messages cm
                LEFT JOIN users u ON u.id = cm.handled_by';
        $args = [];
        if (in_array($status, ['new', 'processing', 'resolved'], true)) {
            $sql .= ' WHERE cm.status = ?';
            $args[] = $status;
        }
        $sql .= ' ORDER BY FIELD(cm.status, "new", "processing", "resolved"), cm.created_at DESC';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public function countNew(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM contact_messages WHERE status = "new"')->fetchColumn();
    }

    public function updateStatus(int $id, string $status, string $staffNote, int $handlerId): void
    {
        if (!in_array($status, ['new', 'processing', 'resolved'], true)) {
            return;
        }
        $s = $this->db->prepare('UPDATE contact_messages SET status = ?, staff_note = ?, handled_by = ? WHERE id = ?');
        $s->execute([$status, trim($staffNote) ?: null, $handlerId, $id]);
    }
}
