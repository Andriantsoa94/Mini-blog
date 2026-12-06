<?php

use app\controllers\ApiExampleController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\AuthMiddleware;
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

$router->group('', function (Router $router) {
		// Exemple (à décommenter quand les vues liste.php / produit.php existeront) :
		// $product = new ProductController();
		// $router->get('/', [$product, 'allProducts']);
		// $router->get('/produit/@id', [$product, 'produit']);
}, [SecurityHeadersMiddleware::class, AuthMiddleware::class]);