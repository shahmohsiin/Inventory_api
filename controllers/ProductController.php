<?php
declare(strict_types=1);

final class ProductController
{
    public function __construct(
        private PDO $pdo,
        private ProductModel $products,
        private StockMovementModel $movements
    ) {}

    public function create(Request $request): void
    {
        $body = $request->json();
        $errors = [];

        [$name, $e1] = Validation::requireString($body, 'name', 255);
        if ($e1) { $errors['name'] = $e1; }

        [$sku, $e2] = Validation::requireString($body, 'sku', 64);
        if ($e2) { $errors['sku'] = $e2; }

        [$initial, $e3] = Validation::requireInt($body, 'initial_stock', 0);
        if ($e3) { $errors['initial_stock'] = $e3; }

        if ($errors !== []) {
            Response::error('Validation failed', 400, $errors);
        }

        try {
            $this->pdo->beginTransaction();

            $productId = $this->products->create($name, $sku, $initial);
            if ($initial > 0) {
                $this->movements->insert($productId, 'IN', $initial);
            }

            $this->pdo->commit();

            Response::success([
                'id' => $productId,
                'name' => $name,
                'sku' => $sku,
                'current_stock' => $initial,
            ], 201);
        } catch (PDOException $ex) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($ex->getCode() === '23000') {
                Response::error('SKU already exists', 409);
            }

            Response::error('Database error', 500);
        }
    }
}

