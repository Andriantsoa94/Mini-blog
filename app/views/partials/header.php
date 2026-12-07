<?php
use app\utils\Role;

$utilisateur = $_SESSION['user'] ?? null;

$menu = [['/', 'Accueil']];
if ($utilisateur === null) {
    $menu[] = ['/login', 'Connexion'];
    $menu[] = ['/register', 'Inscription'];
} else {
    $menu[] = ['/mes-produits', Role::estAdmin($utilisateur) ? 'Gestion' : 'Mes produits'];
    $menu[] = ['/produits/nouveau', 'Ajouter'];
    if (Role::estAdmin($utilisateur)) {
        $menu[] = ['/admin', 'Tableau de bord'];
    }
}

$cheminCourant = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titre ?? 'E-Varotra') ?> - E-Varotra</title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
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
<body class="bg-body-tertiary d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-md bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="/">E-Varotra</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav ms-auto">
                    <?php foreach ($menu as [$lien, $libelle]): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $lien === $cheminCourant ? ' active fw-semibold' : '' ?>" href="<?= $lien ?>"<?= $lien === $cheminCourant ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($libelle) ?></a>
                        </li>
                    <?php endforeach; ?>
                    <?php if ($utilisateur !== null): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $cheminCourant === '/profil' ? ' active fw-semibold' : '' ?>" href="/profil"<?= $cheminCourant === '/profil' ? ' aria-current="page"' : '' ?> title="Mon profil"><?= htmlspecialchars($utilisateur['nom']) ?></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/logout">Déconnexion</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container py-4 flex-grow-1">
<?php if (!empty($ariane)): ?>
        <nav aria-label="Fil d'Ariane">
            <ol class="breadcrumb small">
                <?php foreach ($ariane as [$lien, $libelle]): ?>
                    <?php if ($lien !== null): ?>
                        <li class="breadcrumb-item"><a class="link-secondary" href="<?= htmlspecialchars($lien) ?>"><?= htmlspecialchars($libelle) ?></a></li>
                    <?php else: ?>
                        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($libelle) ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ol>
        </nav>
<?php endif; ?>
<?php if ($succes = \app\utils\Flash::prendre('succes')): ?>
        <div class="alert alert-secondary alert-dismissible fade show" role="status">
            <?= htmlspecialchars($succes) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
<?php endif; ?>
