<?php $titre = 'Accès refusé'; include __DIR__ . '/partials/header.php'; ?>

<div class="text-center py-5">
    <p class="display-6 text-body-secondary mb-2">403</p>
    <h1 class="h4">Accès refusé</h1>
    <p class="text-body-secondary"><?= htmlspecialchars($message ?? "Vous n'avez pas accès à cette page.") ?></p>
    <a class="btn btn-dark" href="/">Accueil</a>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
