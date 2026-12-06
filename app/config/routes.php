<?php

use app\controllers\ApiExampleController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;
use app\models\ProductModel;
use app\controllers\ProductController;
use app\controllers\LoginController;

/** 
 * @var Router $router 
 * @var Engine $app
 */

$router->group('', function (Router $router) {
		$login = new LoginController();
		$router->get('/login', [$login, 'login']);
		$router->post('/login', [$login, 'login']);
		$router->get('/register', [$login, 'register']);
		$router->post('/register', [$login, 'register']);
		$router->get('/logout', [$login, 'logout']);
}, [SecurityHeadersMiddleware::class]);