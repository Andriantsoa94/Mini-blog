<?php
use app\utils\Liste;

$titre = 'Accueil';
include __DIR__ . '/partials/header.php';
?>

<h1>Bienvenue sur notre boutique</h1>

<?php if ($peutAjouter): ?>
    <p><a class="bouton" href="/produits/nouveau">Ajouter un produit</a></p>
<?php endif; ?>

<form class="filtres" id="filtres" method="get" action="/">
    <label for="q">Rechercher</label>
    <input type="search" id="q" name="q" value="<?= htmlspecialchars($criteres['q']) ?>" maxlength="100" placeholder="Nom du produit">
    <label for="tri">Trier par</label>
    <select id="tri" name="tri">
        <?php foreach (['recent' => 'Plus récents', 'nom' => 'Nom', 'prix' => 'Prix'] as $valeur => $libelle): ?>
            <option value="<?= $valeur ?>" <?= $criteres['tri'] === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
        <?php endforeach; ?>
    </select>
    <select name="ordre" aria-label="Ordre">
        <option value="asc" <?= $criteres['ordre'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
        <option value="desc" <?= $criteres['ordre'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
    </select>
    <button type="submit" class="bouton">Appliquer</button>
</form>

<section class="product-list">
    <?php foreach ($products as $product): ?>
        <article class="product-card">
            <a href="/produit/<?= (int) $product['id'] ?>">
                <img src="/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                <h2><?= htmlspecialchars($product['name']) ?></h2>
                <p>Prix : <?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</p>
            </a>
        </article>
    <?php endforeach; ?>
</section>

<?php if ($nbPages > 1): ?>
    <nav class="pagination" aria-label="Pages">
        <?php if ($criteres['page'] > 1): ?>
            <a href="<?= htmlspecialchars(Liste::url($criteres, ['page' => $criteres['page'] - 1])) ?>">← Précédente</a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $nbPages; $p++): ?>
            <?php if ($p === $criteres['page']): ?>
                <span aria-current="page"><?= $p ?></span>
            <?php else: ?>
                <a href="<?= htmlspecialchars(Liste::url($criteres, ['page' => $p])) ?>"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($criteres['page'] < $nbPages): ?>
            <a href="<?= htmlspecialchars(Liste::url($criteres, ['page' => $criteres['page'] + 1])) ?>">Suivante →</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<script src="/js/recherche.js" nonce="<?= htmlspecialchars((string) Flight::get('csp_nonce')) ?>"></script>

<?php include __DIR__ . '/partials/footer.php'; ?>
