<?php
require __DIR__ . '/../app/utils/Role.php';
require __DIR__ . '/../app/models/ClientModel.php';

use app\utils\Role;

$fichier = $argv[1] ?? (getenv('DB_FILE') ?: __DIR__ . '/../app/database.sqlite');
if (!file_exists($fichier)) {
    fwrite(STDERR, "Base introuvable : $fichier (lancez d'abord php database/init.php)\n");
    exit(1);
}

$db = new PDO('sqlite:' . $fichier);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

$comptes = [
    'admin' => [Role::ADMIN, 'admin1234', []],
    'alice' => [Role::CLIENT, 'alice1234', [
        ['Tablette Samsung Galaxy Tab A8', 650000, 'images/1.jpg'],
        ['Housse de protection tablette', 30000, 'images/2.jpg'],
    ]],
    'bob' => [Role::CLIENT, 'bob12345', [
        ['Disque SSD Kingston 480GB', 210000, 'images/3.jpg'],
    ]],
];

$existe   = $db->prepare('SELECT 1 FROM user WHERE nom = :nom');
$user     = $db->prepare('INSERT INTO user (idType, nom, pwd) VALUES (:idType, :nom, :pwd)');
$produit  = $db->prepare('INSERT INTO Ev_products (name, price, image, idUser) VALUES (:name, :price, :image, :idUser)');

$db->beginTransaction();
foreach ($comptes as $nom => [$role, $pwd, $produits]) {
    $existe->execute([':nom' => $nom]);
    if ($existe->fetchColumn()) {
        echo "Déjà présent : $nom\n";
        continue;
    }

    $user->execute([':idType' => $role, ':nom' => $nom, ':pwd' => password_hash($pwd, PASSWORD_DEFAULT)]);
    $id = (int) $db->lastInsertId();

    foreach ($produits as [$name, $price, $image]) {
        $produit->execute([':name' => $name, ':price' => $price, ':image' => $image, ':idUser' => $id]);
    }
    printf("Créé : %-6s (%s) mot de passe : %s, %d produit(s)\n", $nom, Role::LIBELLES[$role], $pwd, count($produits));
}
$db->commit();

new \app\models\ClientModel($db);
$clients = [
    ['Rakoto Jean', '034 12 345 67', 'rakoto@example.mg', 'Lot II A 45, Antananarivo'],
    ['Rasoa Marie', '032 98 765 43', null, 'Ambohijatovo, Antananarivo'],
    ['Randria Paul', null, 'paul.randria@example.mg', null],
];
$client = $db->prepare('INSERT INTO client (nom, telephone, email, adresse) VALUES (?, ?, ?, ?)');
if ((int) $db->query('SELECT COUNT(*) FROM client')->fetchColumn() === 0) {
    foreach ($clients as $ligne) {
        $client->execute($ligne);
    }
    echo 'Créé : ' . count($clients) . " client(s)\n";
} else {
    echo "Clients déjà présents\n";
}
