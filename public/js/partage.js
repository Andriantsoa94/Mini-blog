(function () {
    var bouton = document.getElementById('copier-lien');
    var champ = document.getElementById('lien-produit');
    if (!bouton || !champ) {
        return;
    }

    // Textes traduits côté serveur : libellé du bouton et attribut data-copie (voir produit.twig).
    var texte = bouton.textContent;
    var copie = bouton.dataset.copie || 'Lien copié !';

    bouton.addEventListener('click', function () {
        var confirmer = function () {
            bouton.textContent = copie;
            setTimeout(function () { bouton.textContent = texte; }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(champ.value).then(confirmer);
        } else {
            champ.select();
            document.execCommand('copy');
            confirmer();
        }
    });
})();
