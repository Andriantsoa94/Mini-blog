<?php
// Test de volume : remplit une base TEMPORAIRE et chronomètre les trois recherches paginées.
// Usage : php tests/verifier-listes.php [nombre_de_lignes]   (défaut : 10000)
// Ne touche jamais à app/database.sqlite.

require __DIR__ . '/../vendor/autoload.php';
Flight::app()->path(__DIR__ . '/..');

use app\models\ClientModel;
use app\models\OrderModel;
use app\models\ProductModel;

$n = max(100, (int) ($argv[1] ?? 10000));
$fichier = tempnam(sys_get_temp_dir(), 'listes_') . '.sqlite';

$db = new PDO('sqlite:' . $fichier);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));

$nbClients = max(10, intdiv($n, 10));
$db->beginTransaction();
$db->exec("INSERT INTO user (idType, nom, pwd, cree_le) VALUES (1, 'admin_test', 'x', 0)");
$u = $db->prepare("INSERT INTO user (idType, nom, pwd, cree_le) VALUES (2, :nom, 'x', :t)");
for ($i = 1; $i <= $nbClients; $i++) {
    $u->execute([':nom' => "client$i", ':t' => $i]);
}
$p = $db->prepare('INSERT INTO Ev_products (name, price, image, idUser, cree_le) VALUES (:nom, :prix, :img, :u, :t)');
for ($i = 1; $i <= $n; $i++) {
    $p->execute([':nom' => "Produit $i", ':prix' => 100 + $i % 900, ':img' => 'x.jpg', ':u' => 2 + $i % $nbClients, ':t' => $i]);
}
$statuts = ['draft', 'validated', 'delivered', 'cancelled'];
$o = $db->prepare('INSERT INTO "Order" (idUser, status, total, created_at) VALUES (:u, :s, :t, :c)');
for ($i = 1; $i <= $n; $i++) {
    $o->execute([':u' => 2 + $i % $nbClients, ':s' => $statuts[$i % 4], ':t' => 1000 + $i, ':c' => $i]);
}
$db->commit();

$erreurs = 0;
$mesure = function (string $nom, callable $f, int $totalAttendu, int $itemsAttendus) use (&$erreurs) {
    $debut = microtime(true);
    $r = $f();
    $ms = (microtime(true) - $debut) * 1000;
    $ok = $r['total'] === $totalAttendu && count($r['items']) === $itemsAttendus;
    printf("%-46s %7.1f ms  total=%d  lignes=%d  %s\n", $nom, $ms, $r['total'], count($r['items']), $ok ? 'OK' : 'ERREUR');
    $erreurs += $ok ? 0 : 1;
};

$produits = new ProductModel($db);
$commandes = new OrderModel($db);
$clients = new ClientModel($db);

printf("Base temporaire : %d produits, %d commandes, %d clients\n\n", $n, $n, $nbClients);
$mesure('Produits, page 1 (tri récent)', fn() => $produits->rechercher([], 10), $n, 10);
$mesure('Produits, recherche « Produit 99 »', fn() => $produits->rechercher(['q' => 'Produit 99'], 10), (int) $db->query("SELECT COUNT(*) FROM Ev_products WHERE name LIKE '%Produit 99%'")->fetchColumn(), 10);
$mesure('Commandes, page 1 (tri récent)', fn() => $commandes->rechercher([], 10), $n, 10);
$mesure('Commandes, statut = validated', fn() => $commandes->rechercher(['statut' => 'validated'], 10), intdiv($n, 4), 10);
$mesure('Commandes, tri par total croissant', fn() => $commandes->rechercher(['tri' => 'total', 'ordre' => 'asc'], 10), $n, 10);
$mesure('Clients, page 1 (tri par nom)', fn() => $clients->rechercher([], 10), $nbClients, 10);
$mesure('Clients, tri par commandes décroissant', fn() => $clients->rechercher(['tri' => 'commandes', 'ordre' => 'desc'], 10), $nbClients, 10);
$mesure('Clients, recherche « client1 »', fn() => $clients->rechercher(['q' => 'client1'], 10), (int) $db->query("SELECT COUNT(*) FROM user WHERE idType = 2 AND nom LIKE '%client1%'")->fetchColumn(), 10);

// Les comptages doivent rester exacts malgré les deux jointures
$ligne = $clients->rechercher(['q' => 'client1', 'tri' => 'nom'], 1)['items'][0];
$attendu = (int) $db->query('SELECT COUNT(*) FROM "Order" WHERE idUser = ' . (int) $ligne['id'])->fetchColumn();
$ok = (int) $ligne['nb_commandes'] === $attendu;
echo "\nNb de commandes d'un client = " . $ligne['nb_commandes'] . " (attendu $attendu) " . ($ok ? 'OK' : 'ERREUR') . "\n";
$erreurs += $ok ? 0 : 1;

unset($db);
@unlink($fichier);
echo $erreurs === 0 ? "\nOK : listes correctes sur $n lignes.\n" : "\n$erreurs vérification(s) en échec.\n";
exit($erreurs === 0 ? 0 : 1);
