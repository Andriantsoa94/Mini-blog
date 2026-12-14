<?php
declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Préférences de l'utilisateur, enregistrées en base (et non en session) :
 * on les retrouve après une déconnexion, depuis n'importe quel navigateur.
 */
class PreferenceModel
{
    public const LANGUES = ['fr' => 'Français', 'en' => 'English'];

    public const DEFAUTS = ['langue' => 'fr', 'notifications' => true];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        self::assurerTable($db);
    }

    /** Une base créée avant la partie 2 n'a pas la table : on la crée au premier usage. */
    public static function assurerTable(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS UserPreference (
            user_id       INTEGER    PRIMARY KEY,
            langue        VARCHAR(2) NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
            notifications INTEGER    NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
            modifie_le    INTEGER    NOT NULL,
            FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
        )");
    }

    /** @return array{langue: string, notifications: bool} */
    public function get(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT langue, notifications FROM UserPreference WHERE user_id = :id');
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($ligne === false) {
            return self::DEFAUTS;
        }
        return [
            'langue' => isset(self::LANGUES[$ligne['langue']]) ? $ligne['langue'] : self::DEFAUTS['langue'],
            'notifications' => (int) $ligne['notifications'] === 1,
        ];
    }

    public function enregistrer(int $userId, string $langue, bool $notifications): void
    {
        if (!isset(self::LANGUES[$langue])) {
            throw new \InvalidArgumentException("Langue inconnue : $langue");
        }
        $stmt = $this->db->prepare('INSERT INTO UserPreference (user_id, langue, notifications, modifie_le)
            VALUES (:id, :langue, :notif, :now)
            ON CONFLICT (user_id) DO UPDATE SET langue = excluded.langue,
                notifications = excluded.notifications, modifie_le = excluded.modifie_le');
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':langue', $langue);
        $stmt->bindValue(':notif', $notifications ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':now', time(), PDO::PARAM_INT);
        $stmt->execute();
    }
}
