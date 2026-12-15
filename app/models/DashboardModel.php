<?php
declare(strict_types=1);

namespace app\models;

use app\utils\SoftDelete;
use PDO;

class DashboardModel
{
    public const PERIODES = [
        'jour' => "Aujourd'hui",
        '7j'   => '7 derniers jours',
        '30j'  => '30 derniers jours',
        'tout' => 'Depuis le début',
    ];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        SoftDelete::assurerColonnes($db);
    }

    public static function debutPeriode(string $periode): int
    {
        return match ($periode) {
            'jour' => (int) strtotime('today'),
            '7j'   => (int) strtotime('-6 days today'),
            '30j'  => (int) strtotime('-29 days today'),
            default => 0,
        };
    }

    /**
     * Agrège les 3 KPIs principaux en SQL avec les mêmes règles que OrderModel::getAll()
     * (deleted_at IS NULL, CA sur statuts validated/delivered).
     */
    public function indicateurs(string $periode = '30j'): array
    {
        $debut = self::debutPeriode($periode);
        $debutJour = (int) strtotime('today');

        $sql = 'SELECT
                    COALESCE(SUM(CASE WHEN created_at >= :debut_jour THEN 1 ELSE 0 END), 0) AS commandes_jour,
                    COALESCE(SUM(CASE WHEN created_at >= :debut AND status IN (\'validated\', \'delivered\') THEN total ELSE 0 END), 0) AS ca,
                    COALESCE(SUM(CASE WHEN created_at >= :debut AND status IN (\'draft\', \'validated\') THEN 1 ELSE 0 END), 0) AS en_attente,
                    COALESCE(SUM(CASE WHEN created_at >= :debut THEN 1 ELSE 0 END), 0) AS total_commandes
                FROM "Order"
                WHERE deleted_at IS NULL';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':debut_jour', $debutJour, PDO::PARAM_INT);
        $stmt->bindValue(':debut', $debut, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'commandes_jour'  => (int) ($row['commandes_jour'] ?? 0),
            'ca'              => (float) ($row['ca'] ?? 0),
            'en_attente'      => (int) ($row['en_attente'] ?? 0),
            'total_commandes' => (int) ($row['total_commandes'] ?? 0),
        ];
    }

    /**
     * Alertes (état actuel, indépendant de la période). Le calcul est fait en SQL avec exactement les conditions
     * des listes filtrées (ProductModel / OrderModel::conditions()), donc alerte et liste ne peuvent pas diverger.
     *
     * @return array{stock_bas: int, retard: int}
     */
    public function alertes(): array
    {
        return [
            'stock_bas' => (new ProductModel($this->db))->compter(['stock_bas' => 1]),
            'retard'    => (new OrderModel($this->db))->compterRetard(),
        ];
    }

    /**
     * Série chronologique par jour pour le graphique d'évolution.
     *
     * @return list<array{jour: string, nb_commandes: int, ca: float}>
     */
    public function evolutionParJour(string $periode = '30j'): array
    {
        $debut = self::debutPeriode($periode);
        $sql = 'SELECT
                    date(created_at, \'unixepoch\', \'localtime\') AS jour,
                    COUNT(*) AS nb_commandes,
                    COALESCE(SUM(CASE WHEN status IN (\'validated\', \'delivered\') THEN total ELSE 0 END), 0) AS ca
                FROM "Order"
                WHERE deleted_at IS NULL AND created_at >= :debut
                GROUP BY jour
                ORDER BY jour ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':debut', $debut, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $r): array => [
            'jour'         => (string) $r['jour'],
            'nb_commandes' => (int) $r['nb_commandes'],
            'ca'           => (float) $r['ca'],
        ], $rows);
    }
}
