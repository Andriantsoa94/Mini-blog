<?php
namespace app\controllers;

use app\models\ClientModel;
use app\models\OrderModel;
use app\models\ProductModel;
use app\utils\Flash;
use app\utils\Journal;
use app\utils\FormGuard;
use Flight;

class ClientController
{
    const PAR_PAGE = 10;

    public function index()
    {
        $criteres = self::criteres(Flight::request()->query);
        $resultat = (new ClientModel(Flight::db()))->rechercher($criteres, self::PAR_PAGE);

        Flight::render('clients_liste', [
            'clients' => $resultat['items'],
            'total' => $resultat['total'],
            'nbPages' => max(1, (int) ceil($resultat['total'] / self::PAR_PAGE)),
            'criteres' => $criteres,
        ]);
    }

    public static function criteres($query): array
    {
        $tri = (string) ($query->tri ?? 'nom');
        $ordre = (string) ($query->ordre ?? '');
        return [
            'q' => mb_substr(trim((string) ($query->q ?? '')), 0, 100),
            'tri' => array_key_exists($tri, ClientModel::TRIS) ? $tri : 'nom',
            'ordre' => in_array($ordre, ['asc', 'desc'], true) ? $ordre : ($tri === 'nom' ? 'asc' : 'desc'),
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
    }

    public function show($id)
    {
        $client = (new ClientModel(Flight::db()))->getById($id);
        if (!$client) {
            Flight::notFound();
            return;
        }
        $commandes = (new OrderModel(Flight::db()))->rechercher(['tri' => 'recent', 'ordre' => 'desc'], 5, (int) $id);

        Flight::render('client_fiche', [
            'client' => $client,
            'produits' => (new ProductModel(Flight::db()))->getByUser($id),
            'commandes' => $commandes['items'],
            'nbCommandes' => $commandes['total'],
            'montantCommandes' => (new ClientModel(Flight::db()))->montantCommandes((int) $id),
            'statuts' => OrderModel::STATUTS,
        ]);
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
        $redirectUrl = $id === null ? '/admin/clients/nouveau' : "/admin/clients/$id/modifier";

        if (!FormGuard::verifierJeton('client_form', $data->_token ?? null)) {
            if ($id === null && FormGuard::rejeuTraite($data->_token ?? null, '/admin/clients')) {
                return;
            }
            Flash::erreur('Session expirée ou double envoi détecté. Réessayez.', ['nom' => $nom]);
            Flight::redirect($redirectUrl);
            return;
        }

        $check = FormGuard::valider('client_form', ['nom' => $nom, 'pwd' => $pwd], $id !== null);
        if ($check['erreurs'] !== []) {
            Flash::erreurs($check['erreurs'], $check['valeurs']);
            Flight::redirect($redirectUrl);
            return;
        }

        if ($model->nomPris($nom, $id ?? 0)) {
            Flash::erreurs(['nom' => 'Ce nom est déjà pris.'], ['nom' => $nom]);
            Flight::redirect($redirectUrl);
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
        // Les images restent sur le disque : le client peut être restauré depuis la corbeille.
        Journal::ecrire(Flight::db(), 'suppression', 'client', (int) $id, $client['nom']);
        Flash::succes('Client supprimé.');
        Flight::redirect('/admin/clients');
    }
}
