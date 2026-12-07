<?php
use app\utils\Liste;

$titre = 'Accueil';
include __DIR__ . '/partials/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Produits</h1>
    <?php if ($peutAjouter): ?>
        <a class="btn btn-dark" href="/produits/nouveau">Ajouter</a>
    <?php endif; ?>
</div>

<form class="card card-body shadow-sm mb-3" id="filtres" method="get" action="/">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label for="q" class="form-label small text-body-secondary mb-1">Recherche</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= htmlspecialchars($criteres['q']) ?>" maxlength="100" placeholder="Nom du produit">
        </div>
        <div class="col-6 col-md-2">
            <label for="prix_min" class="form-label small text-body-secondary mb-1">Prix min</label>
            <input type="number" class="form-control" id="prix_min" name="prix_min" min="0" step="1" value="<?= htmlspecialchars((string) ($criteres['prix_min'] ?? '')) ?>">
        </div>
        <div class="col-6 col-md-2">
            <label for="prix_max" class="form-label small text-body-secondary mb-1">Prix max</label>
            <input type="number" class="form-control" id="prix_max" name="prix_max" min="0" step="1" value="<?= htmlspecialchars((string) ($criteres['prix_max'] ?? '')) ?>">
        </div>
        <div class="col-6 col-md-2">
            <label for="tri" class="form-label small text-body-secondary mb-1">Tri</label>
            <select class="form-select" id="tri" name="tri">
                <?php foreach (['recent' => 'Récents', 'nom' => 'Nom', 'prix' => 'Prix'] as $valeur => $libelle): ?>
                    <option value="<?= $valeur ?>" <?= $criteres['tri'] === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="ordre" class="form-label small text-body-secondary mb-1">Ordre</label>
            <select class="form-select" id="ordre" name="ordre">
                <option value="asc" <?= $criteres['ordre'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
                <option value="desc" <?= $criteres['ordre'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
            </select>
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-dark">Appliquer</button>
            <?php if (Liste::url($criteres) !== '/'): ?>
                <a class="btn btn-outline-secondary" href="/">Effacer</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if (empty($products)): ?>
    <div class="text-center text-body-secondary py-5">
        <?php if ($total > 0): ?>
            <p>Page inexistante.</p>
            <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(Liste::url($criteres, ['page' => 1])) ?>">Page 1</a>
        <?php elseif (Liste::url($criteres) !== '/'): ?>
            <p>Aucun résultat.</p>
            <a class="btn btn-outline-secondary" href="/">Effacer les filtres</a>
        <?php else: ?>
            <p>Aucun produit.</p>
            <?php if ($peutAjouter): ?>
                <a class="btn btn-dark" href="/produits/nouveau">Ajouter</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="small text-body-secondary mb-2"><?= $total ?> produit<?= $total > 1 ? 's' : '' ?></p>
<?php endif; ?>

<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
    <?php foreach ($products as $product): ?>
        <div class="col">
            <div class="card h-100 shadow-sm">
                <img class="card-img-top carte-img" src="/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                <div class="card-body">
                    <h2 class="h6 card-title mb-1">
                        <a class="link-dark text-decoration-none stretched-link" href="/produit/<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a>
                    </h2>
                    <p class="fw-semibold mb-0"><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</p>
                    <small class="text-body-secondary"><?= htmlspecialchars($product['vendeur']) ?></small>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($nbPages > 1): ?>
    <nav class="mt-4" aria-label="Pages">
        <ul class="pagination justify-content-center">
            <li class="page-item<?= $criteres['page'] > 1 ? '' : ' disabled' ?>">
                <a class="page-link link-dark" href="<?= htmlspecialchars(Liste::url($criteres, ['page' => max(1, $criteres['page'] - 1)])) ?>" aria-label="Précédente">&laquo;</a>
            </li>
            <?php for ($p = 1; $p <= $nbPages; $p++): ?>
                <?php if ($p === $criteres['page']): ?>
                    <li class="page-item active" aria-current="page"><span class="page-link"><?= $p ?></span></li>
                <?php else: ?>
                    <li class="page-item"><a class="page-link link-dark" href="<?= htmlspecialchars(Liste::url($criteres, ['page' => $p])) ?>"><?= $p ?></a></li>
                <?php endif; ?>
            <?php endfor; ?>
            <li class="page-item<?= $criteres['page'] < $nbPages ? '' : ' disabled' ?>">
                <a class="page-link link-dark" href="<?= htmlspecialchars(Liste::url($criteres, ['page' => min($nbPages, $criteres['page'] + 1)])) ?>" aria-label="Suivante">&raquo;</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<script src="/js/recherche.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>"></script>

<?php include __DIR__ . '/partials/footer.php'; ?>
