<?php
/** @var bool $admin l'administrateur gère tous les produits */
$titre  = $admin ? 'Gestion des produits' : 'Mes produits';
$ariane = [['/', 'Accueil'], [null, $titre]];
include __DIR__ . '/partials/header.php';
?>

<h1><?= htmlspecialchars($titre) ?></h1>

<p><a class="bouton" href="/produits/nouveau">Ajouter un produit</a></p>

<?php if (empty($products)): ?>
    <div class="liste-vide">
        <p><?= $admin ? "Aucun produit pour le moment." : "Vous n'avez encore ajouté aucun produit." ?></p>
    </div>
<?php else: ?>
<table class="tableau">
    <thead>
        <tr>
            <th>Image</th><th>Nom</th><th>Prix</th>
            <?php if ($admin): ?><th>Vendeur</th><?php endif; ?>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><img class="miniature" src="/<?= htmlspecialchars($product['image']) ?>" alt=""></td>
                <td><a href="/produit/<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></td>
                <td><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</td>
                <?php if ($admin): ?><td><?= htmlspecialchars($product['vendeur']) ?></td><?php endif; ?>
                <td class="actions">
                    <a class="bouton" href="/produit/<?= (int) $product['id'] ?>/modifier">Modifier</a>
                    <form method="post" action="/produit/<?= (int) $product['id'] ?>/supprimer">
                        <button type="submit" class="bouton bouton-danger">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
