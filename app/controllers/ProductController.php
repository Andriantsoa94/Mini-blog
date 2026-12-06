<?php
namespace app\controllers;

use app\models\ProductModel;
use Flight;

class ProductController {

    /** Seules ces images sont acceptées (liste blanche côté serveur). */
    const IMAGES = ['images/1.jpg', 'images/2.jpg', 'images/3.jpg'];

    public function allProducts(){
        $productmodel=new ProductModel(Flight::db());
        $products=$productmodel->getAll();
        Flight::render('liste', ['products' => $products]);
    }

    public function produit($id){
        $productmodel=new ProductModel(Flight::db());
        $product=$productmodel->getProduct($id);
        Flight::render('produit', ['product' => $product]);
    }

    /** Création : route protégée par AuthMiddleware, données revalidées ici. */
    public function nouveau(){
        $request = Flight::request();

        if ($request->method === 'GET') {
            Flight::render('produit_form', ['error' => null, 'valeurs' => [], 'images' => self::IMAGES]);
            return;
        }

        $valeurs = [
            'name'  => trim($request->data->name ?? ''),
            'price' => $request->data->price ?? '',
            'image' => $request->data->image ?? '',
        ];
        $error = $this->valider($valeurs);
        if ($error !== null) {
            Flight::render('produit_form', ['error' => $error, 'valeurs' => $valeurs, 'images' => self::IMAGES]);
            return;
        }

        // Le propriétaire est l'utilisateur connecté, jamais une valeur envoyée par le formulaire
        $id = (new ProductModel(Flight::db()))->create(
            $valeurs['name'], (float) $valeurs['price'], $valeurs['image'], (int) $_SESSION['user']['id']
        );
        Flight::redirect('/produit/' . $id);
    }

    private function valider(array $v): ?string {
        if ($v['name'] === '' || mb_strlen($v['name']) > 255) {
            return 'Le nom est obligatoire (255 caractères maximum).';
        }
        if (!is_numeric($v['price']) || (float) $v['price'] <= 0) {
            return 'Le prix doit être un nombre positif.';
        }
        if (!in_array($v['image'], self::IMAGES, true)) {
            return 'Image invalide.';
        }
        return null;
    }
}
