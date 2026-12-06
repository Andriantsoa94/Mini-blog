<?php $titre = 'Utilisateurs'; $ariane = [['/', 'Accueil'], [null, 'Utilisateurs']]; include __DIR__ . '/partials/header.php'; ?>

<h1>Utilisateurs</h1>

<table class="tableau">
    <thead>
        <tr><th>#</th><th>Nom</th><th>Rôle</th><th>Produits</th></tr>
    </thead>
    <tbody>
        <?php foreach ($utilisateurs as $u): ?>
            <tr>
                <td><?= (int) $u['id'] ?></td>
                <td><?= htmlspecialchars($u['nom']) ?></td>
                <td><?= htmlspecialchars($u['role']) ?></td>
                <td><?= (int) $u['nb_produits'] ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include __DIR__ . '/partials/footer.php'; ?>
