<?php
namespace app\controllers;

use app\models\CategoryModel;
use app\models\ClientModel;
use app\models\LoginModel;
use app\models\ProductModel;
use app\utils\Flash;
use app\utils\ImageUpload;
use app\utils\Journal;
use app\utils\Liste;
use Flight;

class AdminController
{
    private const PAR_PAGE_JOURNAL = 20;

    public function utilisateurs()
    {
        $model = new LoginModel(Flight::db());
        Flight::render('admin_utilisateurs', ['utilisateurs' => $model->getAll()]);
    }

    public function journal()
    {
        $query = Flight::request()->query;
        $action = (string) ($query->action ?? '');
        $criteres = [
            'action' => isset(Journal::ACTIONS[$action]) ? $action : null,
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
        $resultat = Journal::lister(Flight::db(), $criteres['action'], $criteres['page'], self::PAR_PAGE_JOURNAL);
        Flight::render('admin_journal', [
            'entrees' => $resultat['items'],
            'total' => $resultat['total'],
            'nbPages' => max(1, (int) ceil($resultat['total'] / self::PAR_PAGE_JOURNAL)),
            'criteres' => $criteres,
            'actions' => Journal::ACTIONS,
            'cibles' => Journal::CIBLES,
        ]);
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
        $nom = Journal::nomCible($db, (string) $type, $id);
        match ($type) {
            'produit'   => (new ProductModel($db))->restaurer($id),
            'categorie' => (new CategoryModel($db))->restaurer($id),
            'client'    => (new ClientModel($db))->restaurer($id),
            default     => Flight::notFound(),
        };
        if (isset(Journal::CIBLES[$type])) {
            Journal::ecrire($db, 'restauration', $type, $id, $nom);
        }
        Flash::succes('Élément restauré.');
        Flight::redirect('/admin/corbeille');
    }

    public function supprimerDefinitivement($type, $id)
    {
        $db = Flight::db();
        $id = (int) $id;
        $nom = Journal::nomCible($db, (string) $type, $id);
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
        Journal::ecrire($db, 'suppression_definitive', $type, $id, $nom);
        Flash::succes('Élément supprimé définitivement.');
        Flight::redirect('/admin/corbeille');
    }
}
