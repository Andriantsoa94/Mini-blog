<?php
declare(strict_types=1);

namespace app\models;

use app\utils\SoftDelete;
use PDO;

class ProfilModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        SoftDelete::assurerColonnes($db);
        $cols = $this->db->query('PRAGMA table_info("user")')->fetchAll(PDO::FETCH_COLUMN, 1);
        if ($cols !== [] && !in_array('email', $cols, true)) {
            $this->db->exec('ALTER TABLE "user" ADD COLUMN email varchar(200) NULL');
        }
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.nom, u.email, u.email_verified_at, u.pending_email, r.libelle AS role
             FROM user u
             JOIN role r ON r.id = u.idType
             WHERE u.id = :id AND u.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function nomPris(string $nom, int $saufId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM user WHERE nom = :nom AND id <> :id AND deleted_at IS NULL');
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->bindValue(':id', $saufId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    /** Vrai si un autre compte actif utilise déjà cette adresse (casse ignorée). */
    public function emailPris(string $email, int $saufId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM user WHERE lower(email) = :email AND id <> :id AND deleted_at IS NULL');
        $stmt->bindValue(':email', mb_strtolower(trim($email)), PDO::PARAM_STR);
        $stmt->bindValue(':id', $saufId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    public function verifierMotDePasse(int $id, string $pwd): bool
    {
        $stmt = $this->db->prepare('SELECT pwd FROM user WHERE id = :id AND deleted_at IS NULL LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $hash = $stmt->fetchColumn();
        return is_string($hash) && password_verify($pwd, $hash);
    }

    /**
     * Met à jour uniquement nom et éventuellement pwd.
     * L'adresse e-mail ne change jamais ici : voir definirEmailEnAttente() (confirmation par e-mail).
     * Le rôle (idType) n'est jamais modifiable ici.
     */
    public function updateProfil(int $id, string $nom, ?string $nouveauPwd = null): void
    {
        if ($nouveauPwd !== null && $nouveauPwd !== '') {
            $stmt = $this->db->prepare('UPDATE user SET nom = :nom, pwd = :pwd WHERE id = :id AND deleted_at IS NULL');
            $stmt->bindValue(':pwd', password_hash($nouveauPwd, PASSWORD_DEFAULT), PDO::PARAM_STR);
        } else {
            $stmt = $this->db->prepare('UPDATE user SET nom = :nom WHERE id = :id AND deleted_at IS NULL');
        }
        $stmt->bindValue(':nom', $nom, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    /** Note la nouvelle adresse à confirmer ; l'adresse actuelle reste active et vérifiée jusqu'à la confirmation. */
    public function definirEmailEnAttente(int $id, string $email): void
    {
        $stmt = $this->db->prepare('UPDATE user SET pending_email = :email WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue(':email', mb_strtolower(trim($email)), PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
