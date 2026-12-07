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

$router->group('', function (Router $router) {
    $product = new ProductController();
    $router->get('/mes-produits', [$product, 'mesProduits']);
    $router->get('/produits/nouveau', [$product, 'nouveau']);
    $router->post('/produits/nouveau', [$product, 'nouveau']);
    $router->get('/produit/@id:[0-9]+/modifier', [$product, 'modifier']);
    $router->post('/produit/@id:[0-9]+/modifier', [$product, 'modifier']);
    $router->post('/produit/@id:[0-9]+/supprimer', [$product, 'supprimer']);
}, [SecurityHeadersMiddleware::class, AuthMiddleware::class]);

$router->group('/admin', function (Router $router) {
    $router->get('/utilisateurs', [new AdminController(), 'utilisateurs']);
}, [SecurityHeadersMiddleware::class, AuthMiddleware::class, AdminMiddleware::class]);

$app->map('notFound', function () use ($app) {
    if (str_starts_with($app->request()->url, '/api/')) {
        $app->jsonHalt(['erreur' => 'Ressource introuvable'], 404);
    }
    $app->response()->status(404);
    $app->render('404');
});
