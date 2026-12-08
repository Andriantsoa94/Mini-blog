<?php
declare(strict_types=1);

namespace app\utils;

use PDO;

final class SoftDelete
{
    private const TABLES = ['user', 'category', 'Ev_products', 'Order'];

    /** @var array<int, bool> */
    private static array $verifiees = [];

    public static function assurerColonnes(PDO $db): void
    {
        $id = spl_object_id($db);
        if (isset(self::$verifiees[$id])) {
            return;
        }
        self::$verifiees[$id] = true;

        foreach (self::TABLES as $table) {
            $cols = $db->query("PRAGMA table_info(\"$table\")")->fetchAll(PDO::FETCH_COLUMN, 1);
            if ($cols !== [] && !in_array('deleted_at', $cols, true)) {
                $db->exec("ALTER TABLE \"$table\" ADD COLUMN deleted_at INTEGER NULL");
            }
        }
    }

    public static function horodatage(): int
    {
        return time();
    }
}
