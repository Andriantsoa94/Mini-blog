<?php http_response_code(500); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Erreur - E-Varotra</title>
    <link rel="icon" type="image/png" href="/images/favicon.png">
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="bg-body-tertiary d-flex flex-column min-vh-100">
    <nav class="navbar bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="/"><img src="/images/logo.png" alt="" class="logo">E-Varotra</a>
        </div>
    </nav>
    <main class="container py-5 flex-grow-1 text-center">
        <p class="display-6 text-body-secondary mb-2">500</p>
        <h1 class="h4">Un problème est survenu</h1>
        <p class="text-body-secondary">Réessayez dans un instant.</p>
        <a class="btn btn-primary" href="/">Accueil</a>
    </main>
</body>
</html>
