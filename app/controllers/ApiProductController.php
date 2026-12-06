<?php
namespace app\controllers;

use app\models\ProductModel;
use app\utils\Droits;
use Flight;

/** API JSON des produits. Les routes d'écriture sont dans un groupe protégé (routes.php). */
class ApiProductController
{
    public function liste()
    {
        $criteres = ProductController::criteres(Flight::request()->query);
        $resultat = (new ProductModel(Flight::db()))->rechercher($criteres['page'], ProductController::PAR_PAGE, $criteres['tri'], $criteres['ordre']);
        Flight::json([
            'page'     => $criteres['page'],
            'parPage'  => ProductController::PAR_PAGE,
            'total'    => $resultat['total'],
            'produits' => $resultat['items'],
        ]);
    }

    public function detail($id)
    {
        $product = (new ProductModel(Flight::db()))->getProduct($id);
        if (!$product) {
            Flight::jsonHalt(['erreur' => 'Produit introuvable'], 404);
        }
        Flight::json($product);
    }

    public function creer()
    {
        $data  = Flight::request()->data;
        $name  = trim((string) ($data->name ?? ''));
        $price = $data->price ?? null;
        $image = (string) ($data->image ?? '');

        if ($name === '' || mb_strlen($name) > 255 || !is_numeric($price) || (float) $price <= 0
            || !in_array($image, ProductController::IMAGES, true)) {
            Flight::jsonHalt(['erreur' => 'Données invalides'], 422);
        }

        $id = (new ProductModel(Flight::db()))->create($name, (float) $price, $image, (int) $_SESSION['user']['id']);
        Flight::json(['id' => $id], 201);
    }

    public function supprimer($id)
    {
        $model   = new ProductModel(Flight::db());
        $product = $model->getProduct($id);
        if (!$product) {
            Flight::jsonHalt(['erreur' => 'Produit introuvable'], 404);
        }
        if (!Droits::peutModifierProduit($_SESSION['user'], $product)) {
            Flight::jsonHalt(['erreur' => 'Accès refusé'], 403);
        }
        $model->delete((int) $product['id']);
        Flight::json(['supprime' => (int) $product['id']]);
    }
}
