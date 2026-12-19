<?php
/*
 * Dang Minh Tam (24070614) - Homework 12 - 2026-12-06
 * Database settings. Defaults match XAMPP (root, empty password); environment variables override them for testing.
 */
return [
    'host'    => getenv('DB_HOST') ?: 'localhost',
    'dbname'  => getenv('DB_NAME') ?: 'product_app',
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') ?: '',
    'charset' => 'utf8mb4',
];
