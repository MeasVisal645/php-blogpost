<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $path = getenv('DB_PATH') ?: 'storage/database.sqlite';
            if ($path !== ':memory:' && !str_starts_with($path, '/')) {
                $path = dirname(__DIR__) . '/' . $path;
            }
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo = $pdo;
            self::migrate($pdo);
        }
        return self::$pdo;
    }

    public static function migrate(PDO $pdo): void
    {
        $pdo->exec((string)file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }
}
