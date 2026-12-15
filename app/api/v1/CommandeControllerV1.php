<?php
declare(strict_types=1);

namespace app\api\v1;

use app\api\Reponse;
use app\models\OrderModel;
use Flight;

final class CommandeControllerV1
{
    public function lister(): void
    {
        Reponse::ok((new OrderModel(Flight::db()))->getAll());
    }

    public function lire(int $id): void
    {
        $commande = (new OrderModel(Flight::db()))->getById($id);
        if ($commande === false) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        Reponse::ok($commande);
    }
}
