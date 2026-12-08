<?php
namespace app\models;

use app\utils\SoftDelete;
use PDO;

class OrderModel
{
    public const STATUTS = ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'];

    private const SELECT = 'SELECT o.id, o.idUser, o.status, o.total, o.created_at, u.nom AS client FROM "Order" o JOIN user u ON u.id = o.idUser';

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
        SoftDelete::assurerColonnes($db);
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

    public function changerStatut($id, $statut)
    {
        $stmt = $this->db->prepare('UPDATE "Order" SET status = :statut WHERE id = :id');
        $stmt->bindValue(':statut', $statut, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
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
}
