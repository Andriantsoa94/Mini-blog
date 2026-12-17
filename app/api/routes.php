<?php

use app\api\v1\CommandeControllerV1;
use app\api\v2\CommandeControllerV2;
use flight\net\Router;
use app\api\DeprecationMiddleware;

/** @var Router $router */
$router->group('/api/v1', function (Router $router) {
    $v1 = new CommandeControllerV1();
    $router->get('/commandes', [$v1, 'lister']);
    $router->get('/commandes/@id:[0-9]+', fn($id) => $v1->lire((int) $id));
    $router->post('/commandes', [$v1, 'creer']);
    $router->put('/commandes/@id:[0-9]+', fn($id) => $v1->modifier((int) $id));
    $router->delete('/commandes/@id:[0-9]+', fn($id) => $v1->supprimer((int) $id));
} , [new DeprecationMiddleware()]);

$router->group('/api/v2', function (Router $router) {
    $v2 = new CommandeControllerV2();
    $router->get('/commandes', [$v2, 'lister']);
    $router->get('/commandes/@id:[0-9]+', fn($id) => $v2->lire((int) $id));
    $router->post('/commandes', [$v2, 'creer']);
});
