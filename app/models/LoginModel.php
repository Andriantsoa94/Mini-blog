<?php

namespace app\models;

use Flight;
use PDO;

class LoginModel
{
    private $db;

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

        if (!$user || !password_verify($pwd, $user['pwd'])) {
            return false;
        }

        unset($user['pwd']);
        return $user;
    }
}
