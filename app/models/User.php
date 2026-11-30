<?php

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function findByEmail(string $email): ?array
    {
        $s = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $s->execute([$email]);
        return $s->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function create(string $name, string $email, string $password, string $phone = '', string $address = ''): bool
    {
        $s = $this->db->prepare(
            'INSERT INTO users(name, email, phone, address, password, role, status) VALUES(?, ?, ?, ?, ?, "customer", "active")'
        );
        return $s->execute([
            $name,
            $email,
            $phone !== '' ? $phone : null,
            $address !== '' ? $address : null,
            password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    public function updateProfile(int $id, string $name, string $phone, string $address): bool
    {
        $s = $this->db->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
        return $s->execute([
            $name,
            $phone !== '' ? $phone : null,
            $address !== '' ? $address : null,
            $id,
        ]);
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        $s = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
        return $s->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    }

    public function accountStats(int $userId): array
    {
        $s = $this->db->prepare(
            'SELECT
                COUNT(*) AS total_bookings,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed_bookings,
                COALESCE(SUM(CASE WHEN status IN ("confirmed","completed") THEN total_amount ELSE 0 END), 0) AS total_spent
             FROM bookings WHERE user_id = ?'
        );
        $s->execute([$userId]);
        $row = $s->fetch() ?: [];
        return [
            'total_bookings' => (int)($row['total_bookings'] ?? 0),
            'completed_bookings' => (int)($row['completed_bookings'] ?? 0),
            'total_spent' => (float)($row['total_spent'] ?? 0),
        ];
    }

    public function customers(string $q = '', string $status = ''): array
    {
        $sql = 'SELECT u.*,
                    COUNT(b.id) AS total_bookings,
                    COALESCE(SUM(CASE WHEN b.status IN ("confirmed","completed") THEN b.total_amount ELSE 0 END), 0) AS total_spent
                FROM users u
                LEFT JOIN bookings b ON b.user_id = u.id
                WHERE u.role = "customer"';
        $args = [];

        if ($q !== '') {
            $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $like = '%' . $q . '%';
            array_push($args, $like, $like, $like);
        }
        if (in_array($status, ['active', 'locked'], true)) {
            $sql .= ' AND u.status = ?';
            $args[] = $status;
        }

        $sql .= ' GROUP BY u.id ORDER BY u.created_at DESC';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public function adminUpdate(int $id, string $name, string $phone, string $address, ?string $status = null): bool
    {
        if ($status !== null && in_array($status, ['active', 'locked'], true)) {
            $s = $this->db->prepare('UPDATE users SET name = ?, phone = ?, address = ?, status = ? WHERE id = ? AND role = "customer"');
            return $s->execute([$name, $phone !== '' ? $phone : null, $address !== '' ? $address : null, $status, $id]);
        }
        $s = $this->db->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ? AND role = "customer"');
        return $s->execute([$name, $phone !== '' ? $phone : null, $address !== '' ? $address : null, $id]);
    }

    public function toggleStatus(int $id): bool
    {
        $s = $this->db->prepare(
            'UPDATE users SET status = IF(status = "active", "locked", "active") WHERE id = ? AND role = "customer"'
        );
        return $s->execute([$id]);
    }

    // =========================================================================
    // QUẢN LÝ NHÂN VIÊN (CHỈ QUẢN TRỊ VIÊN)
    // =========================================================================
    public function staffList(string $q = ''): array
    {
        $sql = 'SELECT u.*,
                    (SELECT COUNT(*) FROM bookings b WHERE b.processed_by = u.id) AS processed_bookings,
                    (SELECT COUNT(*) FROM contact_messages cm WHERE cm.handled_by = u.id) AS handled_inquiries
                FROM users u
                WHERE u.role = "staff"';
        $args = [];
        if ($q !== '') {
            $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.department LIKE ?)';
            $like = '%' . $q . '%';
            array_push($args, $like, $like, $like, $like);
        }
        $sql .= ' ORDER BY u.id DESC';
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s->fetchAll();
    }

    public function saveStaff(array $d): void
    {
        $id = (int)($d['id'] ?? 0);
        $name = trim($d['name'] ?? '');
        $email = trim($d['email'] ?? '');
        $phone = trim($d['phone'] ?? '');
        $address = trim($d['address'] ?? '');
        $title = trim($d['staff_title'] ?? 'Chuyên viên Điều hành Tour');
        $department = trim($d['department'] ?? 'Phòng Điều hành & CSKH');
        $status = in_array($d['status'] ?? 'active', ['active', 'locked'], true) ? $d['status'] : 'active';
        $password = (string)($d['password'] ?? '');

        if ($name === '') {
            throw new RuntimeException('Họ tên nhân viên không được để trống.');
        }

        if ($id > 0) {
            $s = $this->db->prepare(
                'UPDATE users SET name = ?, phone = ?, address = ?, staff_title = ?, department = ?, status = ? WHERE id = ? AND role = "staff"'
            );
            $s->execute([$name, $phone ?: null, $address ?: null, $title ?: null, $department ?: null, $status, $id]);

            if ($password !== '') {
                if (strlen($password) < 8) {
                    throw new RuntimeException('Mật khẩu mới của nhân viên phải từ 8 ký tự trở lên.');
                }
                $this->updatePassword($id, $password);
            }
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Vui lòng nhập email hợp lệ cho nhân viên.');
        }
        if ($this->findByEmail($email)) {
            throw new RuntimeException('Email này đã tồn tại trong hệ thống.');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('Mật khẩu khởi tạo cho nhân viên phải từ 8 ký tự trở lên.');
        }

        $s = $this->db->prepare(
            'INSERT INTO users(name, email, phone, address, password, role, staff_title, department, status)
             VALUES(?, ?, ?, ?, ?, "staff", ?, ?, ?)'
        );
        $s->execute([
            $name, $email, $phone ?: null, $address ?: null,
            password_hash($password, PASSWORD_DEFAULT),
            $title ?: null, $department ?: null, $status,
        ]);
    }

    public function toggleStaffStatus(int $id): bool
    {
        $s = $this->db->prepare(
            'UPDATE users SET status = IF(status = "active", "locked", "active") WHERE id = ? AND role = "staff"'
        );
        return $s->execute([$id]);
    }
}
