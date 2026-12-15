<?php
namespace app\api\v1;

use app\models\OrderModel;
use Flight;

class CommandeControllerV1
{
    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Flight::json(['erreur' => 'Corps JSON invalide'], 400);
            return;
        }

        $modele = new OrderModel(Flight::db());
        $id = $modele->create($data['idUser'] ?? 0);

        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Flight::json($modele->getById($id), 201);
    }

    public static function modifier($id): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Flight::json(['erreur' => 'Corps JSON invalide'], 400);
            return;
        }

        $modele = new OrderModel(Flight::db());
        if (!$modele->getById($id)) {
            Flight::json(['erreur' => 'Commande introuvable'], 404);
            return;
        }

        $modele->changerStatut($id, $data['statut'] ?? '');
        Flight::json($modele->getById($id), 200);
    }

    public static function supprimer($id): void
    {
        $modele = new OrderModel(Flight::db());
        if (!$modele->supprimer($id)) {
            Flight::json(['erreur' => 'Commande introuvable'], 404);
            return;
        }

        Flight::halt(204);
    }
}
