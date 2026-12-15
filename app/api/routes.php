<?php

use app\api\v1\CommandeControllerV1;
use flight\net\Router;

/** @var Router $router */

$router->group('/api/v1', function (Router $router) {
    $router->post('/commandes', [CommandeControllerV1::class, 'creer']);
    $router->put('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
    $router->delete('/commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
});
