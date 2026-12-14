<?php
namespace app\controllers;

use app\models\CategoryModel;
use app\models\ClientModel;
use app\models\LoginModel;
use app\models\ProductModel;
use app\utils\Flash;
use app\utils\I18n;
use app\utils\ImageUpload;
use app\utils\Journal;
use app\utils\Liste;
use app\utils\Role;
use Flight;

class AdminController
{
    private const PAR_PAGE_JOURNAL = 20;

    public function utilisateurs()
    {
        $model = new LoginModel(Flight::db());
        Flight::render('admin_utilisateurs', ['utilisateurs' => $model->getAll(), 'roles' => Role::LIBELLES]);
    }

    public function changerRole($id)
    {
        $model = new LoginModel(Flight::db());
        $cible = $model->getUserById((int) $id);
        $nouveau = (int) (Flight::request()->data->idType ?? 0);

        if ($cible === false) {
            Flight::notFound();
            return;
        }
        if (!isset(Role::LIBELLES[$nouveau])) {
            Flash::erreur('Rôle inconnu.');
            Flight::redirect('/admin/utilisateurs');
            return;
        }
        if ((int) $cible['idType'] === $nouveau) {
            Flash::erreur(I18n::t('{nom} a déjà ce rôle.', ['nom' => $cible['nom']]));
            Flight::redirect('/admin/utilisateurs');
            return;
        }
        if ((int) $cible['idType'] === Role::ADMIN && $model->compterAdmins() <= 1) {
            Flash::erreur('Impossible : c\'est le dernier administrateur.');
            Flight::redirect('/admin/utilisateurs');
            return;
        }

        $model->changerRole($cible['id'], $nouveau);
        $ancien = Role::LIBELLES[(int) $cible['idType']] ?? '?';
        Journal::ecrire(Flight::db(), 'changement_role', 'utilisateur', (int) $cible['id'],
            "{$cible['nom']} ($ancien → " . Role::LIBELLES[$nouveau] . ')');
        Flash::succes(I18n::t('Rôle de {nom} changé en {role}.', ['nom' => $cible['nom'], 'role' => Role::LIBELLES[$nouveau]]));
        Flight::redirect('/admin/utilisateurs');
    }

    public function journal()
    {
        $query = Flight::request()->query;
        $action = (string) ($query->action ?? '');
        $criteres = [
            'action' => isset(Journal::ACTIONS[$action]) ? $action : null,
            'auteur' => mb_substr(trim((string) ($query->auteur ?? '')), 0, 100),
            'du' => self::dateValide($query->du ?? ''),
            'au' => self::dateValide($query->au ?? ''),
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
        $resultat = Journal::lister(Flight::db(), $criteres, $criteres['page'], self::PAR_PAGE_JOURNAL);
        Flight::render('admin_journal', [
            'entrees' => $resultat['items'],
            'total' => $resultat['total'],
            'nbPages' => max(1, (int) ceil($resultat['total'] / self::PAR_PAGE_JOURNAL)),
            'criteres' => $criteres,
            'actions' => Journal::ACTIONS,
            'cibles' => Journal::CIBLES,
        ]);
    }

    private static function dateValide($date): string
    {
        $d = \DateTime::createFromFormat('!Y-m-d', (string) $date);
        return $d && $d->format('Y-m-d') === $date ? $date : '';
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
                foreach ((new ClientModel($db))->supprimerDefinitivement($id) as $image) {
                    ImageUpload::supprimer($image);
                }
            } else {
                Flight::notFound();
                return;
            }
        } catch (\DomainException $e) {
            Flash::erreur(I18n::t("Ce client a {n} commande(s) : il ne peut pas être supprimé définitivement (l'historique des ventes est conservé).", ['n' => $e->getCode()]));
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
