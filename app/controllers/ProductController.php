<?php
namespace app\controllers;

use app\models\ProductModel;
use app\utils\Droits;
use app\utils\Flash;
use Flight;

class ProductController {

    /** Seules ces images sont acceptées (liste blanche côté serveur). */
    const IMAGES = ['images/1.jpg', 'images/2.jpg', 'images/3.jpg'];

    /** Nombre de produits par page. */
    const PAR_PAGE = 8;

    public function allProducts(){
        $criteres = self::criteres(Flight::request()->query);
        $resultat = (new ProductModel(Flight::db()))->rechercher($criteres, self::PAR_PAGE);

        Flight::render('liste', [
            'products'    => $resultat['items'],
            'total'       => $resultat['total'],
            'nbPages'     => max(1, (int) ceil($resultat['total'] / self::PAR_PAGE)),
            'criteres'    => $criteres,
            'peutAjouter' => isset($_SESSION['user']),
        ]);
    }

    /** Lit et nettoie les critères de la liste (tous dans l'URL). */
    public static function criteres($query): array {
        $tri   = (string) ($query->tri ?? 'recent');
        $ordre = (string) ($query->ordre ?? '');
        return [
            'q'     => mb_substr(trim((string) ($query->q ?? '')), 0, 100),
            'tri'   => array_key_exists($tri, ProductModel::TRIS) ? $tri : 'recent',
            'ordre' => in_array($ordre, ['asc', 'desc'], true) ? $ordre : ($tri === 'recent' ? 'desc' : 'asc'),
            'page'  => max(1, (int) ($query->page ?? 1)),
        ];
    }

    public function produit($id){
        $productmodel=new ProductModel(Flight::db());
        $product=$productmodel->getProduct($id);
        Flight::render('produit', [
            'product'      => $product,
            // Même règle que celle appliquée par le serveur sur /modifier et /supprimer
            'peutModifier' => Droits::peutModifierProduit($_SESSION['user'] ?? null, $product),
        ]);
    }

    /** Mes produits : toutes les actions accessibles en un clic depuis le menu. */
    public function mesProduits(){
        $products = (new ProductModel(Flight::db()))->getByUser((int) $_SESSION['user']['id']);
        Flight::render('mes_produits', ['products' => $products]);
    }

    /** Création : route protégée par AuthMiddleware, données revalidées ici. */
    public function nouveau(){
        $request = Flight::request();

        if ($request->method === 'GET') {
            $this->afficherFormulaire(Flash::prendre('erreur'), Flash::prendre('saisie') ?? []);
            return;
        }

        $valeurs = [
            'name'  => trim($request->data->name ?? ''),
            'price' => $request->data->price ?? '',
            'image' => $request->data->image ?? '',
        ];
        $error = $this->valider($valeurs);
        if ($error !== null) {
            Flash::erreur($error, $valeurs);
            Flight::redirect('/produits/nouveau');
            return;
        }

        // Le propriétaire est l'utilisateur connecté, jamais une valeur envoyée par le formulaire
        $id = (new ProductModel(Flight::db()))->create(
            $valeurs['name'], (float) $valeurs['price'], $valeurs['image'], (int) $_SESSION['user']['id']
        );
        Flash::succes('Produit ajouté.');
        Flight::redirect('/produit/' . $id);
    }

    /**
     * Modification : on ne se contente pas de « l'id est dans l'URL ».
     * On charge le produit et on vérifie qu'il appartient à l'utilisateur (ou admin).
     */
    public function modifier($id){
        $model   = new ProductModel(Flight::db());
        $product = $this->produitAutorise($model, $id);
        $request = Flight::request();

        if ($request->method === 'GET') {
            $this->afficherFormulaire(Flash::prendre('erreur'), Flash::prendre('saisie') ?? $product, (int) $product['id']);
            return;
        }

        $valeurs = [
            'name'  => trim($request->data->name ?? ''),
            'price' => $request->data->price ?? '',
            'image' => $request->data->image ?? '',
        ];
        $error = $this->valider($valeurs);
        if ($error !== null) {
            Flash::erreur($error, $valeurs);
            Flight::redirect('/produit/' . (int) $product['id'] . '/modifier');
            return;
        }

        $model->update((int) $product['id'], $valeurs['name'], (float) $valeurs['price'], $valeurs['image']);
        Flash::succes('Produit modifié.');
        Flight::redirect('/produit/' . (int) $product['id']);
    }

    public function supprimer($id){
        $model   = new ProductModel(Flight::db());
        $product = $this->produitAutorise($model, $id);
        $model->delete((int) $product['id']);
        Flash::succes('Produit supprimé.');
        Flight::redirect('/');
    }

    /** Charge le produit ou arrête la requête : 404 s'il n'existe pas, 403 s'il est à quelqu'un d'autre. */
    private function produitAutorise(ProductModel $model, $id): array {
        $product = $model->getProduct($id);
        if (!$product) {
            Flight::halt(404, Flight::view()->fetch('404', ['message' => "Ce produit n'existe pas."]));
        }
        if (!Droits::peutModifierProduit($_SESSION['user'] ?? null, $product)) {
            Flight::halt(403, Flight::view()->fetch('403', ['message' => "Ce produit ne vous appartient pas."]));
        }
        return $product;
    }

    private function afficherFormulaire(?string $error, array $valeurs, ?int $id = null): void {
        Flight::render('produit_form', [
            'error'   => $error,
            'valeurs' => $valeurs,
            'images'  => self::IMAGES,
            'id'      => $id,
        ]);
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
