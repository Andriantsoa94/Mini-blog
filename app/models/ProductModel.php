<?php

namespace app\models;

use Flight;
use PDO;

class ProductModel
{
    private $db;

    public const TRIS = ['recent' => 'p.id', 'nom' => 'p.name', 'prix' => 'p.price'];

    private const SELECT = "SELECT p.id, p.name, p.price, p.image, p.idUser, COALESCE(u.nom, 'E-Varotra') AS vendeur
        FROM Ev_products p
        LEFT JOIN user u ON u.id = p.idUser";

    private static bool $schemaVerifie = false;

    public function __construct($db)
    {
        $this->db = $db;

        if (!self::$schemaVerifie) {
            $colonnes = $this->db->query("PRAGMA table_info(Ev_products)")->fetchAll(PDO::FETCH_COLUMN, 1);
            foreach (['supprime_le', 'cree_le'] as $colonne) {
                if (!in_array($colonne, $colonnes, true)) {
                    $this->db->exec("ALTER TABLE Ev_products ADD COLUMN $colonne INTEGER NULL");
                }
            }
            $this->db->exec("CREATE INDEX IF NOT EXISTS idx_products_cree_le ON Ev_products (cree_le)");
            self::$schemaVerifie = true;
        }
    }

    public function rechercher(array $criteres, int $parPage): array
    {
        $colonne = self::TRIS[$criteres['tri'] ?? 'recent'] ?? 'p.id';
        $sens = ($criteres['ordre'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $page = max(1, (int)($criteres['page'] ?? 1));

        [$where, $params] = self::conditions($criteres);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM Ev_products p $where");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare(
            self::SELECT . " $where ORDER BY $colonne $sens, p.id $sens LIMIT :limite OFFSET :decalage"
        );
        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }
        $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    private static function conditions(array $criteres): array
    {
        $where = ['p.supprime_le IS NULL'];
        $params = [];

        $q = trim((string)($criteres['q'] ?? ''));
        if ($q !== '') {
            $where[] = "p.name LIKE :q ESCAPE '!'";
            $params[':q'] = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }

        if (($criteres['prix_min'] ?? null) !== null) {
            $where[] = 'p.price >= :prix_min';
            $params[':prix_min'] = $criteres['prix_min'];
        }
        if (($criteres['prix_max'] ?? null) !== null) {
            $where[] = 'p.price <= :prix_max';
            $params[':prix_max'] = $criteres['prix_max'];
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    public function compter(array $criteres = []): int
    {
        [$where, $params] = self::conditions($criteres);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM Ev_products p $where");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function compterAjoutesDepuis(int $depuis): int
    {
        [$where, $params] = self::conditions([]);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM Ev_products p $where AND p.cree_le >= :depuis");
        $stmt->execute($params + [':depuis' => $depuis]);
        return (int)$stmt->fetchColumn();
    }

    public function ajoutesParSemaine(int $debut, int $nbSemaines): array
    {
        [$where, $params] = self::conditions([]);
        $stmt = $this->db->prepare(
            "SELECT (p.cree_le - :debut) / 604800 AS semaine, COUNT(*) AS nb
             FROM Ev_products p $where AND p.cree_le >= :debut
             GROUP BY semaine"
        );
        $stmt->execute($params + [':debut' => $debut]);
        $semaines = array_fill(0, $nbSemaines, 0);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $i = (int)$ligne['semaine'];
            if ($i >= 0 && $i < $nbSemaines) {
                $semaines[$i] = (int)$ligne['nb'];
            }
        }
        return $semaines;
    }

    public function getAll(): array
    {
        return $this->db->query(self::SELECT . " WHERE p.supprime_le IS NULL ORDER BY p.name")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByUser($idUser)
    {
        $stmt = $this->db->prepare("SELECT id, name, price, image, idUser FROM Ev_products WHERE idUser = :idUser AND supprime_le IS NULL ORDER BY name");
        $stmt->bindValue(':idUser', (int)$idUser, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProduct($id)
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE p.id = :id AND p.supprime_le IS NULL LIMIT 1");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product;
    }

    public function autresDuVendeur(array $product, int $limite = 4): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . " WHERE p.id <> :id AND p.idUser IS :idUser AND p.supprime_le IS NULL ORDER BY p.id DESC LIMIT :limite"
        );
        $stmt->bindValue(':id', (int)$product['id'], PDO::PARAM_INT);
        $stmt->bindValue(':idUser', $product['idUser'], $product['idUser'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($name, $price, $image, $idUser)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO Ev_products (name, price, image, idUser, cree_le) VALUES (:name, :price, :image, :idUser, :cree_le)"
        );
        $stmt->bindValue(':cree_le', time(), PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':price', $price);
        $stmt->bindValue(':image', $image);
        $stmt->bindValue(':idUser', (int)$idUser, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function update($id, $name, $price, $image)
    {
        $stmt = $this->db->prepare(
            "UPDATE Ev_products SET name = :name, price = :price, image = :image WHERE id = :id"
        );
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':price', $price);
        $stmt->bindValue(':image', $image);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("UPDATE Ev_products SET supprime_le = :now WHERE id = :id AND supprime_le IS NULL");
        $stmt->bindValue(':now', time(), PDO::PARAM_INT);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function compterSupprimes(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM Ev_products WHERE supprime_le IS NOT NULL")->fetchColumn();
    }

    public function getSupprimes(): array
    {
        return $this->db->query(
            "SELECT p.id, p.name, p.price, p.image, p.idUser, p.supprime_le, COALESCE(u.nom, 'E-Varotra') AS vendeur
             FROM Ev_products p
             LEFT JOIN user u ON u.id = p.idUser
             WHERE p.supprime_le IS NOT NULL
             ORDER BY p.supprime_le DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSupprime($id)
    {
        $stmt = $this->db->prepare(
            "SELECT p.id, p.name, p.price, p.image, p.idUser, p.supprime_le, COALESCE(u.nom, 'E-Varotra') AS vendeur
             FROM Ev_products p
             LEFT JOIN user u ON u.id = p.idUser
             WHERE p.id = :id AND p.supprime_le IS NOT NULL
             LIMIT 1"
        );
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function restaurer($id)
    {
        $stmt = $this->db->prepare("UPDATE Ev_products SET supprime_le = NULL WHERE id = :id AND supprime_le IS NOT NULL");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function supprimerDefinitivement($id)
    {
        $stmt = $this->db->prepare("DELETE FROM Ev_products WHERE id = :id AND supprime_le IS NOT NULL");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
