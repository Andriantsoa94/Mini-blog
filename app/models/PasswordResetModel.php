<?php
declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Jetons de réinitialisation du mot de passe.
 * Seul le hash SHA-256 du jeton est stocké : le jeton en clair n'existe que dans le lien envoyé.
 */
class PasswordResetModel
{
    /** Durée de validité d'un jeton : 30 minutes. */
    public const DUREE = 1800;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Compte actif correspondant à l'adresse (comparaison en minuscules), ou false. */
    public function trouverUtilisateurParEmail(string $email): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom, email FROM user WHERE email = :email AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->bindValue(':email', mb_strtolower(trim($email)), PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Note une demande de réinitialisation, que l'adresse existe ou non (la limite ne révèle rien). */
    public function enregistrerDemande(string $email, string $ip): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO reset_demande (email, ip, cree_le) VALUES (:email, :ip, :cree_le)'
        );
        $stmt->bindValue(':email', mb_strtolower(trim($email)), PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
        $stmt->bindValue(':cree_le', time(), PDO::PARAM_INT);
        $stmt->execute();
    }

    /** Nombre de demandes pour cette adresse depuis l'instant $depuis (timestamp). */
    public function compterDemandes(string $email, int $depuis): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM reset_demande WHERE email = :email AND cree_le > :depuis'
        );
        $stmt->bindValue(':email', mb_strtolower(trim($email)), PDO::PARAM_STR);
        $stmt->bindValue(':depuis', $depuis, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** Date de la plus ancienne demande de la fenêtre (0 s'il n'y en a pas). */
    public function premiereDemande(string $email, int $depuis): int
    {
        $stmt = $this->db->prepare(
            'SELECT MIN(cree_le) FROM reset_demande WHERE email = :email AND cree_le > :depuis'
        );
        $stmt->bindValue(':email', mb_strtolower(trim($email)), PDO::PARAM_STR);
        $stmt->bindValue(':depuis', $depuis, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** Enregistre un jeton ; les jetons non utilisés du même compte sont invalidés (un seul lien valide à la fois). */
    public function creer(int $userId, string $tokenHash, int $expiresAt): void
    {
        $now = time();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE password_reset SET used_at = :now WHERE user_id = :user_id AND used_at IS NULL'
            );
            $stmt->bindValue(':now', $now, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = $this->db->prepare(
                'INSERT INTO password_reset (user_id, token_hash, expires_at, created_at)
                 VALUES (:user_id, :token_hash, :expires_at, :created_at)'
            );
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':token_hash', $tokenHash, PDO::PARAM_STR);
            $stmt->bindValue(':expires_at', $expiresAt, PDO::PARAM_INT);
            $stmt->bindValue(':created_at', $now, PDO::PARAM_INT);
            $stmt->execute();

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Ligne du jeton (id, user_id, expires_at, used_at) à partir de son hash, ou false. */
    public function trouver(string $tokenHash): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id, user_id, expires_at, used_at FROM password_reset WHERE token_hash = :hash LIMIT 1'
        );
        $stmt->bindValue(':hash', $tokenHash, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Marque le jeton comme utilisé s'il est encore valide.
     * Atomique : si deux requêtes arrivent ensemble, une seule renvoie true.
     */
    public function consommer(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE password_reset SET used_at = :now
             WHERE id = :id AND used_at IS NULL AND expires_at > :now'
        );
        $stmt->bindValue(':now', time(), PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    /**
     * Applique le nouveau mot de passe, en une seule transaction :
     * consomme le jeton (usage unique), change le hash, invalide les autres liens du compte
     * et révoque toutes les sessions « se souvenir de moi » (auth_tokens).
     * Renvoie false, sans rien modifier, si le jeton a été utilisé ou a expiré entre-temps.
     */
    public function reinitialiser(int $resetId, int $userId, string $pwdHash): bool
    {
        $now = time();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE password_reset SET used_at = :now
                 WHERE id = :id AND user_id = :user_id AND used_at IS NULL AND expires_at > :now'
            );
            $stmt->bindValue(':now', $now, PDO::PARAM_INT);
            $stmt->bindValue(':id', $resetId, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare('UPDATE user SET pwd = :pwd WHERE id = :id AND deleted_at IS NULL');
            $stmt->bindValue(':pwd', $pwdHash, PDO::PARAM_STR);
            $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'UPDATE password_reset SET used_at = :now WHERE user_id = :user_id AND used_at IS NULL'
            );
            $stmt->bindValue(':now', $now, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = $this->db->prepare(
                'UPDATE auth_tokens SET revoked_at = :now WHERE user_id = :user_id AND revoked_at IS NULL'
            );
            $stmt->bindValue(':now', $now, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
