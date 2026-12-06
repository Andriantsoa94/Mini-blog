// Copie l'adresse stable de la fiche produit pour la partager.
(function () {
    var bouton = document.getElementById('copier-lien');
    var champ = document.getElementById('lien-produit');
    if (!bouton || !champ) {
        return;
    }

    bouton.addEventListener('click', function () {
        var confirmer = function () {
            bouton.textContent = 'Lien copié !';
            setTimeout(function () { bouton.textContent = 'Copier le lien'; }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(champ.value).then(confirmer);
        } else {
            // Repli pour les pages en HTTP : on sélectionne le lien
            champ.select();
            document.execCommand('copy');
            confirmer();
        }
    });
})();
