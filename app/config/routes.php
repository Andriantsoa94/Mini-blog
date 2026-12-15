<?php

use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\CsrfMiddleware;
use app\middlewares\AuthMiddleware;
use app\middlewares\RequireValidTokenMiddleware;
use app\models\LoginModel;
use app\middlewares\AdminMiddleware;
use app\middlewares\ApiAuthMiddleware;
use app\middlewares\VerifiedMiddleware;
use app\controllers\ApiProductController;
use app\controllers\AdminController;
use app\controllers\ClientController;
use app\controllers\CategoryController;
use app\controllers\DashboardController;
use app\controllers\OrderController;
use app\controllers\PasswordResetController;
use app\controllers\PreferenceController;
use app\controllers\VerificationEmailController;
use app\controllers\ProfilController;
use flight\Engine;
use flight\net\Router;
use app\controllers\ProductController;
use app\controllers\LoginController;
use app\api\v1\CommandeControllerV1;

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
    $router->post('/logout', [$login, 'logout']);

    $reset = new PasswordResetController();
    $router->get('/mot-de-passe-oublie', [$reset, 'demande']);
    $router->post('/mot-de-passe-oublie', [$reset, 'demande']);
    $router->get('/reinitialiser/@token:[0-9a-f]{64}', [$reset, 'nouveau']);
    $router->post('/reinitialiser/@token:[0-9a-f]{64}', [$reset, 'nouveau']);

    $verification = new VerificationEmailController();
    $router->get('/verifier-email/@token:[0-9a-f]{64}', [$verification, 'verifier']);

    $product = new ProductController();
    $router->get('/', [$product, 'allProducts']);
    $router->get('/produit/@id:[0-9]+', [$product, 'produit']);
}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);

$router->group('', function (Router $router) {
    $product = new ProductController();
    $router->get('/mes-produits', [$product, 'mesProduits']);
    $router->get('/produits/nouveau', [$product, 'nouveau'])->addMiddleware(VerifiedMiddleware::class);
    $router->post('/produits/nouveau', [$product, 'nouveau'])->addMiddleware(VerifiedMiddleware::class);
    $router->get('/produit/@id:[0-9]+/modifier', [$product, 'modifier'])->addMiddleware(VerifiedMiddleware::class);
    $router->post('/produit/@id:[0-9]+/modifier', [$product, 'modifier'])->addMiddleware(VerifiedMiddleware::class);
    $router->post('/produit/@id:[0-9]+/supprimer', [$product, 'supprimer']);

    $commande = new OrderController();
    $router->get('/commandes', [$commande, 'index']);
    $router->post('/commandes/nouvelle', [$commande, 'nouvelle'])->addMiddleware(VerifiedMiddleware::class);
    $router->get('/commandes/@id:[0-9]+', [$commande, 'show']);
    $router->post('/commandes/@id:[0-9]+/lignes', [$commande, 'ajouterLigne']);
    $router->post('/commandes/@id:[0-9]+/lignes/@ligne:[0-9]+', [$commande, 'ligne']);
    $router->post('/commandes/@id:[0-9]+/statut', [$commande, 'statut'])->addMiddleware(VerifiedMiddleware::class);

    $profil = new ProfilController();
    $router->get('/profil', [$profil, 'index']);
    $router->post('/profil', [$profil, 'index']);
    $router->post('/verifier-email/renvoyer', [new VerificationEmailController(), 'renvoyer']);
}, [SecurityHeadersMiddleware::class, RequireValidTokenMiddleware::class, AuthMiddleware::class, CsrfMiddleware::class]);

// partie 2 : B
$router->group('', function (Router $router) {
    $preferences = new PreferenceController();
    $router->get('/preferences', [$preferences, 'index']);
    $router->post('/preferences', [$preferences, 'index']);
}, [SecurityHeadersMiddleware::class, RequireValidTokenMiddleware::class, AuthMiddleware::class, CsrfMiddleware::class]);

$router->group('/admin', function (Router $router) {
    $admin = new AdminController();
    $router->get('/utilisateurs', [$admin, 'utilisateurs']);
    $router->post('/utilisateurs/@id:[0-9]+/role', [$admin, 'changerRole']);
    $router->get('/tableau-de-bord', [new DashboardController(), 'index']);
    $router->get('/corbeille', [$admin, 'corbeille']);
    $router->get('/journal', [$admin, 'journal']);
    $router->post('/corbeille/@type/@id:[0-9]+/restaurer', [$admin, 'restaurer']);
    $router->post('/corbeille/@type/@id:[0-9]+/supprimer-definitivement', [$admin, 'supprimerDefinitivement']);

    $client = new ClientController();
    $router->get('/clients', [$client, 'index']);
    $router->get('/clients/nouveau', [$client, 'form']);
    $router->post('/clients/nouveau', [$client, 'form']);
    $router->get('/clients/@id:[0-9]+', [$client, 'show']);
    $router->get('/clients/@id:[0-9]+/modifier', [$client, 'form']);
    $router->post('/clients/@id:[0-9]+/modifier', [$client, 'form']);
    $router->get('/clients/@id:[0-9]+/supprimer', [$client, 'delete']);
    $router->post('/clients/@id:[0-9]+/supprimer', [$client, 'delete']);

    $categorie = new CategoryController();
    $router->get('/categories', [$categorie, 'index']);
    $router->get('/categories/nouveau', [$categorie, 'form']);
    $router->post('/categories/nouveau', [$categorie, 'form']);
    $router->get('/categories/@id:[0-9]+/modifier', [$categorie, 'form']);
    $router->post('/categories/@id:[0-9]+/modifier', [$categorie, 'form']);
    $router->get('/categories/@id:[0-9]+/supprimer', [$categorie, 'delete']);
    $router->post('/categories/@id:[0-9]+/supprimer', [$categorie, 'delete']);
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

$router->group('/api/v1', function (Router $router) {
    $router->post('/commandes', [CommandeControllerV1::class, 'creer']);
    $router->put('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
    $router->delete('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
});
