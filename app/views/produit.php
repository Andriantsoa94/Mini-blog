<?php $titre = $product['name']; include __DIR__ . '/partials/header.php'; ?>

<section class="product-detail">
    <img src="/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
    <div class="info">
        <h1><?= htmlspecialchars($product['name']) ?></h1>
        <p><strong>Prix :</strong> <?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</p>
    </div>
</section>

<?php include __DIR__ . '/partials/footer.php'; ?>
