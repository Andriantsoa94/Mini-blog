<?php
/**
 * Vérifie qu'aucune route n'a été oubliée : toute route qui modifie des données
 * (POST, PUT, PATCH, DELETE) ainsi que toute route /admin doit passer par un
 * middleware d'authentification.
 *
 * Usage : php tests/verifier-routes.php   (code de sortie 1 si une route est exposée)
 */
$ds = DIRECTORY_SEPARATOR;
require __DIR__ . '/../vendor/autoload.php';

$app = Flight::app();
$app->path(__DIR__ . $ds . '..');
$router = $app->router();
require __DIR__ . '/../app/config/routes.php';

// Routes d'écriture volontairement publiques
$publiques = ['/login', '/register'];
$auth      = ['app\middlewares\AuthMiddleware', 'app\middlewares\ApiAuthMiddleware'];

$erreurs = 0;
foreach ($router->getRoutes() as $route) {
    $ecriture = array_diff($route->methods, ['GET', 'HEAD', 'OPTIONS']) !== [];
    $admin    = str_starts_with($route->pattern, '/admin');
    if ((!$ecriture && !$admin) || in_array($route->pattern, $publiques, true)) {
        continue;
    }
    if (array_intersect($route->middleware, $auth) === []) {
        echo 'NON PROTÉGÉE : ' . implode('|', $route->methods) . ' ' . $route->pattern . PHP_EOL;
        $erreurs++;
    }
}

echo $erreurs === 0 ? "OK : toutes les routes sensibles sont protégées.\n" : "$erreurs route(s) à protéger.\n";
exit($erreurs === 0 ? 0 : 1);
