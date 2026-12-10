<?php
namespace app\controllers;

use app\models\CategoryModel;
use app\models\ClientModel;
use app\models\LoginModel;
use app\models\ProductModel;
use app\utils\Flash;
use app\utils\ImageUpload;
use Flight;

class AdminController
{
    public function utilisateurs()
    {
        $model = new LoginModel(Flight::db());
        Flight::render('admin_utilisateurs', ['utilisateurs' => $model->getAll()]);
    }

    public function corbeille()
    {
        $db = Flight::db();
        Flight::render('admin_corbeille', [
            'produits'   => (new ProductModel($db))->getCorbeille(),
            'categories' => (new CategoryModel($db))->getCorbeille(),
            'clients'    => (new ClientModel($db))->getCorbeille(),
        ]);
    }

    public function restaurer($type, $id)
    {
        $db = Flight::db();
        $id = (int) $id;
        match ($type) {
            'produit'   => (new ProductModel($db))->restaurer($id),
            'categorie' => (new CategoryModel($db))->restaurer($id),
            'client'    => (new ClientModel($db))->restaurer($id),
            default     => Flight::notFound(),
        };
        Flash::succes('Élément restauré.');
        Flight::redirect('/admin/corbeille');
    }

    public function supprimerDefinitivement($type, $id)
    {
        $db = Flight::db();
        $id = (int) $id;
        try {
            if ($type === 'produit') {
                $image = (new ProductModel($db))->supprimerDefinitivement($id);
                if ($image !== null) {
                    ImageUpload::supprimer($image);
                }
            } elseif ($type === 'categorie') {
                (new CategoryModel($db))->supprimerDefinitivement($id);
            } elseif ($type === 'client') {
                (new ClientModel($db))->supprimerDefinitivement($id);
            } else {
                Flight::notFound();
                return;
            }
        } catch (\DomainException $e) {
            // Code de l'exception = nombre de commandes du client
            Flash::erreur("Ce client a {$e->getCode()} commande(s) : il ne peut pas être supprimé définitivement (l'historique des ventes est conservé).");
            Flight::redirect('/admin/corbeille');
            return;
        } catch (\PDOException $e) {
            error_log('Suppression définitive : ' . $e->getMessage());
            Flash::erreur('Suppression définitive impossible.');
            Flight::redirect('/admin/corbeille');
            return;
        }
        Flash::succes('Élément supprimé définitivement.');
        Flight::redirect('/admin/corbeille');
    }
}
