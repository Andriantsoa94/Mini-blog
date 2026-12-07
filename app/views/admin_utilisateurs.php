<?php $titre = 'Utilisateurs'; $ariane = [['/', 'Accueil'], [null, 'Utilisateurs']]; include __DIR__ . '/partials/header.php'; ?>

<h1 class="h3 mb-3">Utilisateurs</h1>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>#</th><th>Nom</th><th>Rôle</th><th class="text-end">Produits</th></tr>
            </thead>
            <tbody>
                <?php foreach ($utilisateurs as $u): ?>
                    <tr>
                        <td class="text-body-secondary"><?= (int) $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['nom']) ?></td>
                        <td><span class="badge text-bg-<?= $u['role'] === 'admin' ? 'dark' : 'light border' ?>"><?= htmlspecialchars($u['role']) ?></span></td>
                        <td class="text-end"><?= (int) $u['nb_produits'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
