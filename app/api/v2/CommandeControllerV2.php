<?php
declare(strict_types=1);

namespace app\api\v2;

use app\models\OrderModel;
use app\models\ProductModel;
use Flight;

final class CommandeControllerV2
{
    public function lister(): void
    {
        $q = Flight::request()->query;
        $page = max(1, (int) ($q->page ?? 1));
        $limite = (int) ($q->limite ?? 10);
        if ($limite < 1 || $limite > 100) {
            Flight::json(['erreur' => [
                'code'    => 'VALIDATION',
                'message' => 'Paramètre limite invalide.',
                'champs'  => ['limite' => 'Doit être compris entre 1 et 100.'],
            ]], 400);
            return;
        }

        $statut = trim((string) ($q->statut ?? ''));
        if ($statut !== '' && !array_key_exists($statut, OrderModel::STATUTS)) {
            Flight::json(['erreur' => [
                'code'    => 'VALIDATION',
                'message' => 'Statut non autorisé.',
                'champs'  => ['statut' => 'Valeurs : ' . implode(', ', array_keys(OrderModel::STATUTS))],
            ]], 400);
            return;
        }

        $res = (new OrderModel(Flight::db()))->rechercher([
            'statut' => $statut,
            'page'   => $page,
        ], $limite);

        Flight::json([
            'data' => array_map([CommandePresenterV2::class, 'formater'], $res['items']),
            'meta' => [
                'page'        => $page,
                'limite'      => $limite,
                'total'       => (int) $res['total'],
                'total_pages' => max(1, (int) ceil($res['total'] / $limite)),
            ],
        ], 200);
    }

    public function lire(int $id): void
    {
        $c = (new OrderModel(Flight::db()))->getById($id);
        if ($c === false) {
            Flight::json(['erreur' => [
                'code'    => 'NOT_FOUND',
                'message' => 'Commande introuvable.',
            ]], 404);
            return;
        }
        Flight::json(['data' => CommandePresenterV2::formater($c)], 200);
    }

    public function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Flight::json(['erreur' => [
                'code'    => 'VALIDATION',
                'message' => 'Corps JSON invalide.',
                'champs'  => [],
            ]], 400);
            return;
        }

        $erreurs = OrderModel::valider($data);
        if ($erreurs !== []) {
            Flight::json(['erreur' => [
                'code'    => 'VALIDATION',
                'message' => 'Données invalides.',
                'champs'  => $erreurs,
            ]], 400);
            return;
        }

        $modele = new OrderModel(Flight::db());
        $id = $modele->create($data['idUser'] ?? 0);

        $this->ajouterLignes($modele, $id, $data['lignes'] ?? []);
        $modele->changerStatut($id, $data['statut']);

        Flight::response()->header('Location', "/api/v2/commandes/$id");
        Flight::json(['data' => CommandePresenterV2::formater($modele->getById($id))], 201);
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
