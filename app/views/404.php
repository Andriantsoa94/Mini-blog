<?php $titre = 'Page introuvable'; include __DIR__ . '/partials/header.php'; ?>

<section class="page-erreur">
    <h1>Page introuvable</h1>
    <p><?= htmlspecialchars($message ?? "L'adresse demandée n'existe pas ou a été déplacée.") ?></p>
    <p><a href="/">Retourner à l'accueil</a></p>
</section>

<?php include __DIR__ . '/partials/footer.php'; ?>
