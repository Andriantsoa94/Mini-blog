<?php
$ds = DIRECTORY_SEPARATOR;
require __DIR__ . '/../vendor/autoload.php';

$app = Flight::app();
$app->path(__DIR__ . $ds . '..');
$router = $app->router();
require __DIR__ . '/../app/config/routes.php';

$publiques = ['/login', '/register', '/logout', '/mot-de-passe-oublie', '/reinitialiser/@token:[0-9a-f]{64}'];
$auth      = ['app\middlewares\AuthMiddleware', 'app\middlewares\ApiAuthMiddleware', 'app\middlewares\RequireValidTokenMiddleware'];

$erreurs = 0;
foreach ($router->getRoutes() as $route) {
    $ecriture = array_diff($route->methods, ['GET', 'HEAD', 'OPTIONS']) !== [];
    $admin    = str_starts_with($route->pattern, '/admin');
    if (in_array('POST', $route->methods, true) && !in_array('app\middlewares\CsrfMiddleware', $route->middleware, true)) {
        echo 'SANS CSRF : POST ' . $route->pattern . PHP_EOL;
        $erreurs++;
    }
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
