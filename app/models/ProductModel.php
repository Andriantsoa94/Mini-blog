<?php

namespace app\models;

use app\utils\SoftDelete;
use Flight;
use PDO;

class ProductModel
{
    private $db;

    /** L3 : un produit est « en stock bas » à partir de ce seuil (inclus). */
    public const SEUIL_STOCK_BAS = 5;

    public const TRIS = ['recent' => 'p.id', 'nom' => 'p.name', 'prix' => 'p.price'];

    private const SELECT = "SELECT p.id, p.name, p.price, p.image, p.idUser, p.idCategory, p.stock, c.nom AS categorie,
            COALESCE(u.nom, 'E-Varotra') AS vendeur
        FROM Ev_products p
        LEFT JOIN user u ON u.id = p.idUser AND u.deleted_at IS NULL
        LEFT JOIN category c ON c.id = p.idCategory AND c.deleted_at IS NULL";

    private static bool $schemaVerifie = false;

    public function __construct($db)
    {
        $this->db = $db;
        CategoryModel::creerTable($this->db);
        SoftDelete::assurerColonnes($this->db);
        $colonnes = $this->db->query("PRAGMA table_info(Ev_products)")->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('idCategory', $colonnes, true)) {
            $this->db->exec("ALTER TABLE Ev_products ADD COLUMN idCategory INTEGER NULL");
        }
        if (!in_array('stock', $colonnes, true)) {
            $this->db->exec("ALTER TABLE Ev_products ADD COLUMN stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0)");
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
        $where = ['p.deleted_at IS NULL'];
        $params = [];

        $q = trim((string)($criteres['q'] ?? ''));
        if ($q !== '') {
            $where[] = "p.name LIKE :q ESCAPE '!'";
            $params[':q'] = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }

        if (($criteres['categorie'] ?? null) !== null) {
            $where[] = 'p.idCategory = :categorie';
            $params[':categorie'] = $criteres['categorie'];
        }

        if (($criteres['prix_min'] ?? null) !== null) {
            $where[] = 'p.price >= :prix_min';
            $params[':prix_min'] = $criteres['prix_min'];
        }
        if (($criteres['prix_max'] ?? null) !== null) {
            $where[] = 'p.price <= :prix_max';
            $params[':prix_max'] = $criteres['prix_max'];
        }

        if (!empty($criteres['stock_bas'])) {
            $where[] = 'p.stock <= :seuil_stock';
            $params[':seuil_stock'] = self::SEUIL_STOCK_BAS;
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
        return $this->db->query(self::SELECT . " WHERE p.deleted_at IS NULL ORDER BY p.name")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByUser($idUser)
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE p.deleted_at IS NULL AND p.idUser = :idUser ORDER BY p.name");
        $stmt->bindValue(':idUser', (int)$idUser, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProduct($id)
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE p.deleted_at IS NULL AND p.id = :id LIMIT 1");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product;
    }

    public function autresDuVendeur(array $product, int $limite = 4): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . " WHERE p.deleted_at IS NULL AND p.id <> :id AND p.idUser IS :idUser ORDER BY p.id DESC LIMIT :limite"
        );
        $stmt->bindValue(':id', (int)$product['id'], PDO::PARAM_INT);
        $stmt->bindValue(':idUser', $product['idUser'], $product['idUser'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($name, $price, $image, $idUser, $idCategory = null, $stock = 0)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO Ev_products (name, price, image, idUser, idCategory, stock) VALUES (:name, :price, :image, :idUser, :idCategory, :stock)"
        );
        $stmt->bindValue(':stock', (int)$stock, PDO::PARAM_INT);
        $stmt->bindValue(':idCategory', $idCategory, $idCategory === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':price', $price);
        $stmt->bindValue(':image', $image);
        $stmt->bindValue(':idUser', (int)$idUser, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$this->db->lastInsertId();
    }

    public function update($id, $name, $price, $image, $idCategory = null, $stock = 0)
    {
        $stmt = $this->db->prepare(
            "UPDATE Ev_products SET name = :name, price = :price, image = :image, idCategory = :idCategory, stock = :stock WHERE id = :id"
        );
        $stmt->bindValue(':stock', (int)$stock, PDO::PARAM_INT);
        $stmt->bindValue(':idCategory', $idCategory, $idCategory === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':price', $price);
        $stmt->bindValue(':image', $image);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("UPDATE Ev_products SET deleted_at = :now WHERE id = :id AND deleted_at IS NULL");
        $stmt->bindValue(':now', SoftDelete::horodatage(), PDO::PARAM_INT);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function getCorbeille(): array
    {
        return $this->db->query(
            "SELECT id, name, price, image, deleted_at FROM Ev_products WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restaurer(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE Ev_products SET deleted_at = NULL WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function supprimerDefinitivement(int $id): ?string
    {
        $stmt = $this->db->prepare("SELECT image FROM Ev_products WHERE id = :id AND deleted_at IS NOT NULL");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $image = $stmt->fetchColumn();
        if ($image === false) {
            return null;
        }
        $del = $this->db->prepare("DELETE FROM Ev_products WHERE id = :id");
        $del->bindValue(':id', $id, PDO::PARAM_INT);
        $del->execute();
        return is_string($image) ? $image : null;
    }
}
