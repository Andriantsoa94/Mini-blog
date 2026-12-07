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

    if (champ.value) {
        champ.focus();
        champ.setSelectionRange(champ.value.length, champ.value.length);
    }
})();
