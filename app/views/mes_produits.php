<?php
$titre  = 'Mes produits';
$ariane = [['/', 'Accueil'], [null, 'Mes produits']];
include __DIR__ . '/partials/header.php';
?>

<h1>Mes produits</h1>

<p><a class="bouton" href="/produits/nouveau">Ajouter un produit</a></p>

<?php if (empty($products)): ?>
    <div class="liste-vide">
        <p>Vous n'avez encore ajouté aucun produit.</p>
    </div>
<?php else: ?>
<table class="tableau">
    <thead>
        <tr><th>Nom</th><th>Prix</th><th>Actions</th></tr>
    </thead>
    <tbody>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><a href="/produit/<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></td>
                <td><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</td>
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
