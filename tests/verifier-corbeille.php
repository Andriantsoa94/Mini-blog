<?php
// Tests de la corbeille (partie 2, tâche 1) : droits, restauration, suppression définitive, journal.
// Les contrôleurs sont appelés pour de vrai, sur une base TEMPORAIRE (jamais app/database.sqlite).
// Usage : php tests/verifier-corbeille.php

$ds = DIRECTORY_SEPARATOR;
require __DIR__ . '/../vendor/autoload.php';

use app\controllers\AdminController;
use app\controllers\ClientController;
use app\middlewares\AdminMiddleware;
use app\models\ClientModel;
use app\utils\TwigView;

$app = Flight::app();
$app->path(__DIR__ . $ds . '..');
$app->set('flight.views.path', __DIR__ . $ds . '..' . $ds . 'app' . $ds . 'views');
$router = $app->router();
require __DIR__ . '/../app/config/routes.php';

$fichier = sys_get_temp_dir() . $ds . 'corbeille-' . getmypid() . '.sqlite';
$app->register('db', PDO::class, ['sqlite:' . $fichier], function (PDO $db) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys = ON;');
});
$app->register('view', TwigView::class, [$app->get('flight.views.path')]);
$db = Flight::db();
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));

// halt() termine le script : on le remplace par une exception pour lire le code HTTP.
final class Arret extends RuntimeException {}
$app->map('halt', function (int $code = 200) {
    throw new Arret('halt', $code);
});

