<?php
declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Jetons de vérification d'adresse e-mail (inscription et changement d'adresse).
 * Seul le hash SHA-256 est stocké ; la table n'a pas de colonne d'adresse :
 * si user.pending_email est renseigné, la confirmation applique cette adresse.
 */
class EmailVerificationModel
{
    /** Durée de validité d'un lien : 24 heures. */
    public const DUREE = 86400;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Enregistre un jeton ; les jetons non utilisés du même compte sont invalidés (un seul lien valide). */
    public function creer(int $userId, string $tokenHash, int $expiresAt): void
    {
        $now = time();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE email_verification SET used_at = :now WHERE user_id = :user_id AND used_at IS NULL'
            );
            $stmt->bindValue(':now', $now, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = $this->db->prepare(
                'INSERT INTO email_verification (user_id, token_hash, expires_at, created_at)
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

    /** Nombre de liens envoyés à ce compte depuis l'instant $depuis (chaque envoi crée une ligne). */
    public function compterEnvois(int $userId, int $depuis): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM email_verification WHERE user_id = :user_id AND created_at > :depuis'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':depuis', $depuis, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** Date du plus ancien envoi de la fenêtre (0 s'il n'y en a pas). */
    public function premierEnvoi(int $userId, int $depuis): int
    {
        $stmt = $this->db->prepare(
            'SELECT MIN(created_at) FROM email_verification WHERE user_id = :user_id AND created_at > :depuis'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':depuis', $depuis, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** Ligne du jeton (id, user_id, expires_at, used_at) à partir de son hash, ou false. */
    public function trouver(string $tokenHash): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id, user_id, expires_at, used_at FROM email_verification WHERE token_hash = :hash LIMIT 1'
        );
        $stmt->bindValue(':hash', $tokenHash, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Confirme l'adresse, en une transaction : consomme le jeton (usage unique) puis marque l'adresse comme vérifiée.
     * Si un changement d'adresse est en attente, la nouvelle adresse remplace l'ancienne.
     *
     * @return string 'ok', 'invalide' (jeton utilisé, expiré ou compte supprimé) ou 'prise' (adresse devenue indisponible)
     */
    public function confirmer(int $id, int $userId): string
    {
        $now = time();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE email_verification SET used_at = :now
                 WHERE id = :id AND user_id = :user_id AND used_at IS NULL AND expires_at > :now'
            );
            $stmt->bindValue(':now', $now, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return 'invalide';
            }

            $stmt = $this->db->prepare('SELECT pending_email FROM user WHERE id = :id AND deleted_at IS NULL');
            $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $pending = $stmt->fetchColumn();
            if ($pending === false) {
                $this->db->rollBack();
                return 'invalide';
            }

            if ($pending !== null && $pending !== '') {
                $stmt = $this->db->prepare(
                    'UPDATE user SET email = :email, pending_email = NULL, email_verified_at = :now WHERE id = :id'
                );
                $stmt->bindValue(':email', mb_strtolower($pending), PDO::PARAM_STR);
            } else {
                $stmt = $this->db->prepare(
                    'UPDATE user SET email_verified_at = COALESCE(email_verified_at, :now) WHERE id = :id'
                );
            }
            $stmt->bindValue(':now', $now, PDO::PARAM_INT);
            $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
            try {
                $stmt->execute();
            } catch (\PDOException $e) {
                // Index unique sur l'adresse : quelqu'un d'autre l'a prise entre-temps.
                $this->db->rollBack();
                return 'prise';
            }

            $this->db->commit();
            return 'ok';
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
