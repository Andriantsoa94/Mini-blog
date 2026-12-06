<?php $titre = 'Inscription'; include __DIR__ . '/partials/header.php'; ?>

<form class="auth-form" method="post" action="/register">
    <h1>Inscription</h1>
    <?php if (!empty($error)): ?>
        <p class="alert-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <label for="nom">Nom</label>
    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom ?? '') ?>" maxlength="50" required autofocus>

    <label for="pwd">Mot de passe</label>
    <input type="password" id="pwd" name="pwd" minlength="8" required>

    <button type="submit">S'inscrire</button>
    <p>Déjà un compte ? <a href="/login">Se connecter</a></p>
</form>

<?php include __DIR__ . '/partials/footer.php'; ?>
