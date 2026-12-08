<?php
namespace app\models;

use app\utils\Role;
use app\utils\SoftDelete;
use PDO;

class ClientModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
        SoftDelete::assurerColonnes($db);
    }

    public function getAll($recherche = '')
    {
        if (!is_string($recherche)) {
            $recherche = '';
        }

        $stmt = $this->db->prepare("
            SELECT u.id, u.nom, COUNT(p.id) AS nb_produits
            FROM user u
            LEFT JOIN Ev_products p ON p.idUser = u.id AND p.deleted_at IS NULL
            WHERE u.deleted_at IS NULL AND u.idType = :role AND u.nom LIKE :q ESCAPE '!'
            GROUP BY u.id, u.nom
            ORDER BY u.nom ASC
        ");
        $stmt->bindValue(':role', Role::CLIENT, PDO::PARAM_INT);
        $stmt->bindValue(':q', '%' . strtr(trim($recherche), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%', PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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

    public function supprimerDefinitivement(int $id): void
    {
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
    }
}
