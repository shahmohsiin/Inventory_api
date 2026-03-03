<?php
declare(strict_types=1);

// Basic hardening for API responses
header('X-Content-Type-Options: nosniff');

$baseDir = dirname(__DIR__);

require_once $baseDir . '/lib/Response.php';
require_once $baseDir . '/lib/Request.php';
require_once $baseDir . '/lib/Router.php';
require_once $baseDir . '/lib/Validation.php';
require_once $baseDir . '/lib/Db.php';

require_once $baseDir . '/models/ProductModel.php';
require_once $baseDir . '/models/StockMovementModel.php';

require_once $baseDir . '/controllers/ProductController.php';
require_once $baseDir . '/controllers/StockController.php';
require_once $baseDir . '/controllers/ReportController.php';

set_exception_handler(static function (Throwable $e): void {
    // Avoid leaking details; keep consistent JSON
    Response::error('Server error', 500);
});

$router = new Router();

require_once $baseDir . '/routes/api.php';

$request = new Request();
$router->dispatch($request);

