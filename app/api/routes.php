<?php

use app\api\v1\CommandeControllerV1;
use flight\net\Router;

/** @var Router $router */
$router->group('/api/v1', function (Router $router) {
    $v1 = new CommandeControllerV1();
    $router->get('/commandes', [$v1, 'lister']);
    $router->get('/commandes/@id:[0-9]+', fn($id) => $v1->lire((int) $id));
    $router->post('/commandes', [$v1, 'creer']);
    $router->put('/commandes/@id:[0-9]+', fn($id) => $v1->modifier((int) $id));
    $router->delete('/commandes/@id:[0-9]+', fn($id) => $v1->supprimer((int) $id));
});
