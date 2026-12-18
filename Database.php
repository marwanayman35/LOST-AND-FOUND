<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Design pattern: SINGLETON
 *
 * The whole application shares exactly one database connection per request.
 * The constructor is private, so the only way to get the connection is
 * Database::getInstance()->pdo().
 */
final class Database
{
    private static ?Database $instance = null;

    private PDO $pdo;

    private function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** The one shared instance; it connects to MySQL the first time it is asked for. */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self(self::connect());
        }

        return self::$instance;
    }

    /** Use another connection instead of MySQL (the tests use an in-memory SQLite database). */
    public static function useConnection(PDO $pdo): void
    {
        self::$instance = new self($pdo);
    }

    /** Forget the shared instance (used between tests). */
    public static function reset(): void
    {
        self::$instance = null;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    private static function connect(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            Config::get('db.host'),
            Config::get('db.name'),
            Config::get('db.charset', 'utf8mb4')
        );

        try {
            return new PDO($dsn, Config::get('db.user'), Config::get('db.pass'), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $error) {
            throw new RuntimeException(
                'Database connection failed. Is MySQL running, and was database/lost_found_db.sql imported?',
                0,
                $error
            );
        }
    }

    // A singleton must not be copied
    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new RuntimeException('The database singleton cannot be unserialized.');
    }
}
