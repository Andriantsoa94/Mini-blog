<?php
declare(strict_types=1);

// Q5a : un jeton de formulaire n'est valable qu'une fois, et un envoi rejoué est reconnu (H3).
require __DIR__ . '/../vendor/autoload.php';
Flight::path(__DIR__ . '/..');

use app\utils\FormGuard;

$echecs = 0;
function verifie(string $nom, bool $ok): void
{
    global $echecs;
    echo ($ok ? '  [OK]    ' : '  [ÉCHEC] ') . $nom . "\n";
    if (!$ok) {
        $echecs++;
    }
}

$_SESSION = [];
$jeton = FormGuard::genererJeton('produit_form');
verifie('jeton inconnu : pas un rejeu', FormGuard::estRejeu('inconnu') === false);
verifie('jeton valide : accepté une première fois', FormGuard::verifierJeton('produit_form', $jeton) === true);
verifie('même jeton renvoyé : refusé', FormGuard::verifierJeton('produit_form', $jeton) === false);
verifie('même jeton renvoyé : reconnu comme rejeu', FormGuard::estRejeu($jeton) === true);
verifie('jeton vide : pas un rejeu', FormGuard::estRejeu('') === false && FormGuard::estRejeu(null) === false);

$_SESSION = [];
for ($i = 0; $i < 60; $i++) {
    FormGuard::verifierJeton('f', FormGuard::genererJeton('f'));
}
verifie('la mémoire des jetons consommés est limitée à 50', count($_SESSION['form_tokens_used']) === 50);

echo $echecs === 0 ? "\nOK : tous les tests passent.\n" : "\n$echecs test(s) en échec.\n";
exit($echecs === 0 ? 0 : 1);
