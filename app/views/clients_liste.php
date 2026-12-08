<?php
$titre  = 'Clients';
$q      = is_string($q) ? $q : '';
$ariane = [['/', 'Accueil'], [null, 'Clients']];
include __DIR__ . '/partials/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Clients</h1>
    <a class="btn btn-dark" href="/admin/clients/nouveau">Ajouter un client</a>
</div>

<form class="mb-3" method="get" action="/admin/clients" role="search">
    <div class="input-group">
        <input type="search" class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Nom du client" aria-label="Rechercher un client">
        <button class="btn btn-outline-secondary" type="submit">Rechercher</button>
    </div>
</form>

<?php if (empty($clients)): ?>
    <div class="text-center text-body-secondary py-5">
        <?= $q !== '' ? 'Aucun client ne correspond à « ' . htmlspecialchars($q) . ' ».' : 'Aucun client.' ?>
        <?php if ($q !== ''): ?><div class="mt-2"><a class="link-secondary" href="/admin/clients">Voir tous les clients</a></div><?php endif; ?>
    </div>
<?php else: ?>
<p class="small text-body-secondary"><?= count($clients) ?> client(s)</p>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Nom</th><th class="text-end">Produits</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                    <tr>
                        <td><a class="link-dark" href="/admin/clients/<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></a></td>
                        <td class="text-end"><?= (int) $c['nb_produits'] ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="/admin/clients/<?= (int) $c['id'] ?>/modifier">Modifier</a>
                            <a class="btn btn-sm btn-outline-danger" href="/admin/clients/<?= (int) $c['id'] ?>/supprimer">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
