<?php
$titre  = empty($id) ? 'Nouveau produit' : 'Modifier le produit';
$action = empty($id) ? '/produits/nouveau' : '/produit/' . (int) $id . '/modifier';
$retour = empty($id) ? '/' : '/produit/' . (int) $id;
$ariane = empty($id)
    ? [['/', 'Accueil'], [null, $titre]]
    : [['/', 'Accueil'], [$retour, $valeurs['name'] ?? 'Produit'], [null, 'Modifier']];
include __DIR__ . '/partials/header.php';
?>

<form class="auth-form" method="post" action="<?= $action ?>">
    <h1><?= htmlspecialchars($titre) ?></h1>
    <?php if (!empty($error)): ?>
        <p class="alert-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <label for="name">Nom</label>
    <input type="text" id="name" name="name" value="<?= htmlspecialchars($valeurs['name'] ?? '') ?>" maxlength="255" required>

    <label for="price">Prix (Ar)</label>
    <input type="number" id="price" name="price" value="<?= htmlspecialchars((string) ($valeurs['price'] ?? '')) ?>" min="1" step="1" required>

    <label for="image">Image</label>
    <select id="image" name="image">
        <?php foreach ($images as $img): ?>
            <option value="<?= htmlspecialchars($img) ?>" <?= ($valeurs['image'] ?? '') === $img ? 'selected' : '' ?>><?= htmlspecialchars($img) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Enregistrer</button>
    <a href="<?= $retour ?>">Annuler</a>
</form>

<?php include __DIR__ . '/partials/footer.php'; ?>
