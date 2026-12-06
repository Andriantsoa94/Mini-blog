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
}
