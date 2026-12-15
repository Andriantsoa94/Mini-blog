<?php
// Tests de la réinitialisation du mot de passe et de l'unicité des e-mails (A1 à A4, A7).
// Base TEMPORAIRE : ne touche jamais à app/database.sqlite.
// Usage : php tests/verifier-reinitialisation.php

require __DIR__ . '/../vendor/autoload.php';
Flight::app()->path(__DIR__ . '/..');

use app\models\EmailVerificationModel;
use app\models\LoginModel;
use app\models\PasswordResetModel;
use app\models\ProfilModel;
use app\utils\Mailer;

$fichier = tempnam(sys_get_temp_dir(), 'reinit_') . '.sqlite';
$db = new PDO('sqlite:' . $fichier);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));

$login = new LoginModel($db);
$reset = new PasswordResetModel($db);
$erreurs = 0;

$verifie = function (string $nom, bool $ok) use (&$erreurs): void {
    echo ($ok ? '  [OK]  ' : '  [ÉCHEC] ') . $nom . PHP_EOL;
    if (!$ok) {
        $erreurs++;
    }
};
$jeton = function (int $userId, int $duree = 1800) use ($reset): array {
    $brut = bin2hex(random_bytes(32));
    $reset->creer($userId, hash('sha256', $brut), time() + $duree);
    return [$brut, $reset->trouver(hash('sha256', $brut))];
};

$alice = $login->createUser('alice', 'ancien1234', 2, 'Alice@Test.local');
$bob   = $login->createUser('bob', 'bob12345', 2, 'bob@test.local');

echo "=== Adresses e-mail (A7) ===\n";
$verifie('adresse enregistrée en minuscules', $db->query("SELECT email FROM user WHERE id = $alice")->fetchColumn() === 'alice@test.local');
$verifie('adresse déjà prise (casse ignorée)', $login->emailExiste('ALICE@test.local'));
$verifie('adresse libre', !$login->emailExiste('nouveau@test.local'));
try {
    $login->createUser('intrus', 'intrus1234', 2, 'ALICE@test.local');
    $verifie("l'index unique refuse un doublon", false);
} catch (PDOException $e) {
    $verifie("l'index unique refuse un doublon", true);
}
$db->exec("UPDATE user SET deleted_at = 1 WHERE id = $bob");
$verifie("l'adresse d'un compte supprimé redevient libre", !$login->emailExiste('bob@test.local'));
$db->exec("UPDATE user SET deleted_at = NULL WHERE id = $bob");

echo "=== Demande de lien (A2, A3) ===\n";
$verifie('adresse connue trouvée', $reset->trouverUtilisateurParEmail('ALICE@test.local') !== false);
$verifie('adresse inconnue : aucun compte', $reset->trouverUtilisateurParEmail('inconnu@test.local') === false);
$maintenant = time();
for ($i = 0; $i < 3; $i++) {
    $reset->enregistrerDemande('alice@test.local', '127.0.0.1');
}
$verifie('3 demandes comptées dans la fenêtre', $reset->compterDemandes('alice@test.local', $maintenant - 900) === 3);
$verifie('la 4e doit être refusée (3 ou plus)', $reset->compterDemandes('alice@test.local', $maintenant - 900) >= 3);
$reset->enregistrerDemande('inconnu@test.local', '127.0.0.1');
$verifie('une adresse inconnue est comptée aussi', $reset->compterDemandes('inconnu@test.local', $maintenant - 900) === 1);
$db->exec('UPDATE reset_demande SET cree_le = ' . ($maintenant - 1000));
$verifie('demandes de plus de 15 min ignorées', $reset->compterDemandes('alice@test.local', $maintenant - 900) === 0);

echo "=== Jetons (A1) ===\n";
[$brut1, $ligne1] = $jeton($alice);
$verifie('seul le hash est stocké (jamais le jeton en clair)', (int) $db->query('SELECT COUNT(*) FROM password_reset WHERE token_hash = ' . $db->quote($brut1))->fetchColumn() === 0);
[$brut2, $ligne2] = $jeton($alice);
$verifie("un nouveau lien invalide l'ancien", $reset->trouver(hash('sha256', $brut1))['used_at'] !== null);
$verifie('le nouveau lien est valide', $ligne2['used_at'] === null && (int) $ligne2['expires_at'] > time());
$verifie('jeton inconnu introuvable', $reset->trouver(hash('sha256', 'nimporte')) === false);

echo "=== Nouveau mot de passe (A4) ===\n";
$login->creerJeton($alice, 'session-alice', time() + 3600, time());
$login->creerJeton($bob, 'session-bob', time() + 3600, time());
$ok = $reset->reinitialiser((int) $ligne2['id'], $alice, password_hash('nouveau1234', PASSWORD_DEFAULT));
$hash = $db->query("SELECT pwd FROM user WHERE id = $alice")->fetchColumn();
$verifie('réinitialisation acceptée', $ok);
$verifie('nouveau mot de passe actif', password_verify('nouveau1234', $hash));
$verifie('ancien mot de passe refusé', !password_verify('ancien1234', $hash));
$verifie("les sessions d'alice sont révoquées", (int) $db->query("SELECT COUNT(*) FROM auth_tokens WHERE user_id = $alice AND revoked_at IS NULL")->fetchColumn() === 0);
$verifie('les sessions de bob sont intactes', (int) $db->query("SELECT COUNT(*) FROM auth_tokens WHERE user_id = $bob AND revoked_at IS NULL")->fetchColumn() === 1);
$verifie('jeton déjà utilisé : refusé', !$reset->reinitialiser((int) $ligne2['id'], $alice, password_hash('autre12345', PASSWORD_DEFAULT)));
$verifie('le mot de passe n\'a pas changé après le refus', password_verify('nouveau1234', $db->query("SELECT pwd FROM user WHERE id = $alice")->fetchColumn()));

