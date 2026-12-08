<?php
namespace app\controllers;

use app\models\CategoryModel;
use app\utils\Flash;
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

        $error = null;
        if ($nom === '' || mb_strlen($nom) > 50) {
            $error = 'Nom obligatoire (50 caractères max).';
        } elseif ($model->nomPris($nom, $id ?? 0)) {
            $error = 'Cette catégorie existe déjà.';
        }

        if ($error) {
            Flash::erreur($error, ['nom' => $nom]);
            Flight::redirect($id === null ? '/admin/categories/nouveau' : "/admin/categories/$id/modifier");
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

        Flash::succes('Catégorie supprimée.');
        Flight::redirect('/admin/categories');
    }
}
