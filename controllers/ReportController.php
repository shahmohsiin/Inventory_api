<?php
declare(strict_types=1);

final class ReportController
{
    public function __construct(private ProductModel $products) {}

    public function lowStock(Request $request): void
    {
        $threshold = $request->queryInt('threshold', 10);
        if ($threshold < 0) {
            Response::error('Validation failed', 400, ['threshold' => 'must be >= 0']);
        }

        $rows = $this->products->lowStockReport($threshold);
        Response::success([
            'threshold' => $threshold,
            'count' => count($rows),
            'products' => array_map(static function (array $p): array {
                $p['id'] = (int)$p['id'];
                $p['current_stock'] = (int)$p['current_stock'];
                return $p;
            }, $rows),
        ]);
    }
}

