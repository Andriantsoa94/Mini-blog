<?php
namespace app\models;

use app\utils\SoftDelete;
use PDO;

class CategoryModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
        self::creerTable($db);
        SoftDelete::assurerColonnes($db);
    }

    public static function creerTable($db)
    {
        $db->exec("CREATE TABLE IF NOT EXISTS category (id INTEGER PRIMARY KEY AUTOINCREMENT, nom varchar(50) NOT NULL UNIQUE, deleted_at INTEGER NULL)");
    }

    public function getAll()
    {
        $stmt = $this->db->query("
            SELECT c.id, c.nom, COUNT(p.id) AS nb_produits
            FROM category c
            LEFT JOIN Ev_products p ON p.idCategory = c.id AND p.deleted_at IS NULL
            WHERE c.deleted_at IS NULL
            GROUP BY c.id, c.nom
            ORDER BY c.nom ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT id, nom FROM category WHERE id = :id AND deleted_at IS NULL");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function compterProduits($id)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM Ev_products WHERE idCategory = :id AND deleted_at IS NULL");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function nomPris($nom, $saufId = 0)
    {
        $stmt = $this->db->prepare("SELECT 1 FROM category WHERE nom = :nom COLLATE NOCASE AND id <> :id AND deleted_at IS NULL");
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $saufId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    public function create($nom)
    {
        $stmt = $this->db->prepare("INSERT INTO category (nom) VALUES (:nom)");
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->execute();
        return $this->db->lastInsertId();
    }

    public function update($id, $nom)
    {
        $stmt = $this->db->prepare("UPDATE category SET nom = :nom WHERE id = :id");
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("UPDATE category SET deleted_at = :now WHERE id = :id AND deleted_at IS NULL");
        $stmt->bindValue(':now', SoftDelete::horodatage(), PDO::PARAM_INT);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function getCorbeille(): array
    {
        return $this->db->query(
            "SELECT id, nom, deleted_at FROM category WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restaurer(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE category SET deleted_at = NULL WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function supprimerDefinitivement(int $id): void
    {
        $this->db->beginTransaction();
        try {
            foreach (['UPDATE Ev_products SET idCategory = NULL WHERE idCategory = :id', 'DELETE FROM category WHERE id = :id AND deleted_at IS NOT NULL'] as $sql) {
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
            }
            $this->db->commit();
        } catch (\PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
