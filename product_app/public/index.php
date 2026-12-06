<?php
/*
 * Name:       Dang Minh Tam
 * Student ID: 24070614
 * Assignment: Homework 12 - Web Application Development (Product Management System)
 * Date:       2026-12-06
 *
 * Front controller: the single entry point. Boots the app, registers the autoloader and the
 * product + category routes, then lets the Router dispatch the request.
 */
declare(strict_types=1);

use App\Controllers\CategoryController;
use App\Controllers\ProductController;
use App\Core\Router;

error_reporting(E_ALL);
ini_set('display_errors', '0');      // never show raw PHP/SQL errors to users
date_default_timezone_set('Asia/Ho_Chi_Minh');
session_start();

define('BASE_PATH', dirname(__DIR__));

// Autoloader: App\Core\Router => app/core/Router.php, App\Controllers\X => app/controllers/X.php
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $parts = explode('\\', substr($class, 4));
    $name  = array_pop($parts);
    $file  = BASE_PATH . '/app/' . strtolower(implode('/', $parts)) . '/' . $name . '.php';
    if (is_file($file)) {
        require $file;
    }
});
require BASE_PATH . '/app/core/helpers.php';   // plain functions (e(), url(), money(), flash, csrf)

// Last resort for unexpected errors (e.g. database down): log it, show a friendly page.
set_exception_handler(static function (Throwable $e): void {
    error_log('Unhandled ' . get_class($e) . ': ' . $e->getMessage());
    http_response_code(500);
    echo 'Something went wrong. Please make sure sql/schema.sql was imported and config/database.php is correct.';
});

$router = new Router();
$router->get('/', ProductController::class, 'index');

$router->get('/products', ProductController::class, 'index');           // ?q=&category_id=&page=
$router->get('/products/show', ProductController::class, 'show');       // ?id=
$router->get('/products/create', ProductController::class, 'create');
$router->post('/products/store', ProductController::class, 'store');
$router->get('/products/edit', ProductController::class, 'edit');       // ?id=
$router->post('/products/update', ProductController::class, 'update');
$router->get('/products/delete', ProductController::class, 'delete');   // ?id= -> confirmation
$router->post('/products/delete', ProductController::class, 'delete');

$router->get('/categories', CategoryController::class, 'index');
$router->get('/categories/create', CategoryController::class, 'create');
$router->post('/categories/store', CategoryController::class, 'store');
$router->get('/categories/edit', CategoryController::class, 'edit');
$router->post('/categories/update', CategoryController::class, 'update');
$router->get('/categories/delete', CategoryController::class, 'delete');
$router->post('/categories/delete', CategoryController::class, 'delete');

$router->dispatch($_SERVER['REQUEST_METHOD'], Router::currentPath());
