<?php
// Tests des préférences (partie 2, tâche 3) : valeurs par défaut, enregistrement en base,
// préférences retrouvées dans une nouvelle session, validation, fichiers de langue complets.
// Base TEMPORAIRE : ne touche jamais à app/database.sqlite.
// Usage : php tests/verifier-preferences.php

$ds = DIRECTORY_SEPARATOR;
require __DIR__ . '/../vendor/autoload.php';

use app\middlewares\AuthMiddleware;
use app\models\PreferenceModel;
use app\utils\FormGuard;
use app\utils\I18n;

$app = Flight::app();
$app->path(__DIR__ . $ds . '..');
$router = $app->router();
require __DIR__ . '/../app/config/routes.php';

$fichier = sys_get_temp_dir() . $ds . 'preferences-' . getmypid() . '.sqlite';
$app->register('db', PDO::class, ['sqlite:' . $fichier], function (PDO $db) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys = ON;');
});
$db = Flight::db();
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));

$erreurs = 0;
function verifier(bool $ok, string $libelle): void
{
    global $erreurs;
    echo ($ok ? '  [OK]    ' : '  [ÉCHEC] ') . $libelle . PHP_EOL;
    $erreurs += $ok ? 0 : 1;
}
// Simule une nouvelle requête (autre navigateur) : session neuve, rien en mémoire.
function session(?int $userId): void
{
    $_SESSION = $userId === null ? [] : ['user' => ['id' => $userId]];
    I18n::oublier();
}

echo "=== Accès ===\n";
foreach ($router->getRoutes() as $route) {
    if ($route->pattern === '/preferences') {
        verifier(in_array(AuthMiddleware::class, $route->middleware, true), implode('|', $route->methods) . ' /preferences réservée aux connectés');
    }
}

echo "\n=== Valeurs par défaut ===\n";
session(null);
verifier(I18n::langue() === 'fr' && I18n::notifications(), 'visiteur : français, notifications affichées');
session(2);
verifier(I18n::preferences() === PreferenceModel::DEFAUTS, 'alice sans préférence enregistrée : valeurs par défaut');

echo "\n=== Enregistrées en base, retrouvées après reconnexion ===\n";
(new PreferenceModel($db))->enregistrer(2, 'en', false);
session(null);
verifier(I18n::langue() === 'fr', 'après déconnexion : retour au français');
session(2);
verifier(I18n::langue() === 'en' && !I18n::notifications(), 'nouvelle session d\'alice : anglais, notifications masquées');
verifier(I18n::t('preferences.enregistrer') === 'Save', 'textes servis en anglais');
session(3);
verifier(I18n::langue() === 'fr', 'bob n\'est pas touché par les préférences d\'alice');
(new PreferenceModel($db))->enregistrer(2, 'fr', true);
verifier((int) $db->query('SELECT COUNT(*) FROM UserPreference WHERE user_id = 2')->fetchColumn() === 1, 'un second enregistrement met à jour la ligne (pas de doublon)');

echo "\n=== Validation ===\n";
verifier(FormGuard::valider('preferences_form', ['langue' => 'de', 'notifications' => ''])['erreurs'] !== [], 'langue inconnue refusée par FormGuard');
verifier(FormGuard::valider('preferences_form', ['langue' => 'en', 'notifications' => 'oui'])['erreurs'] !== [], 'valeur de case à cocher inconnue refusée');
verifier(FormGuard::valider('preferences_form', ['langue' => 'en', 'notifications' => ''])['erreurs'] === [], 'case décochée acceptée');
try {
    (new PreferenceModel($db))->enregistrer(2, 'de', true);
    verifier(false, 'le modèle refuse une langue inconnue');
} catch (InvalidArgumentException $e) {
    verifier(true, 'le modèle refuse une langue inconnue');
}
try {
    $db->exec("INSERT INTO UserPreference (user_id, langue, notifications, modifie_le) VALUES (3, 'de', 1, 0)");
    verifier(false, 'la base refuse une langue inconnue (CHECK)');
} catch (PDOException $e) {
    verifier(true, 'la base refuse une langue inconnue (CHECK)');
}
verifier(array_keys(PreferenceModel::LANGUES) === FormGuard::norms()['preferences_form']['fields']['langue']['choices'], 'mêmes langues dans le modèle et dans la norme du formulaire');

echo "\n=== Fichiers de langue ===\n";
$fr = require __DIR__ . '/../app/lang/fr.php';
// Deux sortes de clés (voir app/lang/fr.php) : « zone.element », présentes dans toutes les langues,
// et le texte français lui-même (t('Commandes')), traduit seulement dans les autres langues.
$estCleZone = fn(string $cle): bool => preg_match('/^[a-z]+\.[a-z_]+$/', $cle) === 1;
foreach (array_keys(PreferenceModel::LANGUES) as $langue) {
    $textes = require __DIR__ . "/../app/lang/$langue.php";
    $manquantes = array_diff(array_keys($fr), array_keys($textes));
    $enTrop = array_filter(array_diff(array_keys($textes), array_keys($fr)), $estCleZone);
    verifier($manquantes === [] && $enTrop === [], "$langue.php a les mêmes clés « zone.element » que fr.php" . ($manquantes || $enTrop ? ' (' . implode(', ', array_merge($manquantes, $enTrop)) . ')' : ''));
}

// Chaque texte écrit en dur dans une vue, t('…'), doit avoir sa traduction anglaise.
$en = require __DIR__ . '/../app/lang/en.php';
$sansTraduction = [];
foreach (glob(__DIR__ . '/../app/views/*.twig') as $vue) {
    preg_match_all('/\bt\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/', file_get_contents($vue), $m, PREG_SET_ORDER);
    foreach ($m as $trouve) {
        $cle = stripslashes($trouve[2] ?? '' ?: $trouve[1]);
        if ($cle !== '—' && !isset($en[$cle])) {
            $sansTraduction[] = basename($vue) . ' : ' . $cle;
        }
    }
}
verifier($sansTraduction === [], 'chaque t(\'…\') des vues est traduit dans en.php' . ($sansTraduction ? ' (' . implode(' ; ', array_unique($sansTraduction)) . ')' : ''));
session(2);
verifier(I18n::t('cle.inexistante') === 'cle.inexistante', 'clé absente : la clé s\'affiche (repérable) au lieu d\'une erreur');

$db = null;
Flight::app()->unregister('db');
unlink($fichier);

echo $erreurs === 0 ? "\nOK : tous les tests passent.\n" : "\n$erreurs test(s) en échec.\n";
exit($erreurs === 0 ? 0 : 1);
