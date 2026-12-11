<?php
$ds = DIRECTORY_SEPARATOR;
require __DIR__ . '/../vendor/autoload.php';

use app\middlewares\AdminMiddleware;
use app\models\OrderModel;
use app\utils\Role;

$app = Flight::app();
$app->path(__DIR__ . $ds . '..');
$router = $app->router();
require __DIR__ . '/../app/config/routes.php';

$erreurs = 0;
function verifier(bool $ok, string $libelle): void
{
    global $erreurs;
    echo ($ok ? 'OK     ' : 'ÉCHEC  ') . $libelle . PHP_EOL;
    $erreurs += $ok ? 0 : 1;
}

$route = null;
foreach ($router->getRoutes() as $r) {
    if ($r->pattern === '/admin/journal') {
        $route = $r;
    }
}
verifier($route !== null && in_array(AdminMiddleware::class, $route->middleware, true), '/admin/journal passe par AdminMiddleware');
verifier(!Role::estAdmin(['idType' => Role::CLIENT]), 'un client n\'est pas admin (AdminMiddleware répond 403)');
verifier(Role::estAdmin(['idType' => Role::ADMIN]), 'un admin est accepté');

$fichier = sys_get_temp_dir() . $ds . 'tracabilite-' . getmypid() . '.sqlite';
$db = new PDO('sqlite:' . $fichier);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));

$model = new OrderModel($db);
$commande = $model->getById(1);
$avant = count($model->getHistorique(1));

$interdits = [
    ['validated', false, true, 'le propriétaire ne peut pas revalider'],
    ['delivered', false, true, 'le propriétaire ne peut pas marquer livrée'],
    ['cancelled', false, true, 'le propriétaire ne peut pas annuler'],
    ['draft', true, false, 'personne ne revient en brouillon'],
    ['inconnu', true, false, 'statut inconnu refusé'],
];
foreach ($interdits as [$statut, $admin, $proprietaire, $libelle]) {
    verifier(!OrderModel::transitionAutorisee($commande, $statut, $admin, $proprietaire), $libelle);
}
verifier(!OrderModel::transitionAutorisee(['status' => 'draft', 'total' => 0], 'validated', false, true), 'commande vide non validable');
verifier(!OrderModel::transitionAutorisee(['status' => 'delivered', 'total' => 10], 'cancelled', true, false), 'une commande livrée ne s\'annule plus');
verifier(OrderModel::transitionAutorisee($commande, 'delivered', true, false), 'l\'admin peut livrer une commande validée');

verifier($model->getById(1)['status'] === 'validated', 'le statut en base n\'a pas changé');
verifier(count($model->getHistorique(1)) === $avant, 'aucune ligne ajoutée à l\'historique');

$db = null;
unlink($fichier);

echo $erreurs === 0 ? "Tous les tests passent.\n" : "$erreurs test(s) en échec.\n";
exit($erreurs === 0 ? 0 : 1);
