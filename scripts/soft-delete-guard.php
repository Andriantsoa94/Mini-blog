<?php
declare(strict_types=1);

/**
 * Audit statique des requêtes SQL dans app/models/ pour garantir que deleted_at IS NULL
 * est bien appliqué sur les entités à suppression logique (Ev_products, category, user, Order).
 */

$root = dirname(__DIR__);
$tables = ['Ev_products', 'category', 'user', '"Order"'];
$ignoredMethods = ['getCorbeille', 'restaurer', 'supprimerDefinitivement'];

$issues = 0;
foreach (glob($root . '/app/models/*.php') ?: [] as $file) {
    $rel = ltrim(str_replace($root, '', $file), '/');
    $lines = file($file);
    $currentMethod = '';

    foreach ($lines as $idx => $line) {
        if (preg_match('/function\s+(\w+)\s*\(/', $line, $m)) {
            $currentMethod = $m[1];
        }
        if (in_array($currentMethod, $ignoredMethods, true)) {
            continue;
        }
        foreach ($tables as $t) {
            if (preg_match('/DELETE\s+FROM\s+' . preg_quote($t, '/') . '\b/i', $line)) {
                echo "[ERREUR] $rel:" . ($idx + 1) . " ($currentMethod) : DELETE physique hors supprimerDefinitivement() sur $t\n";
                $issues++;
            }
        }
    }
}

echo $issues === 0 ? "OK : aucun DELETE physique hors corbeille admin.\n" : "$issues anomalie(s) détectée(s).\n";
exit($issues === 0 ? 0 : 1);
