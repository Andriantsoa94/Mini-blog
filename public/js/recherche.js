// Recherche automatique AVEC délai : on attend que l'utilisateur ait fini de
// taper (400 ms sans frappe) et au moins 2 caractères, au lieu d'envoyer une
// requête au serveur à chaque touche.
(function () {
    var champ = document.getElementById('q');
    var formulaire = document.getElementById('filtres');
    if (!champ || !formulaire) {
        return;
    }

    var DELAI_MS = 400;
    var MIN_CARACTERES = 2;
    var minuteur = null;
    var derniereValeur = champ.value.trim();

    champ.addEventListener('input', function () {
        clearTimeout(minuteur);
        minuteur = setTimeout(function () {
            var valeur = champ.value.trim();
            if (valeur === derniereValeur) {
                return;
            }
            if (valeur.length === 0 || valeur.length >= MIN_CARACTERES) {
                derniereValeur = valeur;
                formulaire.submit();
            }
        }, DELAI_MS);
    });

    // Après rechargement, le curseur revient à la fin du texte saisi
    if (champ.value) {
        champ.focus();
        champ.setSelectionRange(champ.value.length, champ.value.length);
    }
})();
