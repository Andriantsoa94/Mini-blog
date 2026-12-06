<?php
namespace app\models;

use Flight;
use PDO;

class ProductModel
{
    private $db;

    /** Tris autorisés : clé dans l'URL => colonne SQL. */
    public const TRIS = ['recent' => 'id', 'nom' => 'name', 'prix' => 'price'];

    public function __construct($db)
    {
        $this->db = $db;
    }
    
    /**
     * Une page de produits + le nombre total : on ne charge jamais toute la table.
     * Le tri est fait par la base AVANT la pagination : il porte sur tous les produits.
     * @return array{items: array<int,array<string,mixed>>, total: int}
     */
    public function rechercher(int $page, int $parPage, string $tri = 'recent', string $ordre = 'desc'): array
    {
        // Liste blanche : la colonne ne vient jamais directement de l'URL
        $colonne = self::TRIS[$tri] ?? 'id';
        $sens    = $ordre === 'asc' ? 'ASC' : 'DESC';

        $total = (int) $this->db->query("SELECT COUNT(*) FROM Ev_products")->fetchColumn();

        $stmt = $this->db->prepare("SELECT * FROM Ev_products ORDER BY $colonne $sens, id $sens LIMIT :limite OFFSET :decalage");
        $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    public function getByUser($idUser)
    {
        $stmt = $this->db->prepare("SELECT * FROM Ev_products WHERE idUser = :idUser ORDER BY name");
        $stmt->bindValue(':idUser', (int) $idUser, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProduct($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM Ev_products WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product;
    }

    public function create($name, $price, $image, $idUser)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO Ev_products (name, price, image, idUser) VALUES (:name, :price, :image, :idUser)"
        );
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':price', $price);
        $stmt->bindValue(':image', $image);
        $stmt->bindValue(':idUser', (int) $idUser, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    public function update($id, $name, $price, $image)
    {
        $stmt = $this->db->prepare(
            "UPDATE Ev_products SET name = :name, price = :price, image = :image WHERE id = :id"
        );
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':price', $price);
        $stmt->bindValue(':image', $image);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM Ev_products WHERE id = :id");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
