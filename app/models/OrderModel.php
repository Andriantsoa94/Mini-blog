<?php
namespace app\models;

use app\utils\SoftDelete;
use Nette\Utils\DateTimeImmutable;
use PDO;

class OrderModel
{
    /** L3 : une commande « validée » depuis plus de ce nombre de jours est en retard. */
    public const DELAI_RETARD_JOURS = 7;

    public const STATUTS = ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'];

    public const TRANSITIONS = [
        'draft'     => ['validated' => 'proprietaire', 'cancelled' => 'admin'],
        'validated' => ['delivered' => 'admin', 'cancelled' => 'admin'],
    ];

    public static function transitionAutorisee(array $commande, string $statut, bool $admin, bool $proprietaire): bool
    {
        $qui = self::TRANSITIONS[$commande['status']][$statut] ?? null;
        if ($qui === 'admin') {
            return $admin;
        }
        if ($qui === 'proprietaire') {
            return $proprietaire && $commande['total'] > 0;
        }
        return false;
    }

    // Colonnes de tri autorisées (liste blanche : jamais de nom de colonne venant de l'URL)
    public const TRIS = [
        'recent' => 'o.created_at',
        'client' => 'u.nom COLLATE NOCASE',
        'statut' => 'o.status',
        'total'  => 'o.total',
    ];

    private const FROM = ' FROM "Order" o JOIN user u ON u.id = o.idUser';
    private const SELECT = 'SELECT o.id, o.idUser, o.status, o.total, o.created_at, u.nom AS client' . self::FROM;

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
        SoftDelete::assurerColonnes($db);
        $db->exec('CREATE TABLE IF NOT EXISTS order_status_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            idOrder INTEGER NOT NULL,
            ancien_statut VARCHAR(20) NULL,
            nouveau_statut VARCHAR(20) NOT NULL,
            user_id INTEGER NULL,
            cree_le INTEGER NOT NULL,
            FOREIGN KEY (idOrder) REFERENCES "Order" (id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE SET NULL
        )');
    }

