// H1 : état de la connexion (hors ligne / de nouveau en ligne), même présentation que les notifications du site
(function () {
    var bandeau = document.getElementById('bandeau-connexion');
    if (!bandeau) {
        return;
    }
    var icone = bandeau.querySelector('.bandeau-icone');
    var texte = bandeau.querySelector('.bandeau-texte');
    var fermer = bandeau.querySelector('.bandeau-fermer');
    var minuteur = null;

    function lire(cle, defaut) {
        return document.body.dataset[cle] || defaut;
    }

    function montrer(enLigne) {
        clearTimeout(minuteur);
        bandeau.classList.toggle('bandeau-hors-ligne', !enLigne);
        bandeau.classList.toggle('bandeau-en-ligne', enLigne);
        icone.textContent = enLigne ? '✓' : '!';
        texte.textContent = enLigne
            ? lire('txtEnLigne', 'Connexion rétablie.')
            : lire('txtHorsLigne', 'Vous êtes hors ligne : les envois de formulaires échoueront jusqu’au retour du réseau.');
        bandeau.hidden = false;
        if (enLigne) {
            minuteur = setTimeout(function () { bandeau.hidden = true; }, 4000);
        }
    }

    // Le message hors ligne reste tant que le réseau n'est pas revenu ; la croix le masque s'il gêne (ex. bouton d'envoi derrière)
    if (fermer) {
        fermer.addEventListener('click', function () { bandeau.hidden = true; });
    }

    window.addEventListener('offline', function () { montrer(false); });
    window.addEventListener('online', function () { montrer(true); });
    if (!navigator.onLine) {
        montrer(false);
    }
})();
