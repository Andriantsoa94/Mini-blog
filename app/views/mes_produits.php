<?php
$titre  = $admin ? 'Gestion des produits' : 'Mes produits';
$ariane = [['/', 'Accueil'], [null, $titre]];
include __DIR__ . '/partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= htmlspecialchars($titre) ?></h1>
    <a class="btn btn-dark" href="/produits/nouveau">Ajouter</a>
</div>

<?php if (empty($products)): ?>
    <div class="text-center text-body-secondary py-5">Aucun produit.</div>
<?php else: ?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Image</th><th>Nom</th><th class="text-end">Prix</th>
                    <?php if ($admin): ?><th>Vendeur</th><?php endif; ?>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><img class="miniature rounded" src="/<?= htmlspecialchars($product['image']) ?>" alt=""></td>
                        <td><a class="link-dark" href="/produit/<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></td>
                        <td class="text-end text-nowrap"><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</td>
                        <?php if ($admin): ?><td class="text-body-secondary"><?= htmlspecialchars($product['vendeur']) ?></td><?php endif; ?>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="/produit/<?= (int) $product['id'] ?>/modifier">Modifier</a>
                            <a class="btn btn-sm btn-outline-danger" href="/produit/<?= (int) $product['id'] ?>/supprimer"
                               data-bs-toggle="modal" data-bs-target="#confirmer-suppression"
                               data-nom="<?= htmlspecialchars($product['name']) ?>">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
    <?php include __DIR__ . '/partials/confirmer_suppression.php'; ?>
<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
