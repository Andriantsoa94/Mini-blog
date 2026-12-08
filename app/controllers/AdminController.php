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
    const PERIODES = [7 => '7 derniers jours', 30 => '30 derniers jours'];
    const NB_SEMAINES = 8;

    public function tableauDeBord()
    {
        $jours = (int) (Flight::request()->query->periode ?? 7);
        if (!isset(self::PERIODES[$jours])) {
            $jours = 7;
        }
        $maintenant = time();
        $depuis     = $maintenant - $jours * 86400;
        $debutGraphique = $maintenant - self::NB_SEMAINES * 604800;

        $produits = new ProductModel(Flight::db());
        $comptes  = new LoginModel(Flight::db());

        Flight::render('admin_tableau_de_bord', [
            'jours'          => $jours,
            'periodes'       => self::PERIODES,
            'calculeLe'      => $maintenant,
            'produitsAjoutes' => $produits->compterAjoutesDepuis($depuis),
            'produitsTotal'  => $produits->compter(),
            'nouveauxMembres' => $comptes->compterNouveauxDepuis($depuis),
            'membresTotal'   => $comptes->compterUtilisateurs(),
            'comptesBloques' => $comptes->compterComptesBloques(
                $maintenant - LoginController::DUREE_BLOCAGE, LoginController::MAX_TENTATIVES
            ),
            'dureeBlocage'   => LoginController::DUREE_BLOCAGE / 60,
            'semaines'       => $produits->ajoutesParSemaine($debutGraphique, self::NB_SEMAINES),
            'debutGraphique' => $debutGraphique,
            'corbeille'      => $produits->compterSupprimes(),
        ]);
    }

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
