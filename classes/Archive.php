<?php
// classes/Archive.php

class Archive {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // Check if archive table exists before any operation
    private function tableExists(): bool {
        try {
            $result = $this->db->query("SHOW TABLES LIKE 'archive'")->fetchAll();
            return !empty($result);
        } catch (Throwable $e) {
            return false;
        }
    }

    // Move a record into the archive table, then delete from source
    public function archiveRecord(string $type, int $originalId, array $data, int $deletedBy): bool {
        if (!$this->tableExists()) return false;

        try {
            $this->db->beginTransaction();

            $s = $this->db->prepare(
                'INSERT INTO archive (record_type, original_id, record_data, deleted_by)
                 VALUES (?, ?, ?, ?)'
            );
            $s->execute([$type, $originalId, json_encode($data), $deletedBy]);

            $table = $this->sourceTable($type);
            $pkCol = $this->sourcePK($type);
            $this->db->prepare("DELETE FROM {$table} WHERE {$pkCol} = ?")->execute([$originalId]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    // Restore a record back to its original table
    public function restore(int $archiveId): bool {
        if (!$this->tableExists()) return false;

        $row = $this->getById($archiveId);
        if (!$row) return false;

        $data  = json_decode($row['record_data'], true);
        $type  = $row['record_type'];
        $table = $this->sourceTable($type);
        $pkCol = $this->sourcePK($type);

        try {
            $this->db->beginTransaction();

            $cols    = array_keys($data);
            $places  = array_fill(0, count($cols), '?');
            $updates = array_map(fn($c) => "{$c}=VALUES({$c})", $cols);

            $sql = "INSERT INTO {$table} (" . implode(',', $cols) . ")
                    VALUES (" . implode(',', $places) . ")
                    ON DUPLICATE KEY UPDATE " . implode(', ', $updates);

            $this->db->prepare($sql)->execute(array_values($data));

            // If product, ensure stock row exists
            if ($type === 'product') {
                $pid = $data[$pkCol];
                $exists = $this->db->prepare('SELECT 1 FROM stock WHERE product_id=?');
                $exists->execute([$pid]);
                if (!$exists->fetchColumn()) {
                    $this->db->prepare('INSERT INTO stock (product_id, quantity) VALUES (?,0)')
                             ->execute([$pid]);
                }
            }

            $this->db->prepare('DELETE FROM archive WHERE archive_id=?')->execute([$archiveId]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    // Permanently delete from archive
    public function permanentDelete(int $archiveId): bool {
        if (!$this->tableExists()) return false;
        try {
            return $this->db->prepare('DELETE FROM archive WHERE archive_id=?')->execute([$archiveId]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function getAll(?string $type = null): array {
        if (!$this->tableExists()) return [];
        try {
            if ($type) {
                $s = $this->db->prepare(
                    'SELECT a.*, CONCAT(st.SFN," ",st.SLN) AS deleted_by_name
                     FROM archive a
                     LEFT JOIN staff st ON st.staff_id = a.deleted_by
                     WHERE a.record_type = ?
                     ORDER BY a.deleted_at DESC'
                );
                $s->execute([$type]);
            } else {
                $s = $this->db->query(
                    'SELECT a.*, CONCAT(st.SFN," ",st.SLN) AS deleted_by_name
                     FROM archive a
                     LEFT JOIN staff st ON st.staff_id = a.deleted_by
                     ORDER BY a.deleted_at DESC'
                );
            }
            return $s->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getById(int $id): array|false {
        if (!$this->tableExists()) return false;
        try {
            $s = $this->db->prepare('SELECT * FROM archive WHERE archive_id=?');
            $s->execute([$id]);
            return $s->fetch();
        } catch (Throwable $e) {
            return false;
        }
    }

    public function countAll(): int {
        if (!$this->tableExists()) return 0;
        try {
            return (int)$this->db->query('SELECT COUNT(*) FROM archive')->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function sourceTable(string $type): string {
        return match($type) {
            'product'  => 'products',
            'supplier' => 'suppliers',
            'staff'    => 'staff',
            default    => throw new \InvalidArgumentException("Unknown type: $type"),
        };
    }

    private function sourcePK(string $type): string {
        return match($type) {
            'product'  => 'product_id',
            'supplier' => 'supplier_id',
            'staff'    => 'staff_id',
            default    => throw new \InvalidArgumentException("Unknown type: $type"),
        };
    }
}
