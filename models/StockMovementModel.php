<?php
declare(strict_types=1);

final class StockMovementModel
{
    public function __construct(private PDO $pdo) {}

    public function insert(int $productId, string $type, int $quantity): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO stock_movements (product_id, type, quantity, created_at)
             VALUES (:pid, :type, :qty, NOW())'
        );
        $stmt->execute([
            ':pid' => $productId,
            ':type' => $type,
            ':qty' => $quantity,
        ]);
        return (int)$this->pdo->lastInsertId();
    }
}

