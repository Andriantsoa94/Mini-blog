<?php $titre = 'Inscription'; include __DIR__ . '/partials/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-sm-8 col-md-6 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Inscription</h1>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="post" action="/register">
                    <?= \app\utils\Csrf::champ() ?>
                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($nom ?? '') ?>" maxlength="50" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="pwd" class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="pwd" name="pwd" minlength="8" required>
                        <div class="form-text">8 caractères minimum</div>
                    </div>
                    <button type="submit" class="btn btn-dark w-100">S'inscrire</button>
                </form>
                <p class="small text-center mt-3 mb-0"><a class="link-secondary" href="/login">J'ai déjà un compte</a></p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
