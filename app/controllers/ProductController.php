<?php

namespace app\controllers;

use app\models\CategoryModel;
use app\models\ProductModel;
use app\utils\Droits;
use app\utils\Flash;
use app\utils\Journal;
use app\utils\FormGuard;
use app\utils\ImageUpload;
use app\utils\Liste;
use app\utils\Role;
use Flight;

class ProductController
{

    const IMAGES = ['images/1.jpg', 'images/2.jpg', 'images/3.jpg'];

    const PAR_PAGE = 8;

    public function allProducts()
    {
        $criteres = self::criteres(Flight::request()->query);
        $resultat = (new ProductModel(Flight::db()))->rechercher($criteres, self::PAR_PAGE);

        $_SESSION['derniere_liste'] = Liste::url($criteres);

        Flight::render('liste', [
            'products' => $resultat['items'],
            'total' => $resultat['total'],
            'nbPages' => max(1, (int)ceil($resultat['total'] / self::PAR_PAGE)),
            'criteres' => $criteres,
            'categories' => (new CategoryModel(Flight::db()))->getAll(),
            'peutAjouter' => isset($_SESSION['user']),
            'seuilStock' => ProductModel::SEUIL_STOCK_BAS,
        ]);
    }

    private static function nombreOuNull($valeur): ?float
    {
        return is_numeric($valeur) && (float)$valeur >= 0 ? (float)$valeur : null;
    }

    private static function idOuNull($valeur): ?int
    {
        return is_string($valeur) && ctype_digit($valeur) ? (int)$valeur : null;
    }

    public static function retourListe(): string
    {
        $url = $_SESSION['derniere_liste'] ?? '/';
        return is_string($url) && str_starts_with($url, '/') && !str_starts_with($url, '//') ? $url : '/';
    }

    public static function criteres($query): array
    {
        $tri = (string)($query->tri ?? 'recent');
        $ordre = (string)($query->ordre ?? '');
        return [
            'q' => mb_substr(trim((string)($query->q ?? '')), 0, 100),
            'categorie' => self::idOuNull($query->categorie ?? null),
            'prix_min' => self::nombreOuNull($query->prix_min ?? null),
            'prix_max' => self::nombreOuNull($query->prix_max ?? null),
            'stock_bas' => ($query->stock_bas ?? '') === '1' ? 1 : null,
            'tri' => array_key_exists($tri, ProductModel::TRIS) ? $tri : 'recent',
            'ordre' => in_array($ordre, ['asc', 'desc'], true) ? $ordre : ($tri === 'recent' ? 'desc' : 'asc'),
            'page' => max(1, (int)($query->page ?? 1)),
        ];
    }

    public function produit($id)
    {
        $productmodel = new ProductModel(Flight::db());
        $product = $productmodel->getProduct($id);
        if (!$product) {
            Flight::halt(404, Flight::view()->fetch('404', [
                'message' => "Ce produit n'existe pas ou a été supprimé.",
            ]));
        }
        Flight::render('produit', [
            'product' => $product,
            'retour' => self::retourListe(),
            'autres' => $productmodel->autresDuVendeur($product),
            'peutModifier' => Droits::peutModifierProduit($_SESSION['user'] ?? null, $product),
        ]);
    }

    public function mesProduits()
    {
        $user = $_SESSION['user'];
        $model = new ProductModel(Flight::db());
        $admin = Role::estAdmin($user);
        Flight::render('mes_produits', [
            'products' => $admin ? $model->getAll() : $model->getByUser((int)$user['id']),
            'admin' => $admin,
        ]);
    }

    public function nouveau()
    {
        $request = Flight::request();

        if ($request->method === 'GET') {
            $this->afficherFormulaire(Flash::prendre('erreur'), Flash::prendre('saisie') ?? []);
            return;
        }

        $valeurs = [
            'name' => trim($request->data->name ?? ''),
            'price' => $request->data->price ?? '',
            'stock' => $request->data->stock ?? '',
            'idCategory' => self::idOuNull($request->data->idCategory ?? null),
        ];

        if (!FormGuard::verifierJeton('produit_form', $request->data->_token ?? null)) {
            if (FormGuard::rejeuTraite($request->data->_token ?? null, '/mes-produits')) {
                return;
            }
            Flash::erreur('Session expirée ou double envoi détecté. Réessayez.', $valeurs);
            Flight::redirect('/produits/nouveau');
            return;
        }

        $check = FormGuard::valider('produit_form', $valeurs, false);
        if ($check['erreurs'] !== []) {
            Flash::erreurs($check['erreurs'], $valeurs);
            Flight::redirect('/produits/nouveau');
            return;
        }

        $error = $this->valider($valeurs);
        if ($error === null) {
            [$valeurs['image'], $error] = ImageUpload::enregistrer($request->files->image);
        }
        if ($error !== null) {
            Flash::erreurs(['image' => $error], $valeurs);
            Flight::redirect('/produits/nouveau');
            return;
        }

        try {
            $id = (new ProductModel(Flight::db()))->create(
                $valeurs['name'], (float)$valeurs['price'], $valeurs['image'], (int)$_SESSION['user']['id'], $valeurs['idCategory'], (int)$valeurs['stock']
            );
        } catch (\PDOException $e) {
            error_log('Ajout produit : ' . $e->getMessage());
            ImageUpload::supprimer($valeurs['image']);
            Flash::erreur('Enregistrement impossible. Vérifiez les champs.', $valeurs);
            Flight::redirect('/produits/nouveau');
            return;
        }
        Flash::succes('Produit ajouté.');
        Flight::redirect('/produit/' . $id);
    }

