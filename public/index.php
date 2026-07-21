<?php

if (php_sapi_name() === 'cli-server') {
    $path = __DIR__ . parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

    if (is_file($path)) {
        return false;
    }
}

session_start();

spl_autoload_register(function ($class) {
    $prefix = 'App\\';

    if (strpos($class, $prefix) === 0) {
        $relativeClass = substr($class, strlen($prefix));
        $file = __DIR__ . '/../app/' . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require $file;
        }
    }
});

require_once __DIR__ . '/../app/Helpers/helpers.php';

use App\Core\Router;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\ShopController;
use App\Controllers\Admin\ProductController;
$router = new Router();

$router->get('/', [AuthController::class, 'login']);

$router->get('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/login', [AuthController::class, 'handleLogin']);
$router->get('/admin/logout', [AuthController::class, 'logout']);

$router->get('/admin/dashboard', [DashboardController::class, 'index']);

$router->get('/admin/categories', [CategoryController::class, 'index']);
$router->post('/admin/categories/store', [CategoryController::class, 'store']);
$router->get('/admin/categories/delete', [CategoryController::class, 'delete']);


$router->get('/admin/shops', [ShopController::class, 'index']);
$router->post('/admin/shops/store', [ShopController::class, 'store']);
$router->get('/admin/shops/delete', [ShopController::class, 'delete']);

$router->get('/admin/products', [ProductController::class, 'index']);
$router->post('/admin/products/store', [ProductController::class, 'store']);
$router->get('/admin/products/delete', [ProductController::class, 'delete']);

$router->dispatch();


