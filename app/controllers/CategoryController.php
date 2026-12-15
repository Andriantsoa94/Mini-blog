<?php
namespace app\controllers;

use app\models\CategoryModel;
use app\utils\Flash;
use app\utils\Journal;
use app\utils\FormGuard;
use Flight;

class CategoryController
{
    public function index()
    {
        $model = new CategoryModel(Flight::db());
        Flight::render('categories_liste', ['categories' => $model->getAll()]);
    }

    public function form($id = null)
    {
        $model = new CategoryModel(Flight::db());
        $categorie = $id === null ? [] : $model->getById($id);
        if ($categorie === false) {
            Flight::notFound();
            return;
        }

        if (Flight::request()->method === 'GET') {
            Flight::render('categorie_form', [
                'error' => Flash::prendre('erreur'),
                'valeurs' => Flash::prendre('saisie') ?? $categorie,
                'id' => $id
            ]);
            return;
        }

        $nom = Flight::request()->data->nom;
        $nom = is_string($nom) ? trim($nom) : '';
        $redirectUrl = $id === null ? '/admin/categories/nouveau' : "/admin/categories/$id/modifier";

        if (!FormGuard::verifierJeton('categorie_form', Flight::request()->data->_token ?? null)) {
            if ($id === null && FormGuard::rejeuTraite(Flight::request()->data->_token ?? null, '/admin/categories')) {
                return;
            }
            Flash::erreur('Session expirée ou double envoi détecté. Réessayez.', ['nom' => $nom]);
            Flight::redirect($redirectUrl);
            return;
        }

        $check = FormGuard::valider('categorie_form', ['nom' => $nom], $id !== null);
        if ($check['erreurs'] !== []) {
            Flash::erreurs($check['erreurs'], $check['valeurs']);
            Flight::redirect($redirectUrl);
            return;
        }

        if ($model->nomPris($nom, $id ?? 0)) {
            Flash::erreurs(['nom' => 'Cette catégorie existe déjà.'], ['nom' => $nom]);
            Flight::redirect($redirectUrl);
            return;
        }

        try {
            if ($id === null) {
                $model->create($nom);
            } else {
                $model->update($id, $nom);
            }
        } catch (\PDOException $e) {
            error_log('Enregistrement catégorie : ' . $e->getMessage());
            Flash::erreur('Enregistrement impossible. Réessayez.', ['nom' => $nom]);
            Flight::redirect($id === null ? '/admin/categories/nouveau' : "/admin/categories/$id/modifier");
            return;
        }

        Flash::succes('Catégorie enregistrée.');
        Flight::redirect('/admin/categories');
    }

    public function delete($id)
    {
        $model = new CategoryModel(Flight::db());
        $categorie = $model->getById($id);
        if (!$categorie) {
            Flight::notFound();
            return;
        }

        if (Flight::request()->method === 'GET') {
            Flight::render('categorie_supprimer', ['categorie' => $categorie, 'nbProduits' => $model->compterProduits($id)]);
            return;
        }

        try {
            $model->delete($id);
        } catch (\PDOException $e) {
            error_log('Suppression catégorie : ' . $e->getMessage());
            Flash::erreur('Suppression impossible. Réessayez.');
            Flight::redirect('/admin/categories');
            return;
        }

        Journal::ecrire(Flight::db(), 'suppression', 'categorie', (int) $id, $categorie['nom']);
        Flash::succes('Catégorie supprimée.');
        Flight::redirect('/admin/categories');
    }
}
