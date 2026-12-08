<?php
$titre  = empty($id) ? 'Nouveau client' : 'Modifier le client';
$action = empty($id) ? '/admin/clients/nouveau' : '/admin/clients/' . (int) $id . '/modifier';
$retour = empty($id) ? '/admin/clients' : '/admin/clients/' . (int) $id;
$ariane = empty($id)
    ? [['/', 'Accueil'], ['/admin/clients', 'Clients'], [null, 'Nouveau']]
    : [['/', 'Accueil'], ['/admin/clients', 'Clients'], [$retour, $valeurs['nom'] ?? 'Client'], [null, 'Modifier']];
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
                <form method="post" action="<?= $action ?>">
                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($valeurs['nom'] ?? '') ?>" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="pwd" class="form-label">Mot de passe<?= empty($id) ? '' : ' <span class="text-body-secondary small">(vide = inchangé)</span>' ?></label>
                        <input type="password" class="form-control" id="pwd" name="pwd" <?= empty($id) ? 'required' : '' ?>>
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
