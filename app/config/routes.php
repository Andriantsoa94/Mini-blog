<?php

use app\controllers\ApiExampleController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;
use app\models\ProductModel;
use app\controllers\ProductController;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function (Router $router) {

		$controller = new ProductController();
		$router->get('/', [$controller, 'allProducts']);
		$router->get('/produit/@id', [$controller, 'produit']);


	// $router->group('/api', function () use ($router) {
	// 	$router->get('/users', [ApiExampleController::class, 'getUsers']);
	// 	$router->get('/users/@id:[0-9]', [ApiExampleController::class, 'getUser']);
	// 	$router->post('/users/@id:[0-9]', [ApiExampleController::class, 'updateUser']);
	// });

}, [SecurityHeadersMiddleware::class]);