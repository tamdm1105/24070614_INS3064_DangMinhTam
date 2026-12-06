<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Singleton that owns the one PDO connection of a request.
 * Private constructor + no cloning/unserializing => only getInstance() can hand it out.
 */
final class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    private function __construct()
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';
        $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
        $this->connection = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real server-side prepared statements
        ]);
    }

    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new \LogicException('Cannot unserialize a singleton.');
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}
