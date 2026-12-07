<?php
/**
 * Crée la base SQLite à partir de database/base.sql.
 *
 * Usage :
 *   php database/init.php                 -> crée app/database.sqlite
 *   php database/init.php --force         -> recrée la base (efface les données !)
 *   php database/init.php chemin.sqlite   -> crée la base à un autre endroit
 *
 * La base n'est pas versionnée dans git (elle contient les comptes utilisateurs).
 */

$args    = array_slice($argv, 1);
$force   = in_array('--force', $args, true);
$args    = array_values(array_diff($args, ['--force']));
$fichier = $args[0] ?? __DIR__ . '/../app/database.sqlite';

if (file_exists($fichier)) {
    if (!$force) {
        fwrite(STDERR, "La base existe déjà : $fichier (utilisez --force pour la recréer)\n");
        exit(1);
    }
    unlink($fichier);
}

$db = new PDO('sqlite:' . $fichier);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents(__DIR__ . '/base.sql'));

echo "Base créée : $fichier\n";
