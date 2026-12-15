<?php
namespace app\controllers;

use app\models\OrderModel;
use app\models\ProductModel;
use app\utils\Flash;
use app\utils\FormGuard;
use app\utils\Role;
use Flight;

class OrderController
{
    const PAR_PAGE = 10;

    public function index()
    {
        $user = $_SESSION['user'];
        $admin = Role::estAdmin($user);
        $criteres = self::criteres(Flight::request()->query);
        $resultat = (new OrderModel(Flight::db()))->rechercher($criteres, self::PAR_PAGE, $admin ? null : (int) $user['id']);

        Flight::render('commandes_liste', [
            'commandes' => $resultat['items'],
            'total' => $resultat['total'],
            'nbPages' => max(1, (int) ceil($resultat['total'] / self::PAR_PAGE)),
            'criteres' => $criteres,
            'admin' => $admin,
            'statuts' => OrderModel::STATUTS,
            'delaiRetard' => OrderModel::DELAI_RETARD_JOURS,
        ]);
    }

    public static function criteres($query): array
    {
        $tri = (string) ($query->tri ?? 'recent');
        $ordre = (string) ($query->ordre ?? '');
        $statut = (string) ($query->statut ?? '');
        return [
            'q' => mb_substr(trim((string) ($query->q ?? '')), 0, 100),
            'statut' => array_key_exists($statut, OrderModel::STATUTS) ? $statut : null,
            'retard' => ($query->retard ?? '') === '1' ? 1 : null,
            'tri' => array_key_exists($tri, OrderModel::TRIS) ? $tri : 'recent',
            'ordre' => in_array($ordre, ['asc', 'desc'], true) ? $ordre : ($tri === 'recent' ? 'desc' : 'asc'),
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
    }

    public function nouvelle()
    {
        $jeton = Flight::request()->data->_token ?? null;
        if (!FormGuard::verifierJeton('commande_nouvelle', $jeton)) {
            if (!FormGuard::rejeuTraite($jeton, '/commandes')) {
                Flash::erreur('Session expirée ou double envoi détecté. Réessayez.');
                Flight::redirect('/commandes');
            }
            return;
        }
        $id = (new OrderModel(Flight::db()))->create($_SESSION['user']['id']);
        Flight::redirect("/commandes/$id");
    }

    public function show($id)
    {
        $commande = $this->charger($id);
        if (!$commande) {
            return;
        }
        $produits = array_filter((new ProductModel(Flight::db()))->getAll(), fn($p) => (int) $p['idUser'] !== (int) $_SESSION['user']['id']);

        Flight::render('commande', [
            'commande' => $commande,
            'lignes' => (new OrderModel(Flight::db()))->getLignes($id),
            'historique' => (new OrderModel(Flight::db()))->getHistorique($id),
            'produits' => $produits,
            'modifiable' => $this->modifiable($commande),
            'admin' => Role::estAdmin($_SESSION['user']),
            'statuts' => OrderModel::STATUTS,
        ]);
    }

    public function ajouterLigne($id)
    {
        if (!$this->charger($id, true)) {
            return;
        }
        $data = Flight::request()->data;
        if (!FormGuard::verifierJeton('ligne_ajout_' . (int) $id, $data->_token ?? null)) {
            if (!FormGuard::rejeuTraite($data->_token ?? null, "/commandes/$id")) {
                Flash::erreur('Session expirée ou double envoi détecté. Réessayez.');
                Flight::redirect("/commandes/$id");
            }
            return;
        }
        $produit = (new ProductModel(Flight::db()))->getProduct((int) $data->idProduct);
        $quantite = filter_var($data->quantite, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);

        if (!$produit || (int) $produit['idUser'] === (int) $_SESSION['user']['id'] || !$quantite) {
            Flash::erreur('Produit ou quantité invalide (1 à 999).');
            Flight::redirect("/commandes/$id");
            return;
        }
        // Le prix est copié dans la ligne : il ne change plus si le vendeur modifie son prix
        $this->ecrire($id, fn($model) => $model->ajouterLigne($id, $produit['id'], $quantite, $produit['price']));
    }

    public function ligne($id, $ligne)
    {
        if (!$this->charger($id, true)) {
            return;
        }
        $data = Flight::request()->data;
        $quantite = isset($data->supprimer) ? 0 : filter_var($data->quantite, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);

        if ($quantite === false) {
            Flash::erreur('La quantité doit être entre 1 et 999.');
            Flight::redirect("/commandes/$id");
            return;
        }
        $this->ecrire($id, fn($model) => $model->modifierLigne($id, $ligne, $quantite));
    }

    public function statut($id)
    {
        $commande = $this->charger($id);
        if (!$commande) {
            return;
        }
        $statut = (string) Flight::request()->data->statut;
        $admin = Role::estAdmin($_SESSION['user']);
        $proprietaire = (int) $commande['idUser'] === (int) $_SESSION['user']['id'];

        $erreurs = OrderModel::valider([
            'client'  => $commande['client'],
            'montant' => $commande['total'],
            'statut'  => $statut,
            'date'    => date('Y-m-d', $commande['created_at']),
        ]);
        foreach ($erreurs as $champ => $message) {
            Flash::erreur("$champ : $message");
            Flight::redirect("/commandes/$id");
            return;
        }

        if (!OrderModel::transitionAutorisee($commande, $statut, $admin, $proprietaire)) {
            Flash::erreur('Changement de statut impossible.');
            Flight::redirect("/commandes/$id");
            return;
        }
        $this->ecrire($id, fn($model) => $model->changerStatut($id, $statut, $_SESSION['user']['id']));
    }

    // Renvoie la commande si l'utilisateur y a droit (l'admin voit tout, seul le propriétaire modifie)
    private function charger($id, $pourModifier = false)
    {
        $commande = (new OrderModel(Flight::db()))->getById($id);
        if (!$commande) {
            Flight::notFound();
            return null;
        }
        if ((int) $commande['idUser'] !== (int) $_SESSION['user']['id'] && !Role::estAdmin($_SESSION['user'])) {
            Flight::response()->status(403);
            Flight::render('403', ['message' => 'Cette commande ne vous appartient pas.']);
            return null;
        }
        if ($pourModifier && !$this->modifiable($commande)) {
            Flash::erreur('Vous ne pouvez pas modifier cette commande.');
            Flight::redirect("/commandes/$id");
            return null;
        }
        return $commande;
    }

    private function modifiable($commande)
    {
        return $commande['status'] === 'draft' && (int) $commande['idUser'] === (int) $_SESSION['user']['id'];
    }

    private function ecrire($id, $action)
    {
        try {
            $action(new OrderModel(Flight::db()));
        } catch (\PDOException $e) {
            error_log('Commande : ' . $e->getMessage());
            Flash::erreur('Enregistrement impossible. Réessayez.');
        }
        Flight::redirect("/commandes/$id");
    }
}
