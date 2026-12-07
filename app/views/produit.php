<?php
$titre  = $product['name'];
$ariane = [[$retour, 'Accueil'], [null, $product['name']]];

$base    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$partage = [
    'url'         => $base . '/produit/' . (int) $product['id'],
    'titre'       => $product['name'],
    'description' => number_format((float) $product['price'], 0, ',', ' ') . ' Ar - vendu par ' . $product['vendeur'],
    'image'       => $base . '/' . $product['image'],
];
include __DIR__ . '/partials/header.php';
?>

<div class="card shadow-sm mb-4">
    <div class="row g-0">
        <div class="col-md-5">
            <img class="img-fluid rounded-start fiche-img" src="/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
        </div>
        <div class="col-md-7">
            <div class="card-body p-4">
                <h1 class="h3"><?= htmlspecialchars($product['name']) ?></h1>
                <p class="text-body-secondary mb-2">Vendu par <?= htmlspecialchars($product['vendeur']) ?></p>
                <p class="fs-4 fw-semibold"><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</p>

                <div class="input-group mb-3">
                    <input type="text" class="form-control" id="lien-produit" value="<?= htmlspecialchars($partage['url']) ?>" readonly aria-label="Lien du produit">
                    <button type="button" class="btn btn-outline-secondary" id="copier-lien">Copier le lien</button>
                </div>

                <?php if ($peutModifier): ?>
                    <div class="d-flex gap-2">
                        <a class="btn btn-dark" href="/produit/<?= (int) $product['id'] ?>/modifier">Modifier</a>
                        <a class="btn btn-outline-danger" href="/produit/<?= (int) $product['id'] ?>/supprimer"
                           data-bs-toggle="modal" data-bs-target="#confirmer-suppression"
                           data-nom="<?= htmlspecialchars($product['name']) ?>">Supprimer</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($autres)): ?>
    <h2 class="h5 mb-3">Du même vendeur</h2>
    <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
        <?php foreach ($autres as $autre): ?>
            <div class="col">
                <div class="card h-100 shadow-sm">
                    <img class="card-img-top carte-img" src="/<?= htmlspecialchars($autre['image']) ?>" alt="<?= htmlspecialchars($autre['name']) ?>">
                    <div class="card-body">
                        <h3 class="h6 card-title mb-1">
                            <a class="link-dark text-decoration-none stretched-link" href="/produit/<?= (int) $autre['id'] ?>"><?= htmlspecialchars($autre['name']) ?></a>
                        </h3>
                        <p class="fw-semibold mb-0"><?= number_format((float) $autre['price'], 0, ',', ' ') ?> Ar</p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<a class="link-secondary" href="<?= htmlspecialchars($retour) ?>">&larr; Retour</a>

<?php if ($peutModifier) include __DIR__ . '/partials/confirmer_suppression.php'; ?>
<script src="/js/partage.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>"></script>

<?php include __DIR__ . '/partials/footer.php'; ?>
