<?php
/*
 * Name:       Dang Minh Tam
 * Student ID: 24070614
 * Assignment: Homework 10 - PHP with MySQL (Contact Manager)
 * Date:       2026-11-15
 *
 * Database settings + the one shared PDO connection. Every page requires this file.
 * Defaults match XAMPP (root, empty password); environment variables override them for testing.
 */
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');      // never show raw PHP/SQL errors to users
date_default_timezone_set('Asia/Ho_Chi_Minh');
session_start();

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'contact_manager');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

/** Returns the shared PDO connection (singleton: created once per request). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // real server-side prepared statements
            ]);
        } catch (PDOException $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit('Cannot connect to the database. Import setup.sql and check the settings in config.php.');
        }
    }
    return $pdo;
}

// Last resort for unexpected DB/PHP errors (e.g. table missing): log it, show a friendly page.
set_exception_handler(static function (Throwable $e): void {
    error_log('Unhandled ' . get_class($e) . ': ' . $e->getMessage());
    http_response_code(500);
    echo 'Something went wrong. Please make sure setup.sql was imported, then try again.';
});

require __DIR__ . '/functions.php';
