<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - E-Varotra</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body>
    <header>
        <div class="container">
            <nav>
                <a href="/" class="logo">E-Varotra</a>
                <ul class="menu">
                    <li><a href="/">Accueil</a></li>
                    <li><a href="/login">Connexion</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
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
    </main>

    <footer>
        <p>&copy; 2025 E-Varotra</p>
    </footer>
</body>
</html>
