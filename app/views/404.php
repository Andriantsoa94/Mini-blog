<?php $titre = 'Page introuvable'; include __DIR__ . '/partials/header.php'; ?>

<div class="text-center py-5">
    <p class="display-6 text-body-secondary mb-2">404</p>
    <h1 class="h4">Page introuvable</h1>
    <p class="text-body-secondary"><?= htmlspecialchars($message ?? "Cette adresse n'existe pas.") ?></p>
    <a class="btn btn-dark" href="/">Accueil</a>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
