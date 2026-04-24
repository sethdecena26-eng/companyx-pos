<?php
// classes/User.php  (maps to `staff` table)

class User {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll(): array {
        return $this->db->query(
            'SELECT staff_id, SFN, SLN, username, role, created_at
             FROM staff ORDER BY staff_id DESC'
        )->fetchAll();
    }

    public function getById(int $id): array|false {
        $s = $this->db->prepare(
            'SELECT staff_id, SFN, SLN, username, role FROM staff WHERE staff_id = ?'
        );
        $s->execute([$id]);
        return $s->fetch();
    }

    public function create(string $SFN, string $SLN, string $username, string $password, string $role): bool {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $s = $this->db->prepare(
            'INSERT INTO staff (SFN, SLN, username, password, role) VALUES (?, ?, ?, ?, ?)'
        );
        return $s->execute([$SFN, $SLN, $username, $hash, $role]);
    }

    public function update(int $id, string $SFN, string $SLN, string $username, string $role, string $password = ''): bool {
        if ($password) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $s = $this->db->prepare(
                'UPDATE staff SET SFN=?, SLN=?, username=?, role=?, password=? WHERE staff_id=?'
            );
            return $s->execute([$SFN, $SLN, $username, $role, $hash, $id]);
        }
        $s = $this->db->prepare(
            'UPDATE staff SET SFN=?, SLN=?, username=?, role=? WHERE staff_id=?'
        );
        return $s->execute([$SFN, $SLN, $username, $role, $id]);
    }

    public function delete(int $id): bool {
        $s = $this->db->prepare('DELETE FROM staff WHERE staff_id = ?');
        return $s->execute([$id]);
    }

    public function countAll(): int {
        return (int)$this->db->query('SELECT COUNT(*) FROM staff')->fetchColumn();
    }

    public static function fullName(string $SFN, string $SLN): string {
        return trim($SFN . ' ' . $SLN);
    }
}
