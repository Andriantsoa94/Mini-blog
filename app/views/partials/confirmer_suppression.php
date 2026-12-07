<div class="modal fade" id="confirmer-suppression" tabindex="-1" aria-labelledby="confirmer-suppression-titre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form class="modal-content" method="post" action="">
            <?= \app\utils\Csrf::champ() ?>
            <div class="modal-header">
                <h2 class="modal-title h5" id="confirmer-suppression-titre">Supprimer ce produit ?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold mb-1" data-nom-produit></p>
                <p class="text-body-secondary small mb-0">Action definitive.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</div>
<script src="/js/suppression.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>"></script>
