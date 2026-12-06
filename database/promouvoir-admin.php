<?php
/**
 * Donne le rôle administrateur à un utilisateur existant.
 * Usage : php database/promouvoir-admin.php <nom>
 * (base utilisée : variable DB_FILE, sinon app/database.sqlite)
 */
require __DIR__ . '/../app/utils/Role.php';

use app\utils\Role;

$nom = $argv[1] ?? '';
if ($nom === '') {
    fwrite(STDERR, "Usage : php database/promouvoir-admin.php <nom>\n");
    exit(1);
}

$fichier = getenv('DB_FILE') ?: __DIR__ . '/../app/database.sqlite';
$db = new PDO('sqlite:' . $fichier);
$stmt = $db->prepare('UPDATE user SET idType = :role WHERE nom = :nom');
$stmt->execute([':role' => Role::ADMIN, ':nom' => $nom]);

echo $stmt->rowCount() === 1 ? "$nom est maintenant administrateur.\n" : "Utilisateur introuvable : $nom\n";
