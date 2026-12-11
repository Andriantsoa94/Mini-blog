<?php
declare(strict_types=1);

namespace app\utils;

use PDO;
use PDOException;

/**
 * Journal des actions sensibles : suppressions, restaurations, connexions échouées,
 * changements de rôle. Qui a fait quoi, sur quoi, et quand.
 * Le nom de l'auteur et celui de la cible sont recopiés : ils restent lisibles
 * même si le compte ou l'élément disparaît ensuite.
 */
final class Journal
{
    public const ACTIONS = [
        'suppression' => 'Mise à la corbeille',
        'restauration' => 'Restauration',
        'suppression_definitive' => 'Suppression définitive',
        'connexion_echouee' => 'Connexion échouée',
        'changement_role' => 'Changement de rôle',
    ];

    public const CIBLES = ['produit' => 'Produit', 'categorie' => 'Catégorie', 'client' => 'Client', 'utilisateur' => 'Utilisateur'];

    private const TABLES = [
        'produit' => ['Ev_products', 'name'],
        'categorie' => ['category', 'nom'],
        'client' => ['user', 'nom'],
        'utilisateur' => ['user', 'nom'],
    ];

    public static function assurerTable(PDO $db): void
    {
        $db->exec('CREATE TABLE IF NOT EXISTS journal (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id    INTEGER NULL,
            user_nom   VARCHAR(200) NULL,
            action     VARCHAR(30)  NOT NULL,
            cible_type VARCHAR(20)  NOT NULL,
            cible_id   INTEGER      NULL,
            cible_nom  VARCHAR(255) NULL,
            cree_le    INTEGER      NOT NULL
        )');
        self::rendreCibleIdNullable($db);
        $db->exec('CREATE INDEX IF NOT EXISTS idx_journal_cree_le ON journal (cree_le)');
    }

    /**
     * Une connexion échouée n'a pas toujours de compte (nom inexistant) : cible_id doit accepter NULL.
     * SQLite ne sait pas modifier une colonne : on recrée la table et on recopie les lignes.
     */
    private static function rendreCibleIdNullable(PDO $db): void
    {
        foreach ($db->query('PRAGMA table_info(journal)')->fetchAll(PDO::FETCH_ASSOC) as $colonne) {
            if ($colonne['name'] === 'cible_id' && (int) $colonne['notnull'] === 1) {
                $db->beginTransaction();
                $db->exec('ALTER TABLE journal RENAME TO journal_ancien');
                $db->exec('CREATE TABLE journal (
                    id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NULL, user_nom VARCHAR(200) NULL,
                    action VARCHAR(30) NOT NULL, cible_type VARCHAR(20) NOT NULL, cible_id INTEGER NULL,
                    cible_nom VARCHAR(255) NULL, cree_le INTEGER NOT NULL)');
                $db->exec('INSERT INTO journal SELECT * FROM journal_ancien');
                $db->exec('DROP TABLE journal_ancien');
                $db->commit();
            }
        }
    }

    /** Nom de l'élément, qu'il soit supprimé logiquement ou non (à lire AVANT une suppression définitive). */
    public static function nomCible(PDO $db, string $type, int $id): ?string
    {
        if (!isset(self::TABLES[$type])) {
            return null;
        }
        [$table, $colonne] = self::TABLES[$type];
        $stmt = $db->prepare("SELECT $colonne FROM $table WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $nom = $stmt->fetchColumn();
        return $nom === false ? null : (string) $nom;
    }

    /** Une panne du journal ne doit jamais bloquer l'action elle-même. */
    public static function ecrire(PDO $db, string $action, string $cibleType, ?int $cibleId, ?string $cibleNom = null): void
    {
        if (!isset(self::ACTIONS[$action]) || !isset(self::CIBLES[$cibleType])) {
            return;
        }
        try {
            self::assurerTable($db);
            $user = $_SESSION['user'] ?? null;
            $stmt = $db->prepare('INSERT INTO journal (user_id, user_nom, action, cible_type, cible_id, cible_nom, cree_le)
                VALUES (:u, :un, :a, :t, :i, :n, :c)');
            $stmt->bindValue(':u', $user['id'] ?? null, $user ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':un', $user['nom'] ?? null);
            $stmt->bindValue(':a', $action);
            $stmt->bindValue(':t', $cibleType);
            $stmt->bindValue(':i', $cibleId, $cibleId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':n', $cibleNom);
            $stmt->bindValue(':c', time(), PDO::PARAM_INT);
            $stmt->execute();
        } catch (PDOException $e) {
            error_log('Journal : ' . $e->getMessage());
        }
    }


    public static function lister(PDO $db, array $criteres, int $page, int $parPage): array
    {
        self::assurerTable($db);
        $where = [];
        $params = [];
        if (isset(self::ACTIONS[$criteres['action'] ?? ''])) {
            $where[] = 'action = :a';
            $params[':a'] = $criteres['action'];
        }
        if (($criteres['auteur'] ?? '') !== '') {
            $where[] = "user_nom LIKE :auteur ESCAPE '!'";
            $params[':auteur'] = '%' . strtr($criteres['auteur'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        if (($criteres['du'] ?? '') !== '') {
            $where[] = 'cree_le >= :du';
            $params[':du'] = strtotime($criteres['du'] . ' 00:00:00');
        }
        if (($criteres['au'] ?? '') !== '') {
            $where[] = 'cree_le < :au';
            $params[':au'] = strtotime($criteres['au'] . ' 00:00:00 +1 day');
        }
        $where = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $db->prepare("SELECT COUNT(*) FROM journal $where");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT * FROM journal $where ORDER BY id DESC LIMIT :limite OFFSET :decalage");
        foreach ($params as $cle => $valeur) {
            $stmt->bindValue($cle, $valeur);
        }
        $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', (max(1, $page) - 1) * $parPage, PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }
}
