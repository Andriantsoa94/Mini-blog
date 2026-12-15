<?php
declare(strict_types=1);

namespace app\api\v1;

use app\api\Reponse;
use app\models\OrderModel;
use app\models\ProductModel;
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

    public function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $modele = new OrderModel(Flight::db());
        $id = $modele->create($data['idUser'] ?? 0);

        $produits = new ProductModel(Flight::db());

        foreach ($data['lignes'] ?? [] as $lignes) {
            $produit = $produits->getProduct((int) ($lignes['idProduct'] ?? 0));
            $quantite = (int) ($lignes['quantite'] ?? 0);

            if (!$produits || $quantite <1) {
                continue;
            }
            $modele->ajouterLigne($id ,$produit['id'], $quantite, $produit['price']);
        }

        if (isset($data['statut'])) {
            $modele->changerStatut($id, $data['statut']);
        }

        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok($modele->getById($id), 201);
    }

    public function modifier(int $id): void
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

    public function supprimer(int $id): void
    {
        $modele = new OrderModel(Flight::db());
        if (!$modele->supprimer($id)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Flight::halt(204);
    }
}
