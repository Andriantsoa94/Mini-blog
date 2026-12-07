<?php
$titre  = 'Supprimer';
$action = $action ?? '/produit/' . (int) $product['id'] . '/supprimer';
$avertissement = $avertissement ?? 'Un administrateur peut le restaurer.';
$ariane = [['/', 'Accueil'], [$retour, $product['name']], [null, 'Supprimer']];
include __DIR__ . '/partials/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4 text-center">
                <img class="miniature rounded border mb-3" src="/<?= htmlspecialchars($product['image']) ?>" alt="">
                <h1 class="h5">Supprimer ce produit ?</h1>
                <p class="fw-semibold mb-1"><?= htmlspecialchars($product['name']) ?></p>
                <p class="text-body-secondary small"><?= htmlspecialchars($avertissement) ?></p>
                <form method="post" action="<?= htmlspecialchars($action) ?>" class="d-flex justify-content-center gap-2">
                    <?= \app\utils\Csrf::champ() ?>
                    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars($retour) ?>">Annuler</a>
                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
