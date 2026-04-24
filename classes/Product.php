<?php
// classes/Product.php
// Matches document's product table: product_id, product_name, category, size, price
// Stock is tracked in separate 'stock' table: stock_id, product_id, quantity

class Product {
    private PDO $db;

    // Low stock threshold — fixed at 5 since no reorder_lvl column in your DB
    const LOW_STOCK_THRESHOLD = 5;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll(): array {
        return $this->db->query(
            'SELECT p.product_id, p.product_name, p.category, p.size, p.price, s.quantity
             FROM products p
             LEFT JOIN stock s ON s.product_id = p.product_id
             ORDER BY p.category, p.product_name, p.size'
        )->fetchAll();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare(
            'SELECT p.product_id, p.product_name, p.category, p.size, p.price,
                    s.quantity
             FROM products p
             LEFT JOIN stock s ON s.product_id = p.product_id
             WHERE p.product_id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getForPOS(): array {
        return $this->db->query(
            'SELECT p.product_id, p.product_name, p.category, p.size, p.price, s.quantity
             FROM products p
             LEFT JOIN stock s ON s.product_id = p.product_id
             WHERE s.quantity > 0
             ORDER BY p.category, p.product_name, p.size'
        )->fetchAll();
    }

    public function create(string $name, string $category, string $size, float $price): bool {
        try {
            $this->db->beginTransaction();

            $s = $this->db->prepare(
                'INSERT INTO products (product_name, category, size, price) VALUES (?, ?, ?, ?)'
            );
            $s->execute([$name, $category, $size, $price]);
            $pid = (int)$this->db->lastInsertId();

            // Create stock record with 0 quantity
            $this->db->prepare('INSERT INTO stock (product_id, quantity) VALUES (?, 0)')
                     ->execute([$pid]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function update(int $id, string $name, string $category, string $size, float $price, int $qty): bool {
        try {
            $this->db->beginTransaction();

            $this->db->prepare(
                'UPDATE products SET product_name=?, category=?, size=?, price=? WHERE product_id=?'
            )->execute([$name, $category, $size, $price, $id]);

            $this->db->prepare(
                'UPDATE stock SET quantity=? WHERE product_id=?'
            )->execute([$qty, $id]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function delete(int $id): bool {
        return $this->db->prepare('DELETE FROM products WHERE product_id=?')->execute([$id]);
    }

    public function countAll(): int {
        return (int)$this->db->query('SELECT COUNT(*) FROM products')->fetchColumn();
    }

    public function countLowStock(): int {
        return (int)$this->db->query(
            'SELECT COUNT(*) FROM stock WHERE quantity <= ' . self::LOW_STOCK_THRESHOLD
        )->fetchColumn();
    }

    public function getLowStock(): array {
        $threshold = self::LOW_STOCK_THRESHOLD;
        return $this->db->query(
            "SELECT p.product_id, p.product_name, p.category, p.size, s.quantity
             FROM products p
             JOIN stock s ON s.product_id = p.product_id
             WHERE s.quantity <= {$threshold}
             ORDER BY s.quantity ASC"
        )->fetchAll();
    }

    // Returns distinct categories from the products table
    public function getCategories(): array {
        return $this->db->query(
            "SELECT DISTINCT category AS name FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category"
        )->fetchAll();
    }
}