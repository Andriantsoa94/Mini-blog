<?php

namespace app\models;

use Flight;
use PDO;

class LoginModel
{
    private $db;

    /** Hash d'un mot de passe aléatoire, utilisé quand le nom n'existe pas. */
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

    public function nomExiste($nom) {
        $stmt = $this->db->prepare("SELECT 1 FROM user WHERE nom = :nom LIMIT 1");
        $stmt->bindValue(':nom', trim($nom));
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    public function createUser($nom, $pwd, $idType) {
        $hash = password_hash($pwd, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare(
            "INSERT INTO user (idType, nom, pwd) VALUES (:idType, :nom, :pwd)"
        );
        $stmt->bindValue(':idType', (int) $idType, PDO::PARAM_INT);
        $stmt->bindValue(':nom', trim($nom));
        $stmt->bindValue(':pwd', $hash);
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    /** Le mot de passe n'est jamais stocké en clair : uniquement son hash. */
    public function updatePassword($id, $pwd) {
        $stmt = $this->db->prepare("UPDATE user SET pwd = :pwd WHERE id = :id");
        $stmt->bindValue(':pwd', password_hash($pwd, PASSWORD_DEFAULT));
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    /** Utilisateur (sans mot de passe) avec son rôle lu en base. */
    public function getUserById($id) {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nom, u.idType, r.libelle AS role
             FROM user u
             JOIN role r ON r.id = u.idType
             WHERE u.id = :id
             LIMIT 1"
        );
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Tous les utilisateurs (sans les mots de passe) avec leur nombre de produits, en une requête. */
    public function getAll() {
        $stmt = $this->db->query(
            "SELECT u.id, u.nom, r.libelle AS role, COUNT(p.id) AS nb_produits
             FROM user u
             JOIN role r ON r.id = u.idType
             LEFT JOIN Ev_products p ON p.idUser = u.id
             GROUP BY u.id, u.nom, r.libelle
             ORDER BY u.nom"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function login($nom, $pwd) {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nom, u.pwd, u.idType, r.libelle AS role
             FROM user u
             JOIN role r ON r.id = u.idType
             WHERE u.nom = :nom
             LIMIT 1"
        );
        $stmt->bindValue(':nom', trim($nom));
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // On vérifie TOUJOURS un hash, même si le nom n'existe pas :
        // sinon le temps de réponse révèle quels noms sont inscrits.
        $hash = $user ? $user['pwd'] : self::HASH_FACTICE;
        $ok   = password_verify($pwd, $hash);

        if (!$user || !$ok) {
            return false;
        }

        // Si l'algorithme de hachage par défaut a évolué, on met le hash à jour
        if (password_needs_rehash($user['pwd'], PASSWORD_DEFAULT)) {
            $this->updatePassword((int) $user['id'], $pwd);
        }

        unset($user['pwd']);
        return $user;
    }
}
