<?php
/*
 * Name:       Dang Minh Tam
 * Student ID: 24070614
 * Assignment: Homework 11 - Programming Techniques (Contact Manager, OOP + MVC)
 * Date:       2026-12-06
 *
 * Front controller: the single entry point. Boots the app, registers the autoloader and routes,
 * then lets the Router hand the request to ContactController.
 */
declare(strict_types=1);

use App\Controllers\ContactController;
use App\Core\Router;

error_reporting(E_ALL);
ini_set('display_errors', '0');      // never show raw PHP/SQL errors to users
date_default_timezone_set('Asia/Ho_Chi_Minh');
session_start();

define('BASE_PATH', dirname(__DIR__));

// PSR-4 style autoloader: App\Core\Router => app/core/Router.php, App\Controllers\X => app/controllers/X.php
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
require BASE_PATH . '/app/core/helpers.php';   // plain functions (e(), url(), flash, csrf), not classes

// Last resort for unexpected errors (e.g. database down): log it, show a friendly page.
set_exception_handler(static function (Throwable $e): void {
    error_log('Unhandled ' . get_class($e) . ': ' . $e->getMessage());
    http_response_code(500);
    echo 'Something went wrong. Please make sure setup.sql was imported and config/database.php is correct.';
});

$router = new Router();
$router->get('/', ContactController::class, 'index');
$router->get('/create', ContactController::class, 'create');
$router->post('/store', ContactController::class, 'store');
$router->get('/edit', ContactController::class, 'edit');        // /edit?id=3
$router->post('/update', ContactController::class, 'update');
$router->get('/delete', ContactController::class, 'delete');    // /delete?id=3 -> confirmation page
$router->post('/delete', ContactController::class, 'delete');   // confirmed -> delete

$router->dispatch($_SERVER['REQUEST_METHOD'], Router::currentPath());
