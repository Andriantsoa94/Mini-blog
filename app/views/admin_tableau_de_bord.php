<?php
$titre  = 'Tableau de bord';
$ariane = [['/', 'Accueil'], [null, 'Tableau de bord']];
include __DIR__ . '/partials/header.php';

$periode = $periodes[$jours];
$source  = 'Calculé le ' . date('d/m/Y à H:i', $calculeLe);

$indicateurs = [
    ['Produits ajoutés', $produitsAjoutes, $periode . ' · ' . $produitsTotal . ' en ligne', 'Ev_products'],
    ['Nouveaux membres', $nouveauxMembres, $periode . ' · ' . $membresTotal . ' au total', 'user'],
    ['Comptes bloqués', $comptesBloques, 'En ce moment (' . $dureeBlocage . ' min)', 'tentative_connexion'],
];

$largeur = 640; $hauteur = 200; $haut = 24; $bas = 28;
$zone    = $hauteur - $haut - $bas;
$pas     = $largeur / count($semaines);
$max     = max(1, max($semaines));
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Tableau de bord</h1>
    <div class="btn-group" role="group" aria-label="Période">
        <?php foreach ($periodes as $valeur => $libelle): ?>
            <a class="btn btn-sm <?= $valeur === $jours ? 'btn-dark' : 'btn-outline-secondary' ?>"
               href="/admin?periode=<?= $valeur ?>"<?= $valeur === $jours ? ' aria-current="page"' : '' ?>><?= $valeur ?> jours</a>
        <?php endforeach; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($indicateurs as [$libelle, $valeur, $detail, $table]): ?>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <p class="text-body-secondary small mb-1"><?= htmlspecialchars($libelle) ?></p>
                    <p class="display-6 fw-semibold mb-1"><?= (int) $valeur ?></p>
                    <p class="small mb-0"><?= htmlspecialchars($detail) ?></p>
                </div>
                <div class="card-footer bg-white small text-body-secondary">
                    <?= htmlspecialchars($source) ?> · table <code><?= htmlspecialchars($table) ?></code>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h6 mb-1">Produits ajoutés par semaine</h2>
        <p class="small text-body-secondary"><?= count($semaines) ?> dernières semaines · <?= htmlspecialchars($source) ?></p>
        <svg class="w-100" viewBox="0 0 <?= $largeur ?> <?= $hauteur ?>" role="img"
             aria-label="Produits ajoutés par semaine : <?= htmlspecialchars(implode(', ', $semaines)) ?>">
            <line x1="0" y1="<?= $hauteur - $bas ?>" x2="<?= $largeur ?>" y2="<?= $hauteur - $bas ?>" stroke="#dee2e6"/>
            <?php foreach ($semaines as $i => $nb):
                $h = $nb === 0 ? 0 : max(2, round($zone * $nb / $max));
                $x = $i * $pas + $pas * 0.2;
                $y = $hauteur - $bas - $h;
                $debut = $debutGraphique + $i * 604800;
            ?>
                <rect x="<?= round($x, 1) ?>" y="<?= $y ?>" width="<?= round($pas * 0.6, 1) ?>" height="<?= $h ?>" fill="#495057" rx="2">
                    <title>Semaine du <?= date('d/m', $debut) ?> : <?= $nb ?></title>
                </rect>
                <text x="<?= round($x + $pas * 0.3, 1) ?>" y="<?= $y - 6 ?>" text-anchor="middle" font-size="13" fill="#212529"><?= $nb ?></text>
                <text x="<?= round($x + $pas * 0.3, 1) ?>" y="<?= $hauteur - 8 ?>" text-anchor="middle" font-size="12" fill="#6c757d"><?= date('d/m', $debut) ?></text>
            <?php endforeach; ?>
        </svg>
    </div>
</div>

<div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-secondary" href="/admin/utilisateurs">Utilisateurs</a>
    <a class="btn btn-outline-secondary" href="/admin/corbeille">Corbeille <span class="badge text-bg-secondary"><?= (int) $corbeille ?></span></a>
    <a class="btn btn-outline-secondary" href="/mes-produits">Gestion des produits</a>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
