<?php
namespace app\api\v1;

use app\api\Reponse;
use app\models\OrderModel;
use Flight;

class CommandeControllerV1
{
    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $modele = new OrderModel(Flight::db());
        $id = $modele->create($data['idUser'] ?? 0);

        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok($modele->getById($id), 201);
    }

    public static function modifier($id): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $modele = new OrderModel(Flight::db());
        if (!$modele->getById($id)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $modele->changerStatut($id, $data['statut'] ?? '');
        Reponse::ok($modele->getById($id), 200);
    }

    public static function supprimer($id): void
    {
        $modele = new OrderModel(Flight::db());
        if (!$modele->supprimer($id)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Flight::halt(204);
    }
}
