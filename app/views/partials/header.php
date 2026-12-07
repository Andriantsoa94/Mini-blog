<?php
/** @var string $titre */
use app\utils\Role;

$utilisateur = $_SESSION['user'] ?? null;

// Menu construit selon le rôle : chacun ne voit que ce qu'il peut utiliser
$menu = [['/', 'Accueil']];
if ($utilisateur === null) {
    $menu[] = ['/login', 'Connexion'];
    $menu[] = ['/register', 'Inscription'];
} else {
    $menu[] = ['/mes-produits', Role::estAdmin($utilisateur) ? 'Gestion des produits' : 'Mes produits'];
    $menu[] = ['/produits/nouveau', 'Ajouter un produit'];
    if (Role::estAdmin($utilisateur)) {
        $menu[] = ['/admin/utilisateurs', 'Utilisateurs'];
    }
    $menu[] = ['/logout', 'Déconnexion (' . $utilisateur['nom'] . ')'];
}

$cheminCourant = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titre ?? 'E-Varotra') ?> - E-Varotra</title>
    <link rel="stylesheet" href="/styles.css">
<?php if (!empty($partage)): ?>
    <link rel="canonical" href="<?= htmlspecialchars($partage['url']) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($partage['url']) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($partage['titre']) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($partage['description']) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($partage['image']) ?>">
<?php endif; ?>
</head>
<body>
    <header>
        <div class="container">
            <nav>
                <a href="/" class="logo">E-Varotra</a>
                <ul class="menu">
                    <?php foreach ($menu as [$lien, $libelle]): ?>
                        <li>
                            <a href="<?= $lien ?>"<?= $lien === $cheminCourant ? ' class="actif" aria-current="page"' : '' ?>><?= htmlspecialchars($libelle) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </header>
    <main class="container">
<?php if ($succes = \app\utils\Flash::prendre('succes')): ?>
        <p class="alert-succes"><?= htmlspecialchars($succes) ?></p>
<?php endif; ?>
<?php if (!empty($ariane)): ?>
        <nav class="ariane" aria-label="Fil d'Ariane">
            <?php foreach ($ariane as $i => [$lien, $libelle]): ?>
                <?php if ($i > 0): ?> › <?php endif; ?>
                <?php if ($lien !== null): ?>
                    <a href="<?= htmlspecialchars($lien) ?>"><?= htmlspecialchars($libelle) ?></a>
                <?php else: ?>
                    <span aria-current="page"><?= htmlspecialchars($libelle) ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
<?php endif; ?>
