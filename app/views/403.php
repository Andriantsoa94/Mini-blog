<?php $titre = 'Accès refusé'; include __DIR__ . '/partials/header.php'; ?>

<section class="page-erreur">
    <h1>Accès refusé</h1>
    <p><?= htmlspecialchars($message ?? "Vous n'avez pas les droits pour accéder à cette page.") ?></p>
    <p><a href="/">Retourner à l'accueil</a></p>
</section>

<?php include __DIR__ . '/partials/footer.php'; ?>
