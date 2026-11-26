<?php
declare(strict_types=1);

/**
 * Front controller. Point the web server document root at this /public directory.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Kernel;
use App\Core\Request;
use App\Core\Router;

$request = Request::capture();
$GLOBALS['__request_path'] = $request->path;

$router = new Router();
(require BASE_PATH . '/routes/web.php')($router);

(new Kernel($router))->handle($request)->send();