    public function modifier($id)
    {
        $model = new ProductModel(Flight::db());
        $product = $this->produitAutorise($model, $id);
        $request = Flight::request();

        if ($request->method === 'GET') {
            $this->afficherFormulaire(
                Flash::prendre('erreur'), Flash::prendre('saisie') ?? $product, (int)$product['id'], $product['image']
            );
            return;
        }

        $valeurs = [
            'name' => trim($request->data->name ?? ''),
            'price' => $request->data->price ?? '',
            'stock' => $request->data->stock ?? '',
            'image' => $product['image'],
            'idCategory' => self::idOuNull($request->data->idCategory ?? null),
        ];
        $redirectUrl = '/produit/' . (int)$product['id'] . '/modifier';

        if (!FormGuard::verifierJeton('produit_form', $request->data->_token ?? null)) {
            Flash::erreur('Session expirée ou double envoi détecté. Réessayez.', ['name' => $valeurs['name'], 'price' => $valeurs['price'], 'stock' => $valeurs['stock'], 'idCategory' => $valeurs['idCategory']]);
            Flight::redirect($redirectUrl);
            return;
        }

        $check = FormGuard::valider('produit_form', $valeurs, true);
        if ($check['erreurs'] !== []) {
            Flash::erreurs($check['erreurs'], ['name' => $valeurs['name'], 'price' => $valeurs['price'], 'stock' => $valeurs['stock'], 'idCategory' => $valeurs['idCategory']]);
            Flight::redirect($redirectUrl);
            return;
        }

        $error = $this->valider($valeurs);
        $fichier = $request->files->image;
        if ($error === null && ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$valeurs['image'], $error] = ImageUpload::enregistrer($fichier);
        }
        if ($error !== null) {
            Flash::erreurs(['image' => $error], ['name' => $valeurs['name'], 'price' => $valeurs['price'], 'stock' => $valeurs['stock'], 'idCategory' => $valeurs['idCategory']]);
            Flight::redirect($redirectUrl);
            return;
        }

        try {
            $model->update((int)$product['id'], $valeurs['name'], (float)$valeurs['price'], $valeurs['image'], $valeurs['idCategory'], (int)$valeurs['stock']);
        } catch (\PDOException $e) {
            error_log('Modification produit : ' . $e->getMessage());
            if ($valeurs['image'] !== $product['image']) {
                ImageUpload::supprimer($valeurs['image']);
            }
            Flash::erreur('Enregistrement impossible. Vérifiez les champs.', ['name' => $valeurs['name'], 'price' => $valeurs['price'], 'stock' => $valeurs['stock'], 'idCategory' => $valeurs['idCategory']]);
            Flight::redirect('/produit/' . (int)$product['id'] . '/modifier');
            return;
        }
        if ($valeurs['image'] !== $product['image']) {
            ImageUpload::supprimer($product['image']);
        }
        Flash::succes('Produit modifié.');
        Flight::redirect('/produit/' . (int)$product['id']);
    }

    public function supprimer($id)
    {
        $model = new ProductModel(Flight::db());
        $product = $this->produitAutorise($model, $id);
        try {
            $model->delete((int)$product['id']);
        } catch (\PDOException $e) {
            error_log('Suppression produit : ' . $e->getMessage());
            Flash::erreur('Suppression impossible. Réessayez.');
            Flight::redirect('/produit/' . (int)$product['id']);
            return;
        }
        Journal::ecrire(Flight::db(), 'suppression', 'produit', (int)$product['id'], $product['name']);
        Flash::succes('Produit déplacé dans la corbeille.');
        Flight::redirect(self::retourListe());
    }

    private function produitAutorise(ProductModel $model, $id): array
    {
        $product = $model->getProduct($id);
        if (!$product) {
            Flight::halt(404, Flight::view()->fetch('404', ['message' => "Ce produit n'existe pas."]));
        }
        if (!Droits::peutModifierProduit($_SESSION['user'] ?? null, $product)) {
            Flight::halt(403, Flight::view()->fetch('403', ['message' => "Ce produit ne vous appartient pas."]));
        }
        return $product;
    }

    private function afficherFormulaire(?string $error, array $valeurs, ?int $id = null, ?string $imageActuelle = null): void
    {
        Flight::render('produit_form', [
            'error' => $error,
            'valeurs' => $valeurs,
            'id' => $id,
            'imageActuelle' => $imageActuelle,
            'categories' => (new CategoryModel(Flight::db()))->getAll(),
        ]);
    }

    private function valider(array $v): ?string
    {
        if ($v['name'] === '' || mb_strlen($v['name']) > 255) {
            return 'Le nom est obligatoire (255 caractères maximum).';
        }
        if (!is_numeric($v['price']) || (float)$v['price'] <= 0) {
            return 'Le prix doit être un nombre positif.';
        }
        if (!ctype_digit((string)$v['stock'])) {
            return 'Le stock doit être un nombre entier positif ou nul.';
        }
        if ($v['idCategory'] !== null && !(new CategoryModel(Flight::db()))->getById($v['idCategory'])) {
            return 'Catégorie inconnue.';
        }
        return null;
    }
}
