<?php
declare(strict_types=1);

/**
 * Vérifie que les totaux du Tableau de bord (DashboardModel) sont strictement identiques
 * à ceux calculés sur la liste des commandes (OrderModel::getAll), en ignorant deleted_at IS NOT NULL.
 */

require __DIR__ . '/../vendor/autoload.php';
Flight::path(__DIR__ . '/..');

use app\models\ClientModel;
use app\models\DashboardModel;
use app\models\OrderModel;

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));

$cli = new ClientModel($db);
$uid = (int) $cli->create('client_dash', 'secret123');

$now = time();
$insert = $db->prepare('INSERT INTO "Order" (idUser, status, total, created_at, deleted_at) VALUES (:u, :s, :t, :c, :d)');
$cases = [
    [$uid, 'draft',     1000.0, $now, null],
    [$uid, 'validated', 2500.0, $now, null],
    [$uid, 'delivered', 4000.0, $now - 86400, null],
    [$uid, 'cancelled', 9000.0, $now, null],
    [$uid, 'delivered', 5000.0, $now, $now], // supprimée logiquement : doit être ignorée partout
];
foreach ($cases as [$u, $s, $t, $c, $d]) {
    $insert->execute([':u' => $u, ':s' => $s, ':t' => $t, ':c' => $c, ':d' => $d]);
}

$orderModel = new OrderModel($db);
$liste = $orderModel->getAll();

$caListe = 0.0;
$attenteListe = 0;
foreach ($liste as $o) {
    if (in_array($o['status'], ['validated', 'delivered'], true)) {
        $caListe += (float) $o['total'];
    }
    if (in_array($o['status'], ['draft', 'validated'], true)) {
        $attenteListe++;
    }
}

$dash = new DashboardModel($db);
$kpis = $dash->indicateurs('tout');

assert($kpis['total_commandes'] === count($liste), 'Nb commandes différent de la liste');
assert(abs($kpis['ca'] - $caListe) < 0.01, "CA Dashboard ({$kpis['ca']}) != CA liste ($caListe)");
assert($kpis['en_attente'] === $attenteListe, 'En attente différent de la liste');
assert($kpis['commandes_jour'] === 3, 'Commandes du jour attendues = 3 (hors supprimée)');

echo "OK : totaux du tableau de bord identiques à la liste des commandes (CA={$kpis['ca']} Ar, actives={$kpis['total_commandes']}).\n";
