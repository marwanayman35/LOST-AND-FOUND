<?php

/*
 * routes.php
 * Every address of the MVC application and the controller method that handles it.
 * Add the routes of each page you move to MVC here.
 *
 * Variable: $router (App\Core\Router), created in public/index.php
 */

use App\Controllers\Admin\ActivityController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ItemController as AdminItemController;
use App\Controllers\Admin\LocationController;
use App\Controllers\Admin\MenuController;
use App\Controllers\Admin\UserController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\ItemController;
use App\Controllers\NotificationController;

/** @var App\Core\Router $router */

$router->get('/', [HomeController::class, 'index']);

// ---- Authentication ----
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);

// ---- Items ----
// "/items/create" is listed before "/items/{id}" (the Router tries routes in this order)
$router->get('/search', [ItemController::class, 'search']);
$router->get('/my-items', [ItemController::class, 'mine']);
$router->get('/items/create', [ItemController::class, 'create']);
$router->post('/items', [ItemController::class, 'store']);
$router->get('/items/{id}', [ItemController::class, 'show']);
$router->get('/items/{id}/edit', [ItemController::class, 'edit']);
$router->post('/items/{id}', [ItemController::class, 'update']);
$router->post('/items/{id}/delete', [ItemController::class, 'destroy']);
$router->post('/items/{id}/resolve', [ItemController::class, 'resolve']);

// ---- Notifications (written by the Observer listeners) ----
$router->get('/notifications', [NotificationController::class, 'index']);

// ---- Admin: dashboard, items, users, activity log ----
$router->get('/admin', [DashboardController::class, 'home']);
$router->get('/admin/dashboard', [DashboardController::class, 'index']);
$router->get('/admin/items', [AdminItemController::class, 'index']);
$router->post('/admin/items/{id}/verify', [AdminItemController::class, 'verify']);
$router->post('/admin/items/{id}/reject', [AdminItemController::class, 'reject']);
$router->get('/admin/users', [UserController::class, 'index']);
$router->post('/admin/users/{id}/toggle', [UserController::class, 'toggle']);
$router->get('/admin/activity', [ActivityController::class, 'index']);

// ---- Admin: categories and locations (CRUD, both use LookupController) ----
$lookupLists = ['categories' => CategoryController::class, 'locations' => LocationController::class];
foreach ($lookupLists as $list => $controller) {
    $router->get("/admin/{$list}", [$controller, 'index']);
    $router->post("/admin/{$list}", [$controller, 'store']);
    $router->post("/admin/{$list}/{id}", [$controller, 'update']);
    $router->post("/admin/{$list}/{id}/delete", [$controller, 'destroy']);
}

// ---- Admin: dynamic menu (CRUD) ----
$router->get('/admin/menus', [MenuController::class, 'index']);
$router->get('/admin/menus/create', [MenuController::class, 'create']);
$router->post('/admin/menus', [MenuController::class, 'store']);
$router->get('/admin/menus/{id}/edit', [MenuController::class, 'edit']);
$router->post('/admin/menus/{id}', [MenuController::class, 'update']);
$router->post('/admin/menus/{id}/delete', [MenuController::class, 'destroy']);
