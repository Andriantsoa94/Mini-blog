<?php $titre = 'Accueil'; include __DIR__ . '/partials/header.php'; ?>

<h1>Bienvenue sur notre boutique</h1>

<?php if ($peutAjouter): ?>
    <p><a class="bouton" href="/produits/nouveau">Ajouter un produit</a></p>
<?php endif; ?>

<section class="product-list">
    <?php foreach ($products as $product): ?>
        <article class="product-card">
            <a href="/produit/<?= (int) $product['id'] ?>">
                <img src="/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                <h2><?= htmlspecialchars($product['name']) ?></h2>
                <p>Prix : <?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</p>
            </a>
        </article>
    <?php endforeach; ?>
</section>

<?php include __DIR__ . '/partials/footer.php'; ?>
