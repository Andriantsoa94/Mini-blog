<?php

use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\AuthMiddleware;
use flight\Engine;
use flight\net\Router;
use app\controllers\ProductController;
use app\controllers\LoginController;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// Pages publiques
$router->group('', function (Router $router) {
		$login = new LoginController();
		$router->get('/login', [$login, 'login']);
		$router->post('/login', [$login, 'login']);
		$router->get('/register', [$login, 'register']);
		$router->post('/register', [$login, 'register']);
		$router->get('/logout', [$login, 'logout']);

		$product = new ProductController();
		$router->get('/', [$product, 'allProducts']);
		$router->get('/produit/@id', [$product, 'produit']);
}, [SecurityHeadersMiddleware::class]);

// Pages protégées : connexion obligatoire + vérification de l'expiration
$router->group('', function (Router $router) {
}, [SecurityHeadersMiddleware::class, AuthMiddleware::class]);

// Toute adresse inconnue affiche une page 404 claire au lieu d'une erreur brute
$app->map('notFound', function () use ($app) {
	$app->response()->status(404);
	$app->render('404');
});