[$brut3, $ligne3] = $jeton($alice);
$db->exec('UPDATE password_reset SET expires_at = 1 WHERE id = ' . (int) $ligne3['id']);
$verifie('jeton expiré : refusé', !$reset->reinitialiser((int) $ligne3['id'], $alice, password_hash('expire12345', PASSWORD_DEFAULT)));
[$brut4, $ligne4] = $jeton($alice);
$verifie("jeton d'un autre compte : refusé", !$reset->reinitialiser((int) $ligne4['id'], $bob, password_hash('vol123456', PASSWORD_DEFAULT)));
$verifie('le mot de passe de bob n\'a pas changé', password_verify('bob12345', $db->query("SELECT pwd FROM user WHERE id = $bob")->fetchColumn()));
$db->exec("UPDATE user SET deleted_at = 1 WHERE id = $alice");
$verifie('compte supprimé : refusé', !$reset->reinitialiser((int) $ligne4['id'], $alice, password_hash('supprime1234', PASSWORD_DEFAULT)));
$verifie('compte supprimé : le jeton reste utilisable (annulation)', $reset->trouver(hash('sha256', $brut4))['used_at'] === null);

echo "=== Mailer (A5) ===\n";
$avantLog = file_exists(Mailer::fichier()) ? (int) filesize(Mailer::fichier()) : 0;
$envoye = Mailer::envoyer('test-a5@example.local', 'Sujet test A5', 'Lien : http://localhost/test');
$verifie('Mailer::envoyer écrit dans app/log/mails.log', $envoye && file_exists(Mailer::fichier()) && filesize(Mailer::fichier()) > $avantLog);
$contenuLog = file_get_contents(Mailer::fichier());
$verifie('le message contient destinataire et sujet', str_contains(substr($contenuLog, $avantLog), 'test-a5@example.local') && str_contains(substr($contenuLog, $avantLog), 'Sujet test A5'));

echo "=== Vérification e-mail & limite de renvoi (A8, A9) ===\n";
$db->exec("UPDATE user SET deleted_at = NULL WHERE id = $alice");
$ev = new EmailVerificationModel($db);
$vBrut1 = bin2hex(random_bytes(32));
$ev->creer($alice, hash('sha256', $vBrut1), time() + EmailVerificationModel::DUREE);
$vBrut2 = bin2hex(random_bytes(32));
$ev->creer($alice, hash('sha256', $vBrut2), time() + EmailVerificationModel::DUREE);
$verifie('un nouvel envoi invalide le jeton précédent', $ev->trouver(hash('sha256', $vBrut1))['used_at'] !== null);
$verifie('limite de renvoi : 2 envois comptés dans la fenêtre', $ev->compterEnvois($alice, time() - 900) === 2);
$vLigne2 = $ev->trouver(hash('sha256', $vBrut2));
$verifie('confirmation avec jeton valide réussit', $ev->confirmer((int) $vLigne2['id'], $alice) === 'ok');
$verifie('email_verified_at renseigné après confirmation', $db->query("SELECT email_verified_at FROM user WHERE id = $alice")->fetchColumn() !== null);
$verifie('jeton déjà utilisé refusé au second essai', $ev->confirmer((int) $vLigne2['id'], $alice) === 'invalide');

echo "=== Changement d'adresse e-mail (A10) ===\n";
$pm = new ProfilModel($db);
$pm->definirEmailEnAttente($alice, 'alice.nouveau@test.local');
$verifie("l'ancienne adresse reste active avant confirmation", $db->query("SELECT email FROM user WHERE id = $alice")->fetchColumn() === 'alice@test.local');
$verifie('pending_email enregistré', $db->query("SELECT pending_email FROM user WHERE id = $alice")->fetchColumn() === 'alice.nouveau@test.local');
$vBrut3 = bin2hex(random_bytes(32));
$ev->creer($alice, hash('sha256', $vBrut3), time() + EmailVerificationModel::DUREE);
$vLigne3 = $ev->trouver(hash('sha256', $vBrut3));
$verifie('confirmation du changement acceptée', $ev->confirmer((int) $vLigne3['id'], $alice) === 'ok');
$verifie("la nouvelle adresse remplace l'ancienne", $db->query("SELECT email FROM user WHERE id = $alice")->fetchColumn() === 'alice.nouveau@test.local');
$verifie('pending_email remis à NULL', $db->query("SELECT pending_email FROM user WHERE id = $alice")->fetchColumn() === null);

unlink($fichier);
echo PHP_EOL . ($erreurs === 0 ? "OK : tous les tests passent.\n" : "$erreurs test(s) en échec.\n");
exit($erreurs === 0 ? 0 : 1);
