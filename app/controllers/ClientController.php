<?php
namespace app\controllers;

use app\models\ClientModel;
use app\models\ProductModel;
use app\utils\Flash;
use app\utils\ImageUpload;
use Flight;

class ClientController
{
    public function index()
    {
        $q = Flight::request()->query->q ?? '';
        $model = new ClientModel(Flight::db());
        Flight::render('clients_liste', ['clients' => $model->getAll($q), 'q' => $q]);
    }

    public function show($id)
    {
        $client = (new ClientModel(Flight::db()))->getById($id);
        if (!$client) {
            Flight::notFound();
            return;
        }
        Flight::render('client_fiche', ['client' => $client, 'produits' => (new ProductModel(Flight::db()))->getByUser($id)]);
    }

    public function form($id = null)
    {
        $model = new ClientModel(Flight::db());
        $client = $id === null ? [] : $model->getById($id);
        if ($client === false) {
            Flight::notFound();
            return;
        }

        if (Flight::request()->method === 'GET') {
            Flight::render('client_form', [
                'error' => Flash::prendre('erreur'),
                'valeurs' => Flash::prendre('saisie') ?? $client,
                'id' => $id
            ]);
            return;
        }

        $data = Flight::request()->data;
        $nom = is_string($data->nom) ? trim($data->nom) : '';
        $pwd = is_string($data->pwd) ? $data->pwd : '';

        $error = null;
        if ($nom === '') {
            $error = 'Nom obligatoire.';
        } elseif ($model->nomPris($nom, $id ?? 0)) {
            $error = 'Ce nom est déjà pris.';
        } elseif ($id === null && $pwd === '') {
            $error = 'Mot de passe obligatoire.';
        }

        if ($error) {
            Flash::erreur($error, ['nom' => $nom]);
            Flight::redirect($id === null ? '/admin/clients/nouveau' : "/admin/clients/$id/modifier");
            return;
        }

        try {
            if ($id === null) {
                $id = $model->create($nom, $pwd);
            } else {
                $model->update($id, $nom, $pwd);
            }
        } catch (\PDOException $e) {
            error_log('Enregistrement client : ' . $e->getMessage());
            Flash::erreur('Enregistrement impossible. Réessayez.', ['nom' => $nom]);
            Flight::redirect($id === null ? '/admin/clients/nouveau' : "/admin/clients/$id/modifier");
            return;
        }

        Flash::succes('Client enregistré.');
        Flight::redirect("/admin/clients/$id");
    }

    public function delete($id)
    {
        $model = new ClientModel(Flight::db());
        $client = $model->getById($id);
        if (!$client) {
            Flight::notFound();
            return;
        }
        $produits = (new ProductModel(Flight::db()))->getByUser($id);

        if (Flight::request()->method === 'GET') {
            Flight::render('client_supprimer', ['client' => $client, 'nbProduits' => count($produits)]);
            return;
        }

        try {
            $model->delete($id);
        } catch (\PDOException $e) {
            error_log('Suppression client : ' . $e->getMessage());
            Flash::erreur('Suppression impossible. Réessayez.');
            Flight::redirect("/admin/clients/$id");
            return;
        }
        foreach ($produits as $produit) {
            ImageUpload::supprimer($produit['image']);
        }

        Flash::succes('Client supprimé.');
        Flight::redirect('/admin/clients');
    }
}
