<?php
$titre  = 'Mon profil';
$ariane = [['/', 'Accueil'], [null, 'Mon profil']];
include __DIR__ . '/partials/header.php';
?>

<h1 class="h3 mb-3">Mon profil</h1>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Compte</h2>
                <dl class="row mb-0">
                    <dt class="col-6 fw-normal text-body-secondary">Nom</dt>
                    <dd class="col-6 fw-semibold"><?= htmlspecialchars($profil['nom']) ?></dd>
                    <dt class="col-6 fw-normal text-body-secondary">Rôle</dt>
                    <dd class="col-6"><?= htmlspecialchars($profil['role']) ?></dd>
                    <dt class="col-6 fw-normal text-body-secondary">Inscrit le</dt>
                    <dd class="col-6"><?= $profil['cree_le'] ? date('d/m/Y', (int) $profil['cree_le']) : '—' ?></dd>
                    <dt class="col-6 fw-normal text-body-secondary">Produits</dt>
                    <dd class="col-6 mb-0"><a class="link-secondary" href="/mes-produits"><?= (int) $profil['nb_produits'] ?></a></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Changer le mot de passe</h2>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="post" action="/profil/mot-de-passe">
                    <?= \app\utils\Csrf::champ() ?>
                    <div class="mb-3">
                        <label for="ancien" class="form-label">Mot de passe actuel</label>
                        <input type="password" class="form-control" id="ancien" name="ancien" autocomplete="current-password" required>
                    </div>
                    <div class="mb-3">
                        <label for="nouveau" class="form-label">Nouveau mot de passe</label>
                        <input type="password" class="form-control" id="nouveau" name="nouveau" minlength="<?= (int) $pwdMin ?>" autocomplete="new-password" required>
                        <div class="form-text"><?= (int) $pwdMin ?> caractères minimum</div>
                    </div>
                    <div class="mb-3">
                        <label for="confirmation" class="form-label">Confirmation</label>
                        <input type="password" class="form-control" id="confirmation" name="confirmation" minlength="<?= (int) $pwdMin ?>" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-dark">Enregistrer</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
