<?php

/*
 * index.php - the FRONT CONTROLLER
 * Every request to the MVC application comes here (see the two .htaccess files).
 * It prepares the app, loads the routes and lets the Router call the right controller.
 */

declare(strict_types=1);

use App\Core\Config;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

require __DIR__ . '/../app/bootstrap.php';

Session::start();

$router = new Router();
require __DIR__ . '/../app/routes.php';

try {
    $router->dispatch(Request::fromGlobals((string) Config::get('app.base_url', '/')));
} catch (Throwable $error) {
    // While developing, show the real error; on a real server, show a friendly page
    if (Config::get('app.debug')) {
        throw $error;
    }

    error_log((string) $error);
    http_response_code(500);
    View::render('errors/error', [
        'pageTitle' => 'Error',
        'status'    => 500,
        'message'   => 'Something went wrong. Please try again later.',
    ]);
}
