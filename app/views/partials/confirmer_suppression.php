<?php
$titreSuppression = $titreSuppression ?? 'Supprimer ce produit ?';
$avertissement    = $avertissement ?? 'Un administrateur peut le restaurer.';
?>
<div class="modal fade" id="confirmer-suppression" tabindex="-1" aria-labelledby="confirmer-suppression-titre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="">
            <?= \app\utils\Csrf::champ() ?>
            <div class="modal-header">
                <h2 class="modal-title h5" id="confirmer-suppression-titre"><?= htmlspecialchars($titreSuppression) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold mb-1" data-nom-produit></p>
                <p class="text-body-secondary small mb-0"><?= htmlspecialchars($avertissement) ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</div>
<script src="/js/suppression.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>"></script>
