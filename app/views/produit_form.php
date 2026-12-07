<?php
$titre  = empty($id) ? 'Nouveau produit' : 'Modifier le produit';
$action = empty($id) ? '/produits/nouveau' : '/produit/' . (int) $id . '/modifier';
$retour = empty($id) ? '/' : '/produit/' . (int) $id;
$ariane = empty($id)
    ? [['/', 'Accueil'], [null, $titre]]
    : [['/', 'Accueil'], [$retour, $valeurs['name'] ?? 'Produit'], [null, 'Modifier']];
include __DIR__ . '/partials/header.php';
?>

<form class="auth-form" method="post" action="<?= $action ?>" enctype="multipart/form-data">
    <h1><?= htmlspecialchars($titre) ?></h1>
    <?php if (!empty($error)): ?>
        <p class="alert-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <label for="name">Nom</label>
    <input type="text" id="name" name="name" value="<?= htmlspecialchars($valeurs['name'] ?? '') ?>" maxlength="255" required>

    <label for="price">Prix (Ar)</label>
    <input type="number" id="price" name="price" value="<?= htmlspecialchars((string) ($valeurs['price'] ?? '')) ?>" min="1" step="1" required>

    <label for="image">Image <?= empty($id) ? '' : '(facultatif : laisser vide pour garder l\'image actuelle)' ?></label>
    <?php if (!empty($imageActuelle)): ?>
        <img class="miniature" src="/<?= htmlspecialchars($imageActuelle) ?>" alt="Image actuelle">
    <?php endif; ?>
    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" <?= empty($id) ? 'required' : '' ?>>
    <small>JPEG, PNG ou WebP, 2 Mo maximum.</small>

    <button type="submit">Enregistrer</button>
    <a href="<?= $retour ?>">Annuler</a>
</form>

<?php include __DIR__ . '/partials/footer.php'; ?>