$erreurs = 0;
function verifier(bool $ok, string $libelle): void
{
    global $erreurs;
    echo ($ok ? '  [OK]    ' : '  [ÉCHEC] ') . $libelle . PHP_EOL;
    $erreurs += $ok ? 0 : 1;
}
function codeMiddleware(?array $user): int
{
    $_SESSION = $user === null ? [] : ['user' => $user];
    try {
        (new AdminMiddleware(Flight::app()))->before([]);
        return 200;
    } catch (Arret $e) {
        return $e->getCode();
    }
}
function utilisateur(int $id): array|false
{
    $stmt = Flight::db()->prepare('SELECT id, nom, idType FROM user WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
function journal(string $action, int $cibleId): array
{
    $stmt = Flight::db()->prepare("SELECT user_nom, cible_nom FROM journal WHERE action = ? AND cible_type = 'client' AND cible_id = ?");
    $stmt->execute([$action, $cibleId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function post(): void
{
    Flight::request()->method = 'POST';
    Flight::response()->clear();
}

$clients = new ClientModel($db);
$admin = new AdminController();
$client = new ClientController();

echo "=== Accès réservé à l'administrateur ===\n";
$attendues = ['/admin/corbeille', '/admin/corbeille/@type/@id:[0-9]+/restaurer', '/admin/corbeille/@type/@id:[0-9]+/supprimer-definitivement'];
foreach ($router->getRoutes() as $route) {
    if (in_array($route->pattern, $attendues, true)) {
        verifier(in_array(AdminMiddleware::class, $route->middleware, true), "$route->pattern passe par AdminMiddleware");
        $attendues = array_diff($attendues, [$route->pattern]);
    }
}
verifier($attendues === [], 'les trois routes de la corbeille existent');
verifier(codeMiddleware(utilisateur(2)) === 403, 'alice (cliente) reçoit 403');
verifier(codeMiddleware(null) === 403, 'un visiteur sans session reçoit 403');
verifier(codeMiddleware(utilisateur(1)) === 200, 'admin passe');

// Toutes les actions suivantes sont faites par admin.
$_SESSION = ['user' => utilisateur(1)];

echo "\n=== Restauration d'un client : il retrouve ses liens ===\n";
// bob (id 3) possède le produit 13, présent dans la commande 1 d'alice. Son image est un vrai fichier envoyé.
$image = 'uploads/' . bin2hex(random_bytes(16)) . '.jpg';
$cheminImage = __DIR__ . $ds . '..' . $ds . 'public' . $ds . $image;
if (!is_dir(dirname($cheminImage))) {
    mkdir(dirname($cheminImage), 0775, true);
}
file_put_contents($cheminImage, 'image de test');
$db->prepare('UPDATE Ev_products SET image = ? WHERE id = 13')->execute([$image]);

post();
$client->delete(3);
verifier($clients->getById(3) === false, 'bob mis à la corbeille n\'est plus dans la liste des clients');
verifier(in_array(3, array_map('intval', array_column($clients->getCorbeille(), 'id')), true), 'bob apparaît dans la corbeille');
verifier(is_file($cheminImage), 'l\'image de son produit est gardée sur le disque');

post();
$admin->restaurer('client', 3);
$liste = $clients->rechercher(['q' => 'bob'], 10)['items'];
verifier($clients->getById(3) !== false, 'bob restauré est de nouveau un client actif');
verifier(count($liste) === 1 && (int) $liste[0]['nb_produits'] === 1, 'bob retrouve son produit dans la liste des clients');
verifier((int) $db->query('SELECT idUser FROM Ev_products WHERE id = 13')->fetchColumn() === 3, 'le produit 13 appartient toujours à bob');
verifier((int) $db->query('SELECT COUNT(*) FROM OrderLine WHERE idProduct = 13')->fetchColumn() === 1, 'la ligne de commande vers son produit est intacte');
verifier(is_file($cheminImage), 'l\'image de son produit s\'affiche encore');
verifier(!in_array(3, array_map('intval', array_column($clients->getCorbeille(), 'id')), true), 'bob a quitté la corbeille');

echo "\n=== Suppression définitive refusée si le client a des commandes ===\n";
post();
$client->delete(2);
post();
$admin->supprimerDefinitivement('client', 2);
verifier(utilisateur(2) !== false, 'alice (1 commande) existe toujours en base');
verifier((int) $db->query('SELECT COUNT(*) FROM "Order" WHERE idUser = 2')->fetchColumn() === 1, 'sa commande est conservée');
verifier(str_contains((string) ($_SESSION['flash']['erreur'] ?? ''), 'commande'), 'message d\'erreur expliquant le refus');
verifier(journal('suppression_definitive', 2) === [], 'aucune suppression définitive journalisée pour alice');
unset($_SESSION['flash']);

echo "\n=== Suppression définitive autorisée sans commande ===\n";
post();
$client->delete(3);
post();
$admin->supprimerDefinitivement('client', 3);
verifier(utilisateur(3) === false, 'bob est effacé de la base');
verifier((int) $db->query('SELECT COUNT(*) FROM Ev_products WHERE idUser = 3')->fetchColumn() === 0, 'ses produits sont effacés');
verifier(!is_file($cheminImage), 'l\'image de son produit est effacée du disque');
verifier($db->query('SELECT idProduct, unit_price FROM OrderLine WHERE idOrder = 1 AND unit_price = 210000')->fetch(PDO::FETCH_ASSOC) == ['idProduct' => null, 'unit_price' => 210000],
    'la commande d\'alice garde la ligne et son prix, détachée du produit effacé');

echo "\n=== Une ligne de journal par action ===\n";
$attendu = [
    ['suppression', 3, 2], ['restauration', 3, 1], ['suppression_definitive', 3, 1],
    ['suppression', 2, 1], ['restauration', 2, 0],
];
foreach ($attendu as [$action, $id, $nb]) {
    $lignes = journal($action, $id);
    verifier(count($lignes) === $nb, "$action du client $id : $nb ligne(s)");
}
$lignes = journal('suppression_definitive', 3);
verifier(($lignes[0]['user_nom'] ?? null) === 'admin' && ($lignes[0]['cible_nom'] ?? null) === 'bob', 'auteur et nom du client recopiés (lisibles après l\'effacement)');

$db = null;
Flight::app()->unregister('db');
unlink($fichier);
@unlink($cheminImage);

echo $erreurs === 0 ? "\nOK : tous les tests passent.\n" : "\n$erreurs test(s) en échec.\n";
exit($erreurs === 0 ? 0 : 1);
