<?php
$titre  = $product['name'];
$ariane = [[$retour, 'Accueil'], [null, $product['name']]];

// Adresse absolue et stable de la fiche : c'est elle qu'on partage
$base    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$partage = [
    'url'         => $base . '/produit/' . (int) $product['id'],
    'titre'       => $product['name'],
    'description' => number_format((float) $product['price'], 0, ',', ' ') . ' Ar - vendu par ' . $product['vendeur'],
    'image'       => $base . '/' . $product['image'],
];
include __DIR__ . '/partials/header.php';
?>

<section class="product-detail">
    <img src="/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
    <div class="info">
        <h1><?= htmlspecialchars($product['name']) ?></h1>
        <p><strong>Vendu par :</strong> <?= htmlspecialchars($product['vendeur']) ?></p>
        <p><strong>Prix :</strong> <?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</p>

        <p class="partage">
            <input type="text" id="lien-produit" value="<?= htmlspecialchars($partage['url']) ?>" readonly aria-label="Lien du produit">
            <button type="button" class="bouton" id="copier-lien">Copier le lien</button>
        </p>

        <?php if ($peutModifier): ?>
            <div class="actions">
                <a class="bouton" href="/produit/<?= (int) $product['id'] ?>/modifier">Modifier</a>
                <form method="post" action="/produit/<?= (int) $product['id'] ?>/supprimer">
                    <button type="submit" class="bouton bouton-danger">Supprimer</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($autres)): ?>
    <section class="related-products">
        <h2>Autres produits de <?= htmlspecialchars($product['vendeur']) ?></h2>
        <div class="product-list">
            <?php foreach ($autres as $autre): ?>
                <article class="product-card">
                    <a href="/produit/<?= (int) $autre['id'] ?>">
                        <img src="/<?= htmlspecialchars($autre['image']) ?>" alt="<?= htmlspecialchars($autre['name']) ?>">
                        <h3><?= htmlspecialchars($autre['name']) ?></h3>
                        <p><?= number_format((float) $autre['price'], 0, ',', ' ') ?> Ar</p>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<p><a href="<?= htmlspecialchars($retour) ?>">← Retour à la liste</a></p>

<script src="/js/partage.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>"></script>

<?php include __DIR__ . '/partials/footer.php'; ?>
