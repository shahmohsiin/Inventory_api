<?php
declare(strict_types=1);

final class StockController
{
    public function __construct(
        private PDO $pdo,
        private ProductModel $products,
        private StockMovementModel $movements
    ) {}

    public function add(Request $request): void
    {
        $body = $request->json();
        $errors = [];

        [$sku, $e1] = Validation::requireString($body, 'sku', 64);
        if ($e1) { $errors['sku'] = $e1; }

        [$qty, $e2] = Validation::requireInt($body, 'quantity', 1);
        if ($e2) { $errors['quantity'] = $e2; }

        if ($errors !== []) {
            Response::error('Validation failed', 400, $errors);
        }

        try {
            $this->pdo->beginTransaction();

            $product = $this->products->findBySkuForUpdate($sku);
            if ($product === null) {
                $this->pdo->rollBack();
                Response::error('Product not found', 404);
            }

            $this->products->addStockById((int)$product['id'], $qty);
            $this->movements->insert((int)$product['id'], 'IN', $qty);

            $updated = $this->products->findBySku($sku);
            $this->pdo->commit();

            Response::success([
                'sku' => $sku,
                'added' => $qty,
                'current_stock' => (int)($updated['current_stock'] ?? ((int)$product['current_stock'] + $qty)),
            ]);
        } catch (PDOException $ex) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Response::error('Database error', 500);
        }
    }

    public function deduct(Request $request): void
    {
        $body = $request->json();
        $errors = [];

        [$sku, $e1] = Validation::requireString($body, 'sku', 64);
        if ($e1) { $errors['sku'] = $e1; }

        [$qty, $e2] = Validation::requireInt($body, 'quantity', 1);
        if ($e2) { $errors['quantity'] = $e2; }

        if ($errors !== []) {
            Response::error('Validation failed', 400, $errors);
        }

        try {
            $this->pdo->beginTransaction();

            // Required: SELECT ... FOR UPDATE
            $product = $this->products->findBySkuForUpdate($sku);
            if ($product === null) {
                $this->pdo->rollBack();
                Response::error('Product not found', 404);
            }

            $current = (int)$product['current_stock'];
            if ($current < $qty) {
                // Required: rollback if insufficient stock
                $this->pdo->rollBack();
                Response::error('Insufficient stock', 409, [
                    'sku' => $sku,
                    'current_stock' => $current,
                    'requested' => $qty,
                ]);
            }

            $this->products->deductStockById((int)$product['id'], $qty);
            $this->movements->insert((int)$product['id'], 'OUT', $qty);

            $updated = $this->products->findBySku($sku);
            $this->pdo->commit();

            Response::success([
                'sku' => $sku,
                'deducted' => $qty,
                'current_stock' => (int)($updated['current_stock'] ?? ($current - $qty)),
            ]);
        } catch (PDOException $ex) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Response::error('Database error', 500);
        }
    }
}

