<?php

namespace app\models;

use Flight;
use PDO;

class LoginModel
{
    private $db;

    public function __construct($db) {
        $this->db = $db;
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
