<?php
declare(strict_types=1);

// Dependencies
$pdo = Db::pdo();
$products = new ProductModel($pdo);
$movements = new StockMovementModel($pdo);

$productController = new ProductController($pdo, $products, $movements);
$stockController = new StockController($pdo, $products, $movements);
$reportController = new ReportController($products);

// Routes
$router->add('POST', '/product/create', fn(Request $req) => $productController->create($req));

$router->add('POST', '/stock/add', fn(Request $req) => $stockController->add($req));
$router->add('POST', '/stock/deduct', fn(Request $req) => $stockController->deduct($req));

$router->add('GET', '/report/low-stock', fn(Request $req) => $reportController->lowStock($req));

