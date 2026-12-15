<?php
declare(strict_types=1);

/**
 * Vérifie que le tableau de bord (DashboardModel) est cohérent avec les listes :
 *  - les totaux (CA, en attente, nombre de commandes) sont identiques à ceux de la liste des commandes ;
 *  - le chiffre de chaque alerte est égal au nombre de lignes de la liste filtrée correspondante.
 * Utilise verifie() et non assert() : assert() est ignoré quand php.ini a zend.assertions = -1.
 * Code de sortie : 0 si tout passe, 1 sinon.
 */

require __DIR__ . '/../vendor/autoload.php';
Flight::path(__DIR__ . '/..');

use app\models\ClientModel;
use app\models\DashboardModel;
use app\models\OrderModel;
use app\models\ProductModel;

$echecs = 0;
function verifie(string $nom, bool $ok): void
{
    global $echecs;
    echo ($ok ? '  [OK]    ' : '  [ÉCHEC] ') . $nom . "\n";
    if (!$ok) {
        $echecs++;
    }
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));

$cli = new ClientModel($db);
$uid = (int) $cli->create('client_dash', 'secret123');

$now = time();
$jour = 86400;
$insert = $db->prepare('INSERT INTO "Order" (idUser, status, total, created_at, deleted_at) VALUES (:u, :s, :t, :c, :d)');
$historique = $db->prepare('INSERT INTO order_status_history (idOrder, ancien_statut, nouveau_statut, cree_le) VALUES (:o, \'draft\', :s, :c)');

// Cas pour les totaux (toutes créées maintenant, donc jamais « en retard »)
$cases = [
    [$uid, 'draft',     1000.0, $now, null],
    [$uid, 'validated', 2500.0, $now, null],
    [$uid, 'delivered', 4000.0, $now - $jour, null],
    [$uid, 'cancelled', 9000.0, $now, null],
    [$uid, 'delivered', 5000.0, $now, $now], // supprimée logiquement : ignorée partout
];
foreach ($cases as [$u, $s, $t, $c, $d]) {
    $insert->execute([':u' => $u, ':s' => $s, ':t' => $t, ':c' => $c, ':d' => $d]);
}

// Cas aux limites du retard (seuil : plus de 7 jours)
$limites = [
    // [statut, créée il y a (jours), validée il y a (jours) ou null si pas d'historique, supprimée ?, en retard ?]
    ['validated', 20, 10,   false, true],   // ancienne, validée il y a 10 jours : en retard
    ['validated', 10, null, false, true],   // ancienne, sans historique : la date de création sert de repli
    ['validated', 20, 1,    false, false],  // créée il y a longtemps mais validée hier : pas en retard
    ['validated', 2,  2,    false, false],  // récente
    ['validated', 3,  6,    false, false],  // validée il y a 6 jours : sous le seuil
    ['delivered', 30, 25,   false, false],  // livrée : jamais en retard
    ['validated', 30, 20,   true,  false],  // supprimée : ignorée
];
$attenduRetard = 0;
foreach ($limites as [$statut, $creeeIlYa, $valideeIlYa, $supprimee, $enRetard]) {
    $insert->execute([':u' => $uid, ':s' => $statut, ':t' => 100.0, ':c' => $now - $creeeIlYa * $jour, ':d' => $supprimee ? $now : null]);
    $id = (int) $db->lastInsertId();
    if ($valideeIlYa !== null) {
        $historique->execute([':o' => $id, ':s' => 'validated', ':c' => $now - $valideeIlYa * $jour]);
    }
    $attenduRetard += $enRetard ? 1 : 0;
}

// Cas aux limites du stock (seuil : 5 ou moins)
$produits = new ProductModel($db);
foreach ([['stock 0', 0], ['stock 5', 5], ['stock 6', 6], ['stock 40', 40], ['supprimé stock 1', 1]] as [$nom, $stock]) {
    $id = $produits->create($nom, 1000, 'images/1.jpg', $uid, null, $stock);
    if ($nom === 'supprimé stock 1') {
        $produits->delete($id);
    }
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

echo "Totaux\n";
verifie('Nb commandes identique à la liste', $kpis['total_commandes'] === count($liste));
verifie("CA identique à la liste ({$kpis['ca']} / $caListe)", abs($kpis['ca'] - $caListe) < 0.01);
verifie('En attente identique à la liste', $kpis['en_attente'] === $attenteListe);
verifie('Commandes du jour = 3 (hors supprimées et hors celles des jours précédents)', $kpis['commandes_jour'] === 3);

echo "Alertes\n";
$alertes = $dash->alertes();
verifie("Stock bas = 2 (stocks 0 et 5 ; 6 et 40 non ; le produit supprimé à stock 1 est ignoré) : valeur {$alertes['stock_bas']}", $alertes['stock_bas'] === 2);
verifie("Retard = $attenduRetard : valeur {$alertes['retard']}", $alertes['retard'] === $attenduRetard);
verifie('Alerte stock bas = lignes de la liste filtrée', $alertes['stock_bas'] === $produits->rechercher(['stock_bas' => 1], 100)['total']);
verifie('Alerte retard = lignes de la liste filtrée', $alertes['retard'] === $orderModel->rechercher(['retard' => 1], 100)['total']);
verifie('Liste « retard » : seulement des commandes validées', array_unique(array_column($orderModel->rechercher(['retard' => 1], 100)['items'], 'status')) === ['validated']);
verifie('Liste « stock bas » : tous les produits ont un stock ≤ ' . ProductModel::SEUIL_STOCK_BAS,
    array_filter($produits->rechercher(['stock_bas' => 1], 100)['items'], fn($p) => (int) $p['stock'] > ProductModel::SEUIL_STOCK_BAS) === []);
verifie('Sans filtre, la liste contient plus de lignes que l\'alerte', $produits->rechercher([], 100)['total'] > $alertes['stock_bas']);

echo $echecs === 0 ? "\nOK : tableau de bord cohérent avec les listes.\n" : "\n$echecs vérification(s) en échec.\n";
exit($echecs === 0 ? 0 : 1);