    public function getAll($idUser = null)
    {
        if ($idUser === null) {
            return $this->db->query(self::SELECT . ' WHERE o.deleted_at IS NULL ORDER BY o.id DESC')->fetchAll(PDO::FETCH_ASSOC);
        }
        $stmt = $this->db->prepare(self::SELECT . ' WHERE o.deleted_at IS NULL AND o.idUser = :idUser ORDER BY o.id DESC');
        $stmt->bindValue(':idUser', (int) $idUser, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Une page de commandes : recherche, filtre de statut et tri en SQL, puis LIMIT/OFFSET.
    // $idUser = null pour l'admin (toutes les commandes), sinon seulement celles de ce client.
    public function rechercher(array $criteres, int $parPage, ?int $idUser = null): array
    {
        $colonne = self::TRIS[$criteres['tri'] ?? 'recent'] ?? self::TRIS['recent'];
        $sens = ($criteres['ordre'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $page = max(1, (int) ($criteres['page'] ?? 1));
        [$where, $params] = self::conditions($criteres, $idUser);

        $stmt = $this->db->prepare('SELECT COUNT(*)' . self::FROM . " $where");
        self::lier($stmt, $params);
        $stmt->execute();
        $total = (int) $stmt->fetchColumn();

        $stmt = $this->db->prepare(self::SELECT . " $where ORDER BY $colonne $sens, o.id $sens LIMIT :limite OFFSET :decalage");
        self::lier($stmt, $params);
        $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    private static function conditions(array $criteres, ?int $idUser): array
    {
        $where = ['o.deleted_at IS NULL'];
        $params = [];
        if ($idUser !== null) {
            $where[] = 'o.idUser = :idUser';
            $params[':idUser'] = $idUser;
        }
        $statut = $criteres['statut'] ?? null;
        if (is_string($statut) && array_key_exists($statut, self::STATUTS)) {
            $where[] = 'o.status = :statut';
            $params[':statut'] = $statut;
        }
        // Commande en retard : validée depuis plus de DELAI_RETARD_JOURS (date du dernier passage à « validée »,
        // à défaut la date de création). Même règle pour la liste filtrée et pour l'alerte du tableau de bord.
        if (!empty($criteres['retard'])) {
            $where[] = "o.status = 'validated' AND COALESCE(
                (SELECT MAX(h.cree_le) FROM order_status_history h WHERE h.idOrder = o.id AND h.nouveau_statut = 'validated'),
                o.created_at) < :limite_retard";
            $params[':limite_retard'] = time() - self::DELAI_RETARD_JOURS * 86400;
        }
        // Recherche : par numéro (« 12 » ou « #12 ») et, pour l'admin seulement, par nom de client.
        $q = ltrim(trim((string) ($criteres['q'] ?? '')), '#');
        if ($q !== '') {
            $morceaux = [];
            if (ctype_digit($q)) {
                $morceaux[] = 'o.id = :numero';
                $params[':numero'] = (int) $q;
            }
            if ($idUser === null) {
                $morceaux[] = "u.nom LIKE :q ESCAPE '!'";
                $params[':q'] = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            }
            $where[] = $morceaux ? '(' . implode(' OR ', $morceaux) . ')' : '0 = 1';
        }
        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    /** Nombre de commandes en retard (tous clients) : sert à l'alerte du tableau de bord. */
    public function compterRetard(): int
    {
        [$where, $params] = self::conditions(['retard' => 1], null);
        $stmt = $this->db->prepare('SELECT COUNT(*)' . self::FROM . " $where");
        self::lier($stmt, $params);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    private static function lier($stmt, array $params): void
    {
        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE o.deleted_at IS NULL AND o.id = :id');
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getLignes($id)
    {
        $stmt = $this->db->prepare("SELECT l.id, l.quantity, l.unit_price, COALESCE(p.name, 'Produit supprimé') AS produit
                FROM OrderLine l LEFT JOIN Ev_products p ON p.id = l.idProduct
                WHERE l.idOrder = :id ORDER BY l.id");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getHistorique($id)
    {
        $stmt = $this->db->prepare("SELECT h.ancien_statut, h.nouveau_statut, h.cree_le, COALESCE(u.nom, 'Compte supprimé') AS auteur
                FROM order_status_history h LEFT JOIN user u ON u.id = h.user_id
                WHERE h.idOrder = :id ORDER BY h.cree_le, h.id");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($idUser)
    {
        $stmt = $this->db->prepare('INSERT INTO "Order" (idUser, created_at) VALUES (:idUser, :now)');
        $stmt->bindValue(':idUser', (int) $idUser, PDO::PARAM_INT);
        $stmt->bindValue(':now', time(), PDO::PARAM_INT);
        $stmt->execute();
        return (int) $this->db->lastInsertId();
    }

    public function ajouterLigne($idOrder, $idProduct, $quantite, $prix)
    {
        $this->ecrireLigne($idOrder, 'INSERT INTO OrderLine (idOrder, idProduct, quantity, unit_price) VALUES (:id, :produit, :quantite, :prix)',
            [':produit' => (int) $idProduct, ':quantite' => (int) $quantite, ':prix' => $prix]);
    }

    // Quantité 0 = retirer la ligne
    public function modifierLigne($idOrder, $idLigne, $quantite)
    {
        if ($quantite > 0) {
            $this->ecrireLigne($idOrder, 'UPDATE OrderLine SET quantity = :quantite WHERE id = :ligne AND idOrder = :id',
                [':ligne' => (int) $idLigne, ':quantite' => (int) $quantite]);
        } else {
            $this->ecrireLigne($idOrder, 'DELETE FROM OrderLine WHERE id = :ligne AND idOrder = :id', [':ligne' => (int) $idLigne]);
        }
    }

    public function changerStatut($id, $statut, $userId = null)
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT status FROM "Order" WHERE id = :id');
            $stmt->execute([':id' => (int) $id]);
            $ancien = $stmt->fetchColumn();

            $this->db->prepare('UPDATE "Order" SET status = :statut WHERE id = :id')
                ->execute([':statut' => $statut, ':id' => (int) $id]);

            $this->db->prepare('INSERT INTO order_status_history (idOrder, ancien_statut, nouveau_statut, user_id, cree_le)
                    VALUES (:id, :ancien, :nouveau, :user, :now)')
                ->execute([
                    ':id' => (int) $id,
                    ':ancien' => $ancien === false ? null : $ancien,
                    ':nouveau' => $statut,
                    ':user' => $userId === null ? null : (int) $userId,
                    ':now' => time(),
                ]);
            $this->db->commit();
        } catch (\PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function ecrireLigne($idOrder, $sql, $params)
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare($sql)->execute($params + [':id' => (int) $idOrder]);
            $this->db->prepare('UPDATE "Order" SET total = (SELECT COALESCE(SUM(quantity * unit_price), 0) FROM OrderLine WHERE idOrder = :id) WHERE id = :id')
                ->execute([':id' => (int) $idOrder]);
            $this->db->commit();
        } catch (\PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function supprimer($id): bool
    {
        $stmt = $this->db->prepare('UPDATE "Order" SET deleted_at = :now WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue(':now', SoftDelete::horodatage(), PDO::PARAM_INT);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public static function valider(array $data): array
    {
        $erreurs = [];
        $statutAutorise = OrderModel::STATUTS;
        $statut = is_string($data['statut'] ?? null) ? trim($data['statut']) : '';
        $date = is_string($data['date'] ?? null) ? trim($data['date']) : '';

        if (empty($data['client']))                       $erreurs['client']  = 'obligatoire';
        if (!isset($data['montant']) || $data['montant'] < 0) $erreurs['montant'] = 'entier positif attendu';
        if ($statut === "" || !array_key_exists($statut , $statutAutorise)) $erreurs['statut'] = 'valeur interdite';
        if ($date === "") {
            $erreurs['date'] = 'Date Obligatoire';
        } else {
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            $erreursDate = DateTimeImmutable::getLastErrors();
            $aDesErreurs = is_array($erreursDate) && ($erreursDate['warning_count'] > 0 || $erreursDate['error_count'] > 0);

            if ($dt === false || $aDesErreurs || $dt->format('Y-m-d') !== $date) {
                $erreurs['date'] = 'format attendu : AAAA-MM-JJ';
            }
        }

        return $erreurs;
    }
}
