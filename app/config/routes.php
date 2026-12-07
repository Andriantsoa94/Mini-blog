<?php

use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\AuthMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\RequireValidTokenMiddleware;
use app\models\LoginModel;
use app\middlewares\AdminMiddleware;
use app\middlewares\ApiAuthMiddleware;
use app\controllers\ApiProductController;
use app\controllers\AdminController;
use app\controllers\ProfilController;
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
}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);

$router->group('', function (Router $router) {
    $product = new ProductController();
    $router->get('/mes-produits', [$product, 'mesProduits']);
    $profil = new ProfilController();
    $router->get('/profil', [$profil, 'afficher']);
    $router->post('/profil/mot-de-passe', [$profil, 'changerMotDePasse']);
    $router->get('/produits/nouveau', [$product, 'nouveau']);
    $router->post('/produits/nouveau', [$product, 'nouveau']);
    $router->get('/produit/@id:[0-9]+/modifier', [$product, 'modifier']);
    $router->post('/produit/@id:[0-9]+/modifier', [$product, 'modifier']);
    $router->get('/produit/@id:[0-9]+/supprimer', [$product, 'confirmerSuppression']);
    $router->post('/produit/@id:[0-9]+/supprimer', [$product, 'supprimer']);
}, [SecurityHeadersMiddleware::class, RequireValidTokenMiddleware::class, AuthMiddleware::class, CsrfMiddleware::class]);

$router->group('/admin', function (Router $router) {
    $admin = new AdminController();
    $router->get('', [$admin, 'tableauDeBord']);
    $router->get('/utilisateurs', [$admin, 'utilisateurs']);
    $router->get('/corbeille', [$admin, 'corbeille']);
    $router->post('/corbeille/@id:[0-9]+/restaurer', [$admin, 'restaurer']);
    $router->get('/corbeille/@id:[0-9]+/supprimer', [$admin, 'confirmerSuppressionDefinitive']);
    $router->post('/corbeille/@id:[0-9]+/supprimer', [$admin, 'supprimerDefinitivement']);
}, [SecurityHeadersMiddleware::class, RequireValidTokenMiddleware::class, AuthMiddleware::class, AdminMiddleware::class, CsrfMiddleware::class]);

$router->group('/api', function (Router $router) use ($app) {
    $router->get('/profil', function () use ($app) {
        $userId = $app->get('auth_user_id');
        $user   = (new LoginModel($app->db()))->getUserById($userId);
        $app->json(['user_id' => $userId, 'nom' => $user['nom'] ?? null, 'role' => $user['role'] ?? null]);
    });
}, [RequireValidTokenMiddleware::class]);

$app->map('notFound', function () use ($app) {
    if (str_starts_with($app->request()->url, '/api/')) {
        $app->jsonHalt(['erreur' => 'Ressource introuvable'], 404);
    }
    $app->response()->status(404);
    $app->render('404');
});
