<?php $titre = 'Connexion'; include __DIR__ . '/partials/header.php'; ?>

<form class="auth-form" method="post" action="/login">
    <h1>Connexion</h1>
    <?php if (!empty($error)): ?>
        <p class="alert-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <label for="nom">Nom</label>
    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom ?? '') ?>" required autofocus>

    <label for="pwd">Mot de passe</label>
    <input type="password" id="pwd" name="pwd" required>

    <button type="submit">Se connecter</button>
    <p>Pas encore de compte ? <a href="/register">S'inscrire</a></p>
</form>

<?php include __DIR__ . '/partials/footer.php'; ?>
