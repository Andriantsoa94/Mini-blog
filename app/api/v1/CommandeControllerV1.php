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
        $commandes = (new OrderModel(Flight::db()))->getAll();
        Reponse::ok(array_map([CommandePresenterV1::class, 'presenter'], $commandes));
    }

    public function lire(int $id): void
    {
        $commande = (new OrderModel(Flight::db()))->getById($id);
        if ($commande === false) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        Reponse::ok(CommandePresenterV1::presenter($commande));
    }

    public function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        $erreurs = OrderModel::valider($data);

        foreach ($erreurs as $champ => $message) {
            Reponse::erreur("$champ : $message", 400);
            return;
        }

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $modele = new OrderModel(Flight::db());
        $id = $modele->create($data['idUser'] ?? 0);

        $this->ajouterLignes($modele, $id, $data['lignes'] ?? []);

        if (isset($data['statut'])) {
            $modele->changerStatut($id, $data['statut']);
        }

        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(CommandePresenterV1::presenter($modele->getById($id)), 201);
    }

    public function modifier(int $id): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        $erreurs = OrderModel::valider($data);

        foreach ($erreurs as $champ => $message) {
            Reponse::erreur("$champ : $message", 400);
            return;
        }

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $modele = new OrderModel(Flight::db());
        if (!$modele->getById($id)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        if (isset($data['lignes'])) {
            foreach ($modele->getLignes($id) as $ancienne) {
                $modele->modifierLigne($id, $ancienne['id'], 0);
            }
            $this->ajouterLignes($modele, $id, $data['lignes']);
        }

        if (isset($data['statut'])) {
            $modele->changerStatut($id, $data['statut']);
        }

        Reponse::ok(CommandePresenterV1::presenter($modele->getById($id)), 200);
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

    private function ajouterLignes(OrderModel $modele, int $id, array $lignes): void
    {
        $produits = new ProductModel(Flight::db());

        foreach ($lignes as $ligne) {
            $produit = $produits->getProduct((int) ($ligne['idProduct'] ?? 0));
            $quantite = (int) ($ligne['quantite'] ?? 0);

            if (!$produit || $quantite < 1) {
                continue;
            }
            $modele->ajouterLigne($id, $produit['id'], $quantite, $produit['price']);
        }
    }
}
