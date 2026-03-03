<?php
declare(strict_types=1);

final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $config = require __DIR__ . '/../config/config.php';
        require_once __DIR__ . '/../config/database.php';

        self::$pdo = create_pdo($config);
        return self::$pdo;
    }
}

