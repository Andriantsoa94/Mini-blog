<?php

namespace app\models;

use Flight;
use PDO;

class LoginModel
{
    private static bool $schemaVerifie = false;

    private $db;

    private const HASH_FACTICE = '$2y$10$Uwmm6A7hSatxS/.u1VOI8eFdYyjcVSG4AZZ0jds100H788Sh66aYi';

    public function __construct($db) {
        $this->db = $db;

        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS tentative_connexion (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom varchar(50) NOT NULL,
                ip varchar(45) NOT NULL,
                date_tentative INTEGER NOT NULL
            )"
        );

        if (!self::$schemaVerifie) {
            $colonnes = $this->db->query("PRAGMA table_info(user)")->fetchAll(PDO::FETCH_COLUMN, 1);
            if (!in_array('cree_le', $colonnes, true)) {
                $this->db->exec("ALTER TABLE user ADD COLUMN cree_le INTEGER NULL");
            }
            $this->db->exec("CREATE INDEX IF NOT EXISTS idx_user_cree_le ON user (cree_le)");
            self::$schemaVerifie = true;
        }
    }

    public function compterUtilisateurs(): int {
        return (int) $this->db->query("SELECT COUNT(*) FROM user")->fetchColumn();
    }

    public function compterNouveauxDepuis(int $depuis): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM user WHERE cree_le >= :depuis");
        $stmt->execute([':depuis' => $depuis]);
        return (int) $stmt->fetchColumn();
    }

    public function compterComptesBloques(int $depuis, int $maxTentatives): int {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM (
                SELECT nom, ip FROM tentative_connexion
                WHERE date_tentative > :depuis
                GROUP BY nom, ip
                HAVING COUNT(*) >= :max
            )"
        );
        $stmt->bindValue(':depuis', $depuis, PDO::PARAM_INT);
        $stmt->bindValue(':max', $maxTentatives, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function compterTentatives($nom, $ip, $depuis) {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM tentative_connexion
             WHERE nom = :nom AND ip = :ip AND date_tentative > :depuis"
        );
        $stmt->bindValue(':nom', trim($nom));
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':depuis', (int) $depuis, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function premiereTentative($nom, $ip, $depuis) {
        $stmt = $this->db->prepare(
            "SELECT MIN(date_tentative) FROM tentative_connexion
             WHERE nom = :nom AND ip = :ip AND date_tentative > :depuis"
        );
        $stmt->bindValue(':nom', trim($nom));
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':depuis', (int) $depuis, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function ajouterTentative($nom, $ip) {
        $stmt = $this->db->prepare(
            "INSERT INTO tentative_connexion (nom, ip, date_tentative) VALUES (:nom, :ip, :date)"
        );
        $stmt->bindValue(':nom', trim($nom));
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':date', time(), PDO::PARAM_INT);
        $stmt->execute();
    }

    public function effacerTentatives($nom, $ip) {
        $stmt = $this->db->prepare(
            "DELETE FROM tentative_connexion WHERE nom = :nom AND ip = :ip"
        );
        $stmt->bindValue(':nom', trim($nom));
        $stmt->bindValue(':ip', $ip);
        $stmt->execute();
    }

    public function creerJeton($userId, $tokenHash, $expiresAt, $now) {
        $stmt = $this->db->prepare(
            'INSERT INTO auth_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (:user_id, :token_hash, :expires_at, :created_at)'
        );
        $stmt->execute([
            'user_id'    => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'created_at' => $now,
        ]);
    }

    public function nomExiste($nom) {
        $stmt = $this->db->prepare("SELECT 1 FROM user WHERE nom = :nom AND deleted_at IS NULL LIMIT 1");
        $stmt->bindValue(':nom', trim($nom));
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    /** Vrai si un compte actif utilise déjà cette adresse (casse ignorée). */
    public function emailExiste($email): bool {
        $stmt = $this->db->prepare("SELECT 1 FROM user WHERE lower(email) = :email AND deleted_at IS NULL LIMIT 1");
        $stmt->bindValue(':email', mb_strtolower(trim($email)));
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    public function createUser($nom, $pwd, $idType, $email = null) {
        $hash = password_hash($pwd, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare(
            "INSERT INTO user (idType, nom, email, pwd, cree_le) VALUES (:idType, :nom, :email, :pwd, :cree_le)"
        );
        $emailVal = ($email === null || trim($email) === '') ? null : mb_strtolower(trim($email));
        $stmt->bindValue(':email', $emailVal, $emailVal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':cree_le', time(), PDO::PARAM_INT);
        $stmt->bindValue(':idType', (int) $idType, PDO::PARAM_INT);
        $stmt->bindValue(':nom', trim($nom));
        $stmt->bindValue(':pwd', $hash);
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    public function updatePassword($id, $pwd) {
        $stmt = $this->db->prepare("UPDATE user SET pwd = :pwd WHERE id = :id");
        $stmt->bindValue(':pwd', password_hash($pwd, PASSWORD_DEFAULT));
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function trouverJeton($tokenHash) {
        $stmt = $this->db->prepare(
            'SELECT user_id, expires_at, revoked_at FROM auth_tokens WHERE token_hash = :hash LIMIT 1'
        );
        $stmt->execute(['hash' => $tokenHash]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function revoquerJeton($tokenHash) {
        $stmt = $this->db->prepare(
            'UPDATE auth_tokens SET revoked_at = :now WHERE token_hash = :hash AND revoked_at IS NULL'
        );
        $stmt->execute(['now' => time(), 'hash' => $tokenHash]);
    }

    public function getProfil($id) {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nom, u.cree_le, r.libelle AS role,
                    (SELECT COUNT(*) FROM Ev_products p WHERE p.idUser = u.id AND p.supprime_le IS NULL) AS nb_produits
             FROM user u
             JOIN role r ON r.id = u.idType
             WHERE u.id = :id
             LIMIT 1"
        );
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function verifierMotDePasse($id, $pwd): bool {
        $stmt = $this->db->prepare("SELECT pwd FROM user WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        $hash = $stmt->fetchColumn();
        return password_verify((string) $pwd, $hash !== false ? $hash : self::HASH_FACTICE) && $hash !== false;
    }

    public function revoquerAutresJetons($userId, $tokenHashGarde) {
        $stmt = $this->db->prepare(
            "UPDATE auth_tokens SET revoked_at = :now
             WHERE user_id = :user_id AND token_hash <> :garde AND revoked_at IS NULL"
        );
        $stmt->bindValue(':now', time(), PDO::PARAM_INT);
        $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
        $stmt->bindValue(':garde', (string) $tokenHashGarde);
        $stmt->execute();
    }

    public function getUserById($id) {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nom, u.idType, r.libelle AS role
             FROM user u
             JOIN role r ON r.id = u.idType
             WHERE u.id = :id AND u.deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function compterAdmins(): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM user WHERE idType = :admin AND deleted_at IS NULL");
        $stmt->bindValue(':admin', \app\utils\Role::ADMIN, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function changerRole($id, $idType) {
        $stmt = $this->db->prepare("UPDATE user SET idType = :type WHERE id = :id AND deleted_at IS NULL");
        $stmt->bindValue(':type', (int) $idType, PDO::PARAM_INT);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function getAll() {
        $stmt = $this->db->query(
            "SELECT u.id, u.nom, u.idType, r.libelle AS role, COUNT(p.id) AS nb_produits
             FROM user u
             JOIN role r ON r.id = u.idType
             LEFT JOIN Ev_products p ON p.idUser = u.id AND p.deleted_at IS NULL
             WHERE u.deleted_at IS NULL
             GROUP BY u.id, u.nom, u.idType, r.libelle
             ORDER BY u.nom"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function login($nom, $pwd) {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nom, u.pwd, u.idType, r.libelle AS role
             FROM user u
             JOIN role r ON r.id = u.idType
             WHERE u.nom = :nom AND u.deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->bindValue(':nom', trim($nom));
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $hash = $user ? $user['pwd'] : self::HASH_FACTICE;
        $ok   = password_verify($pwd, $hash);

        if (!$user || !$ok) {
            return false;
        }

        if (password_needs_rehash($user['pwd'], PASSWORD_DEFAULT)) {
            $this->updatePassword((int) $user['id'], $pwd);
        }

        unset($user['pwd']);
        return $user;
    }
}
