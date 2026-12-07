<?php
$titre  = empty($id) ? 'Nouveau produit' : 'Modifier le produit';
$action = empty($id) ? '/produits/nouveau' : '/produit/' . (int) $id . '/modifier';
$retour = empty($id) ? '/' : '/produit/' . (int) $id;
$ariane = empty($id)
    ? [['/', 'Accueil'], [null, $titre]]
    : [['/', 'Accueil'], [$retour, $valeurs['name'] ?? 'Produit'], [null, 'Modifier']];
include __DIR__ . '/partials/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3"><?= htmlspecialchars($titre) ?></h1>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="post" action="<?= $action ?>" enctype="multipart/form-data">
                    <?= \app\utils\Csrf::champ() ?>
                    <div class="mb-3">
                        <label for="name" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($valeurs['name'] ?? '') ?>" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label for="price" class="form-label">Prix</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="price" name="price" value="<?= htmlspecialchars((string) ($valeurs['price'] ?? '')) ?>" min="1" step="1" required>
                            <span class="input-group-text">Ar</span>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="image" class="form-label"><?= empty($id) ? 'Image' : 'Nouvelle image (facultatif)' ?></label>
                        <?php if (!empty($imageActuelle)): ?>
                            <div class="mb-2"><img class="miniature rounded border" src="/<?= htmlspecialchars($imageActuelle) ?>" alt="Image actuelle"></div>
                        <?php endif; ?>
                        <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/webp" <?= empty($id) ? 'required' : '' ?>>
                        <div class="form-text">JPEG, PNG, WebP · 2 Mo max</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-dark">Enregistrer</button>
                        <a class="btn btn-outline-secondary" href="<?= $retour ?>">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
