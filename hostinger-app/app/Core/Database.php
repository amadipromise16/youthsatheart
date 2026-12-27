<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $cfg = (array)config('database', []);
        $driver = (string)($cfg['driver'] ?? 'mysql');

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            if ($driver === 'sqlite') {
                $path = (string)($cfg['sqlite_path'] ?? ':memory:');
                self::$instance = new PDO('sqlite:' . $path, null, null, $options);
                self::$instance->exec('PRAGMA foreign_keys = ON;');
            } else {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    (string)($cfg['host'] ?? '127.0.0.1'),
                    (int)($cfg['port'] ?? 3306),
                    (string)($cfg['database'] ?? ''),
                    (string)($cfg['charset'] ?? 'utf8mb4')
                );
                self::$instance = new PDO(
                    $dsn,
                    (string)($cfg['username'] ?? ''),
                    (string)($cfg['password'] ?? ''),
                    $options
                );
                self::$instance->exec("SET sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
            }
        } catch (PDOException $exception) {
            Logger::error('Database connection failed', ['driver' => $driver]);
            throw new RuntimeException('Service temporarily unavailable.');
        }

        return self::$instance;
    }

    public static function setConnection(?PDO $pdo): void
    {
        self::$instance = $pdo;
    }

    public static function isConfigured(): bool
    {
        $driver = (string)config('database.driver', 'mysql');
        if ($driver === 'sqlite') {
            return true;
        }
        return (string)config('database.database', '') !== ''
            && (string)config('database.username', '') !== '';
    }

    /**
     * Execute multiple database operations atomically inside a transaction.
     *
     * @template T
     * @param callable(PDO):T $callback
     * @return T
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
