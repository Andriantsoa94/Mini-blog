<?php
namespace app\models;

use Flight;
use PDO;

class ProductModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }
    
    public function getAll()
    {
        $stmt = $this->db->prepare("SELECT * FROM Ev_products");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
