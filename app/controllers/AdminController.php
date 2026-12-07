<?php
namespace app\controllers;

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
        $model = new ProductModel(Flight::db());
        Flight::render('admin_corbeille', ['products' => $model->getSupprimes()]);
    }

    public function restaurer($id)
    {
        $model   = new ProductModel(Flight::db());
        $product = $this->produitSupprime($model, $id);
        $model->restaurer((int) $product['id']);
        Flash::succes('Produit restauré.');
        Flight::redirect('/admin/corbeille');
    }

    public function confirmerSuppressionDefinitive($id)
    {
        $product = $this->produitSupprime(new ProductModel(Flight::db()), $id);
        Flight::render('supprimer_confirmation', [
            'product'      => $product,
            'retour'       => '/admin/corbeille',
            'action'       => '/admin/corbeille/' . (int) $product['id'] . '/supprimer',
            'avertissement' => 'Action définitive.',
        ]);
    }

    public function supprimerDefinitivement($id)
    {
        $model   = new ProductModel(Flight::db());
        $product = $this->produitSupprime($model, $id);
        $model->supprimerDefinitivement((int) $product['id']);
        ImageUpload::supprimer($product['image']);
        Flash::succes('Produit supprimé définitivement.');
        Flight::redirect('/admin/corbeille');
    }

    private function produitSupprime(ProductModel $model, $id): array
    {
        $product = $model->getSupprime($id);
        if (!$product) {
            Flight::halt(404, Flight::view()->fetch('404', ['message' => "Ce produit n'est pas dans la corbeille."]));
        }
        return $product;
    }
}
