<?php

use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\AuthMiddleware;
use app\middlewares\AdminMiddleware;
use app\middlewares\ApiAuthMiddleware;
use app\controllers\ApiProductController;
use app\controllers\AdminController;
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
		$router->get('/produit/@id:[0-9]+', [$product, 'produit']);
}, [SecurityHeadersMiddleware::class]);

// Pages protégées : connexion obligatoire + vérification de l'expiration
$router->group('', function (Router $router) {
		$product = new ProductController();
		$router->get('/mes-produits', [$product, 'mesProduits']);
		$router->get('/produits/nouveau', [$product, 'nouveau']);
		$router->post('/produits/nouveau', [$product, 'nouveau']);
		$router->get('/produit/@id:[0-9]+/modifier', [$product, 'modifier']);
		$router->post('/produit/@id:[0-9]+/modifier', [$product, 'modifier']);
		$router->post('/produit/@id:[0-9]+/supprimer', [$product, 'supprimer']);
}, [SecurityHeadersMiddleware::class, AuthMiddleware::class]);

// Pages administrateur : le rôle est vérifié par le serveur, pas par l'interface
$router->group('/admin', function (Router $router) {
		$router->get('/utilisateurs', [new AdminController(), 'utilisateurs']);
}, [SecurityHeadersMiddleware::class, AuthMiddleware::class, AdminMiddleware::class]);

// API : lecture publique
$router->group('/api', function (Router $router) {
		$api = new ApiProductController();
		$router->get('/produits', [$api, 'liste']);
		$router->get('/produits/@id:[0-9]+', [$api, 'detail']);
});

// API : écriture. Le middleware est posé sur le GROUPE : une route ajoutée ici
// est protégée d'office (vérifié par tests/verifier-routes.php).
$router->group('/api', function (Router $router) {
		$api = new ApiProductController();
		$router->post('/produits', [$api, 'creer']);
		$router->delete('/produits/@id:[0-9]+', [$api, 'supprimer']);
}, [ApiAuthMiddleware::class]);

// Toute adresse inconnue affiche une page 404 claire au lieu d'une erreur brute
$app->map('notFound', function () use ($app) {
	if (str_starts_with($app->request()->url, '/api/')) {
		$app->jsonHalt(['erreur' => 'Ressource introuvable'], 404);
	}
	$app->response()->status(404);
	$app->render('404');
});
