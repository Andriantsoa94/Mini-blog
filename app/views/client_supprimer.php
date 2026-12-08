<?php
$titre  = 'Supprimer';
$retour = '/admin/clients/' . (int) $client['id'];
$ariane = [['/', 'Accueil'], ['/admin/clients', 'Clients'], [$retour, $client['nom']], [null, 'Supprimer']];
include __DIR__ . '/partials/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4 text-center">
                <h1 class="h5">Supprimer ce client ?</h1>
                <p class="fw-semibold mb-1"><?= htmlspecialchars($client['nom']) ?></p>
                <p class="text-body-secondary small">
                    <?= $nbProduits > 0 ? 'Ses ' . (int) $nbProduits . ' produit(s) seront aussi supprimés. ' : '' ?>Action définitive.
                </p>
                <form method="post" action="/admin/clients/<?= (int) $client['id'] ?>/supprimer" class="d-flex justify-content-center gap-2">
                    <a class="btn btn-outline-secondary" href="<?= $retour ?>">Annuler</a>
                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
