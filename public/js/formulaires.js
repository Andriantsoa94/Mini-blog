(function () {
    document.addEventListener('submit', function (evenement) {
        var formulaire = evenement.target;
        if ((formulaire.method || '').toLowerCase() !== 'post') {
            return;
        }
        if (formulaire.dataset.envoye === '1') {
            evenement.preventDefault();
            return;
        }
        formulaire.dataset.envoye = '1';

        formulaire.querySelectorAll('button[type="submit"]').forEach(function (bouton) {
            bouton.disabled = true;
            bouton.textContent = 'Envoi…';
        });
    });

    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-envoye="1"]').forEach(function (formulaire) {
            delete formulaire.dataset.envoye;
            formulaire.querySelectorAll('button[type="submit"]').forEach(function (bouton) {
                bouton.disabled = false;
                if (bouton.dataset.texte) {
                    bouton.textContent = bouton.dataset.texte;
                }
            });
        });
    });

    document.querySelectorAll('form button[type="submit"]').forEach(function (bouton) {
        bouton.dataset.texte = bouton.textContent;
    });
})();
