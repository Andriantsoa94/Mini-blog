<?php

namespace app\controllers;

use app\models\ProductModel;
use app\utils\Droits;
use app\utils\Flash;
use app\utils\ImageUpload;
use app\utils\Liste;
use app\utils\Role;
use Flight;

class ProductController
{

    /** Images fournies avec l'application : seules acceptées par l'API JSON (liste blanche). */
    const IMAGES = ['images/1.jpg', 'images/2.jpg', 'images/3.jpg'];

    /** Nombre de produits par page. */
    const PAR_PAGE = 8;

    public function allProducts()
    {
        $criteres = self::criteres(Flight::request()->query);
        $resultat = (new ProductModel(Flight::db()))->rechercher($criteres, self::PAR_PAGE);

        // On mémorise la liste telle qu'elle est affichée pour pouvoir y revenir
        $_SESSION['derniere_liste'] = Liste::url($criteres);

        Flight::render('liste', [
            'products' => $resultat['items'],
            'total' => $resultat['total'],
            'nbPages' => max(1, (int)ceil($resultat['total'] / self::PAR_PAGE)),
            'criteres' => $criteres,
            'peutAjouter' => isset($_SESSION['user']),
        ]);
    }

    private static function nombreOuNull($valeur): ?float
    {
        return is_numeric($valeur) && (float)$valeur >= 0 ? (float)$valeur : null;
    }

    /**
     * Adresse de la dernière liste consultée (avec recherche, tri, filtres, page),
     * pour que « Retour » ne fasse pas perdre les filtres.
     */
    public static function retourListe(): string
    {
        $url = $_SESSION['derniere_liste'] ?? '/';
        return is_string($url) && str_starts_with($url, '/') && !str_starts_with($url, '//') ? $url : '/';
    }

    /** Lit et nettoie les critères de la liste (tous dans l'URL). */
    public static function criteres($query): array
    {
        $tri = (string)($query->tri ?? 'recent');
        $ordre = (string)($query->ordre ?? '');
        return [
            'q' => mb_substr(trim((string)($query->q ?? '')), 0, 100),
            'prix_min' => self::nombreOuNull($query->prix_min ?? null),
            'prix_max' => self::nombreOuNull($query->prix_max ?? null),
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
            // Même règle que celle appliquée par le serveur sur /modifier et /supprimer
            'peutModifier' => Droits::peutModifierProduit($_SESSION['user'] ?? null, $product),
        ]);
    }

    /**
     * Mes produits : toutes les actions accessibles en un clic depuis le menu.
     * Un membre voit les siens ; l'administrateur voit et gère TOUS les produits
     * (y compris ceux de la boutique), avec la même règle que Droits::peutModifierProduit().
     */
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

    /** Création : route protégée par AuthMiddleware, données revalidées ici. */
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
        ];
        $error = $this->valider($valeurs);
        if ($error === null) {
            // Image obligatoire à la création ; enregistrée seulement si le reste est valide
            [$valeurs['image'], $error] = ImageUpload::enregistrer($request->files->image);
        }
        if ($error !== null) {
            Flash::erreur($error, $valeurs);
            Flight::redirect('/produits/nouveau');
            return;
        }

        // Le propriétaire est l'utilisateur connecté, jamais une valeur envoyée par le formulaire
        $id = (new ProductModel(Flight::db()))->create(
            $valeurs['name'], (float)$valeurs['price'], $valeurs['image'], (int)$_SESSION['user']['id']
        );
        Flash::succes('Produit ajouté.');
        Flight::redirect('/produit/' . $id);
    }

    /**
     * Modification : on ne se contente pas de « l'id est dans l'URL ».
     * On charge le produit et on vérifie qu'il appartient à l'utilisateur (ou admin).
     */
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
            'image' => $product['image'],
        ];
        $error = $this->valider($valeurs);
        $fichier = $request->files->image;
        // Nouvelle image facultative : sans fichier, on garde l'image actuelle
        if ($error === null && ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$valeurs['image'], $error] = ImageUpload::enregistrer($fichier);
        }
        if ($error !== null) {
            Flash::erreur($error, ['name' => $valeurs['name'], 'price' => $valeurs['price']]);
            Flight::redirect('/produit/' . (int)$product['id'] . '/modifier');
            return;
        }

        $model->update((int)$product['id'], $valeurs['name'], (float)$valeurs['price'], $valeurs['image']);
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
        $model->delete((int)$product['id']);
        ImageUpload::supprimer($product['image']);
        Flash::succes('Produit supprimé.');
        Flight::redirect(self::retourListe());
    }

    /** Charge le produit ou arrête la requête : 404 s'il n'existe pas, 403 s'il est à quelqu'un d'autre. */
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
        ]);
    }

    /** Nom et prix ; l'image est vérifiée à part par ImageUpload. */
    private function valider(array $v): ?string
    {
        if ($v['name'] === '' || mb_strlen($v['name']) > 255) {
            return 'Le nom est obligatoire (255 caractères maximum).';
        }
        if (!is_numeric($v['price']) || (float)$v['price'] <= 0) {
            return 'Le prix doit être un nombre positif.';
        }
        return null;
    }
}
