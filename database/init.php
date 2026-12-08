<?php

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
$db->exec(file_get_contents(__DIR__ . '/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));

echo "Base créée : $fichier\n";
