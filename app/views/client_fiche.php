<?php
$titre  = $client['nom'];
$ariane = [['/', 'Accueil'], ['/admin/clients', 'Clients'], [null, $client['nom']]];
include __DIR__ . '/partials/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><?= htmlspecialchars($client['nom']) ?></h1>
    <div class="d-flex gap-2">
        <a class="btn btn-dark" href="/admin/clients/<?= (int) $client['id'] ?>/modifier">Modifier</a>
        <a class="btn btn-outline-danger" href="/admin/clients/<?= (int) $client['id'] ?>/supprimer">Supprimer</a>
    </div>
</div>

<h2 class="h6 mb-2">Produits (<?= count($produits) ?>)</h2>
<?php if (empty($produits)): ?>
    <div class="text-center text-body-secondary py-5">Aucun produit.</div>
<?php else: ?>
<div class="card shadow-sm">
    <ul class="list-group list-group-flush">
        <?php foreach ($produits as $p): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <a class="link-dark" href="/produit/<?= (int) $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></a>
                <span class="text-nowrap"><?= number_format((float) $p['price'], 0, ',', ' ') ?> Ar</span>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<a class="btn btn-outline-secondary mt-3" href="/admin/clients">Retour à la liste</a>

<?php include __DIR__ . '/partials/footer.php'; ?>
