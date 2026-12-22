<?php
/*
 * Name:       Dang Minh Tam
 * Student ID: 24070614
 * Assignment: Homework 12-15 - Product Management System + auth + security hardening + jQuery/AJAX
 * Date:       2026-12-06
 *
 * Front controller: the single entry point. Boots the app, registers the autoloader and the
 * routes (product/category routes require login), restores the login (session or remember-me cookie),
 * then lets the Router dispatch the request.
 */
declare(strict_types=1);

use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\ProductController;
use App\Controllers\UserController;
use App\Core\Auth;
use App\Core\Router;
use App\Core\Security;

error_reporting(E_ALL);
ini_set('display_errors', '0');      // never show raw PHP/SQL errors to users
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Session cookie hardening: not readable by JavaScript, not sent cross-site, HTTPS-only when served over HTTPS.
ini_set('session.use_strict_mode', '1');      // reject session ids the server never issued
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_name('product_app_session');   // separate from other apps on the same localhost (e.g. contact_manager)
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
require BASE_PATH . '/app/core/helpers.php';   // plain functions (e(), url(), money(), flash, csrf_field)

Security::sendHeaders();   // on every response: nosniff, DENY framing, CSP, referrer policy, XSS filter

// Last resort for unexpected errors (e.g. database down): log it, show a friendly page.
set_exception_handler(static function (Throwable $e): void {
    error_log('Unhandled ' . get_class($e) . ': ' . $e->getMessage());
    if (Router::isApi(Router::currentPath())) {
        json_response(500, ['success' => false, 'errors' => (object) [], 'message' => 'Something went wrong. Please try again.']);
        return;
    }
    http_response_code(500);
    echo 'Something went wrong. Please make sure sql/schema.sql was imported and config/database.php is correct.';
});

Auth::boot();   // idle timeout / browser check, then auto-login from the remember-me cookie

$router = new Router();
$router->get('/login', AuthController::class, 'showLogin', Router::GUEST);
$router->post('/login', AuthController::class, 'login', Router::GUEST);
$router->get('/register', AuthController::class, 'showRegister', Router::GUEST);
$router->post('/register', AuthController::class, 'register', Router::GUEST);
$router->post('/logout', AuthController::class, 'logout');

$router->get('/profile', UserController::class, 'profile');
$router->post('/profile/email', UserController::class, 'updateEmail');
$router->get('/password', UserController::class, 'showChangePassword');
$router->post('/password', UserController::class, 'changePassword');

// Everything below requires login (Router::AUTH is the default).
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

// JSON API used by public/js/app.js (Homework 15). Login required; POST/DELETE need the CSRF token.
$router->get('/api/products', ApiController::class, 'products');          // ?search=&category_id=&page=
$router->post('/api/products', ApiController::class, 'store');            // multipart form (image upload)
$router->delete('/api/products/{id}', ApiController::class, 'destroy');
$router->get('/api/categories', ApiController::class, 'categories');

$router->dispatch($_SERVER['REQUEST_METHOD'], Router::currentPath());
