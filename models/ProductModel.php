<?php
declare(strict_types=1);

final class ProductModel
{
    public function __construct(private PDO $pdo) {}

    public function create(string $name, string $sku, int $initialStock): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (name, sku, current_stock, created_at)
             VALUES (:name, :sku, :stock, NOW())'
        );
        $stmt->execute([
            ':name' => $name,
            ':sku' => $sku,
            ':stock' => $initialStock,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function findBySku(string $sku): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE sku = :sku LIMIT 1');
        $stmt->execute([':sku' => $sku]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function findBySkuForUpdate(string $sku): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE sku = :sku LIMIT 1 FOR UPDATE');
        $stmt->execute([':sku' => $sku]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function addStockById(int $productId, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET current_stock = current_stock + :qty WHERE id = :id'
        );
        $stmt->execute([':qty' => $quantity, ':id' => $productId]);
    }

    public function deductStockById(int $productId, int $quantity): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET current_stock = current_stock - :qty WHERE id = :id'
        );
        $stmt->execute([':qty' => $quantity, ':id' => $productId]);
    }

    public function lowStockReport(int $threshold): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, sku, current_stock, created_at
             FROM products
             WHERE current_stock < :threshold
             ORDER BY current_stock ASC, id ASC'
        );
        $stmt->execute([':threshold' => $threshold]);
        return $stmt->fetchAll();
    }
}

