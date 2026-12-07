<?php
$titre  = 'Corbeille';
$ariane = [['/', 'Accueil'], [null, 'Corbeille']];
include __DIR__ . '/partials/header.php';
?>

<h1 class="h3 mb-3">Corbeille</h1>

<?php if (empty($products)): ?>
    <div class="text-center text-body-secondary py-5">Corbeille vide.</div>
<?php else: ?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Image</th><th>Nom</th><th class="text-end">Prix</th><th>Vendeur</th><th>Supprimé le</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><img class="miniature rounded" src="/<?= htmlspecialchars($product['image']) ?>" alt=""></td>
                        <td><?= htmlspecialchars($product['name']) ?></td>
                        <td class="text-end text-nowrap"><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</td>
                        <td class="text-body-secondary"><?= htmlspecialchars($product['vendeur']) ?></td>
                        <td class="text-body-secondary text-nowrap"><?= date('d/m/Y H:i', (int) $product['supprime_le']) ?></td>
                        <td class="text-end text-nowrap">
                            <form class="d-inline" method="post" action="/admin/corbeille/<?= (int) $product['id'] ?>/restaurer">
                                <?= \app\utils\Csrf::champ() ?>
                                <button type="submit" class="btn btn-sm btn-outline-secondary">Restaurer</button>
                            </form>
                            <a class="btn btn-sm btn-outline-danger" href="/admin/corbeille/<?= (int) $product['id'] ?>/supprimer"
                               data-bs-toggle="modal" data-bs-target="#confirmer-suppression"
                               data-nom="<?= htmlspecialchars($product['name']) ?>">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$titreSuppression = 'Supprimer définitivement ?';
$avertissement    = 'Action définitive.';
include __DIR__ . '/partials/confirmer_suppression.php';
?>
<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
