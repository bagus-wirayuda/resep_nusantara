<?php
declare(strict_types=1);
namespace App\Core;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function connect(bool $selectDatabase = true): PDO
    {
        $c = require ROOT . '/config/app.php';
        $d = $c['db'];
        $dsn = "mysql:host={$d['host']};port={$d['port']};charset=utf8mb4";
        if ($selectDatabase) {
            $dsn .= ';dbname=' . $d['name'];
        }
        $connection = new PDO($dsn, $d['user'], $d['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $connection->exec("SET time_zone = '+08:00'");
        return $connection;
    }

    public static function connection(): PDO
    {
        return self::$connection ??= self::connect();
    }

    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::query($sql, $params)->fetch() ?: null;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        return self::query($sql, $params)->fetchColumn();
    }

    public static function transaction(callable $work): mixed
    {
        $db = self::connection();
        $db->beginTransaction();
        try {
            $value = $work($db);
            $db->commit();
            return $value;
        } catch (\Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }
}
