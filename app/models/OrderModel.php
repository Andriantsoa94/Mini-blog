<?php
namespace app\models;

use PDO;

class OrderModel
{
    public const STATUTS = ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'];

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
        $db->exec('CREATE TABLE IF NOT EXISTS "Order" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            idUser INTEGER NOT NULL,
            status varchar(20) NOT NULL DEFAULT \'draft\' CHECK (status IN (\'draft\', \'validated\', \'delivered\', \'cancelled\')),
            total DECIMAL(10, 2) NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL,
            FOREIGN KEY (idUser) REFERENCES user (id) ON DELETE CASCADE)');
        $db->exec('CREATE TABLE IF NOT EXISTS OrderLine (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            idOrder INTEGER NOT NULL,
            idProduct INTEGER NULL,
            quantity INTEGER NOT NULL CHECK (quantity > 0),
            unit_price DECIMAL(10, 2) NOT NULL CHECK (unit_price > 0),
            FOREIGN KEY (idOrder) REFERENCES "Order" (id) ON DELETE CASCADE,
            FOREIGN KEY (idProduct) REFERENCES Ev_products (id) ON DELETE SET NULL)');
    }

    public function getAll($idUser = null)
    {
        $sql = 'SELECT o.id, o.idUser, o.status, o.total, o.created_at, u.nom AS client
                FROM "Order" o JOIN user u ON u.id = o.idUser';
        if ($idUser !== null) {
            $sql .= ' WHERE o.idUser = :idUser';
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY o.id DESC');
        if ($idUser !== null) {
            $stmt->bindValue(':idUser', (int) $idUser, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare('SELECT o.id, o.idUser, o.status, o.total, o.created_at, u.nom AS client
                FROM "Order" o JOIN user u ON u.id = o.idUser WHERE o.id = :id');
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getLignes($id)
    {
        $stmt = $this->db->prepare("SELECT l.id, l.idProduct, l.quantity, l.unit_price, l.quantity * l.unit_price AS sous_total,
                    COALESCE(p.name, 'Produit supprimé') AS produit
                FROM OrderLine l LEFT JOIN Ev_products p ON p.id = l.idProduct
                WHERE l.idOrder = :id ORDER BY l.id");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($idUser)
    {
        $stmt = $this->db->prepare('INSERT INTO "Order" (idUser, status, total, created_at) VALUES (:idUser, \'draft\', 0, :now)');
        $stmt->bindValue(':idUser', (int) $idUser, PDO::PARAM_INT);
        $stmt->bindValue(':now', time(), PDO::PARAM_INT);
        $stmt->execute();
        return (int) $this->db->lastInsertId();
    }

    public function ajouterLigne($idOrder, $idProduct, $quantite, $prix)
    {
        $this->modifierLignes($idOrder, 'INSERT INTO OrderLine (idOrder, idProduct, quantity, unit_price) VALUES (:id, :produit, :quantite, :prix)',
            [':produit' => (int) $idProduct, ':quantite' => (int) $quantite, ':prix' => $prix]);
    }

    public function changerQuantite($idOrder, $idLigne, $quantite)
    {
        $this->modifierLignes($idOrder, 'UPDATE OrderLine SET quantity = :quantite WHERE id = :ligne AND idOrder = :id',
            [':ligne' => (int) $idLigne, ':quantite' => (int) $quantite]);
    }

    public function supprimerLigne($idOrder, $idLigne)
    {
        $this->modifierLignes($idOrder, 'DELETE FROM OrderLine WHERE id = :ligne AND idOrder = :id', [':ligne' => (int) $idLigne]);
    }

    // Modifie les lignes puis recalcule le total, tout dans la même transaction
    private function modifierLignes($idOrder, $sql, $params)
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params + [':id' => (int) $idOrder]);
            $stmt = $this->db->prepare('UPDATE "Order" SET total = (SELECT COALESCE(SUM(quantity * unit_price), 0) FROM OrderLine WHERE idOrder = :id) WHERE id = :id');
            $stmt->execute([':id' => (int) $idOrder]);
            $this->db->commit();
        } catch (\PDOException $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function changerStatut($id, $statut)
    {
        $stmt = $this->db->prepare('UPDATE "Order" SET status = :statut WHERE id = :id');
        $stmt->bindValue(':statut', $statut, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
