<?php
namespace app\models;

use app\utils\Role;
use app\utils\SoftDelete;
use PDO;

class ClientModel
{
    // Colonnes de tri autorisées (liste blanche : jamais de nom de colonne venant de l'URL)
    public const TRIS = [
        'nom'       => 'u.nom COLLATE NOCASE',
        'produits'  => 'nb_produits',
        'commandes' => 'nb_commandes',
    ];

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
        SoftDelete::assurerColonnes($db);
    }

    // Une page de clients : recherche, tri et comptages en SQL, puis LIMIT/OFFSET.
    // COUNT(DISTINCT …) : avec deux LEFT JOIN, COUNT(*) multiplierait les lignes.
    public function rechercher(array $criteres, int $parPage): array
    {
        $colonne = self::TRIS[$criteres['tri'] ?? 'nom'] ?? self::TRIS['nom'];
        $sens = ($criteres['ordre'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
        $page = max(1, (int) ($criteres['page'] ?? 1));
        $where = "WHERE u.deleted_at IS NULL AND u.idType = :role AND u.nom LIKE :q ESCAPE '!'";
        $q = '%' . strtr(trim((string) ($criteres['q'] ?? '')), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM user u $where");
        $stmt->bindValue(':role', Role::CLIENT, PDO::PARAM_INT);
        $stmt->bindValue(':q', $q, PDO::PARAM_STR);
        $stmt->execute();
        $total = (int) $stmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT u.id, u.nom, COUNT(DISTINCT p.id) AS nb_produits, COUNT(DISTINCT o.id) AS nb_commandes
            FROM user u
            LEFT JOIN Ev_products p ON p.idUser = u.id AND p.deleted_at IS NULL
            LEFT JOIN \"Order\" o ON o.idUser = u.id AND o.deleted_at IS NULL
            $where
            GROUP BY u.id, u.nom
            ORDER BY $colonne $sens, u.id $sens
            LIMIT :limite OFFSET :decalage
        ");
        $stmt->bindValue(':role', Role::CLIENT, PDO::PARAM_INT);
        $stmt->bindValue(':q', $q, PDO::PARAM_STR);
        $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    // Montant des commandes validées ou livrées du client
    public function montantCommandes(int $id): float
    {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(total), 0) FROM \"Order\"
            WHERE idUser = :id AND deleted_at IS NULL AND status IN ('validated', 'delivered')");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return (float) $stmt->fetchColumn();
    }

    // Toutes ses commandes, y compris celles à la corbeille
    public function nbCommandesTotal(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM "Order" WHERE idUser = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT id, nom FROM user WHERE id = :id AND idType = :role AND deleted_at IS NULL");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->bindValue(':role', Role::CLIENT, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function nomPris($nom, $saufId = 0)
    {
        $stmt = $this->db->prepare("SELECT 1 FROM user WHERE nom = :nom AND id <> :id AND deleted_at IS NULL");
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $saufId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    public function create($nom, $pwd)
    {
        $stmt = $this->db->prepare("INSERT INTO user (idType, nom, pwd) VALUES (:role, :nom, :pwd)");
        $stmt->bindValue(':role', Role::CLIENT, PDO::PARAM_INT);
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->bindValue(':pwd', password_hash($pwd, PASSWORD_DEFAULT), PDO::PARAM_STR);
        $stmt->execute();
        return $this->db->lastInsertId();
    }

    public function update($id, $nom, $pwd)
    {
        if ($pwd === '') {
            $stmt = $this->db->prepare("UPDATE user SET nom = :nom WHERE id = :id");
        } else {
            $stmt = $this->db->prepare("UPDATE user SET nom = :nom, pwd = :pwd WHERE id = :id");
            $stmt->bindValue(':pwd', password_hash($pwd, PASSWORD_DEFAULT), PDO::PARAM_STR);
        }
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function delete($id)
    {
        $now = SoftDelete::horodatage();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE user SET deleted_at = :now WHERE id = :id AND idType = :role AND deleted_at IS NULL");
            $stmt->bindValue(':now', $now, PDO::PARAM_INT);
            $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $stmt->bindValue(':role', Role::CLIENT, PDO::PARAM_INT);
            $stmt->execute();

            $rev = $this->db->prepare("UPDATE auth_tokens SET revoked_at = :now WHERE user_id = :id AND revoked_at IS NULL");
            $rev->bindValue(':now', $now, PDO::PARAM_INT);
            $rev->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $rev->execute();

            $this->db->commit();
        } catch (\PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getCorbeille(): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, nom, deleted_at FROM user WHERE idType = :role AND deleted_at IS NOT NULL ORDER BY deleted_at DESC"
        );
        $stmt->bindValue(':role', Role::CLIENT, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restaurer(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE user SET deleted_at = NULL WHERE id = :id AND idType = :role");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':role', Role::CLIENT, PDO::PARAM_INT);
        $stmt->execute();
    }

    /** @return string[] images de ses produits, à effacer du disque par l'appelant */
    public function supprimerDefinitivement(int $id): array
    {
        // On ne perd jamais la trace des ventes : refus si le client a des commandes
        $nb = $this->nbCommandesTotal($id);
        if ($nb > 0) {
            throw new \DomainException('Client avec commandes', $nb);
        }

        $stmt = $this->db->prepare('SELECT image FROM Ev_products WHERE idUser = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $images = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $this->db->beginTransaction();
        try {
            foreach ([
                'DELETE FROM Ev_products WHERE idUser = :id',
                'DELETE FROM auth_tokens WHERE user_id = :id',
                'DELETE FROM user WHERE id = :id AND idType = ' . (int) Role::CLIENT . ' AND deleted_at IS NOT NULL',
            ] as $sql) {
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
            }
            $this->db->commit();
        } catch (\PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $images;
    }
}
