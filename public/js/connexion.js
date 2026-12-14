// H1 : bandeau d'état de la connexion (hors ligne / de nouveau en ligne)
(function () {
    var bandeau = document.getElementById('bandeau-connexion');
    if (!bandeau) {
        return;
    }
    var icone = bandeau.querySelector('.bandeau-icone');
    var texte = bandeau.querySelector('.bandeau-texte');
    var minuteur = null;

    function lire(cle, defaut) {
        return document.body.dataset[cle] || defaut;
    }

    function montrer(enLigne) {
        clearTimeout(minuteur);
        bandeau.classList.toggle('bandeau-hors-ligne', !enLigne);
        bandeau.classList.toggle('bandeau-en-ligne', enLigne);
        icone.textContent = enLigne ? '✓' : '⚠';
        texte.textContent = enLigne
            ? lire('txtEnLigne', 'Connexion rétablie.')
            : lire('txtHorsLigne', 'Vous êtes hors ligne : les envois de formulaires échoueront jusqu’au retour du réseau.');
        bandeau.hidden = false;
        if (enLigne) {
            minuteur = setTimeout(function () { bandeau.hidden = true; }, 4000);
        }
    }

    window.addEventListener('offline', function () { montrer(false); });
    window.addEventListener('online', function () { montrer(true); });
    if (!navigator.onLine) {
        montrer(false);
    }
})();
