(function () {
    var fenetre = document.getElementById('confirmer-suppression');
    if (!fenetre) {
        return;
    }

    var formulaire = fenetre.querySelector('form');
    var nom = fenetre.querySelector('[data-nom-produit]');

    fenetre.addEventListener('show.bs.modal', function (evenement) {
        var bouton = evenement.relatedTarget;
        formulaire.action = bouton.getAttribute('href');
        nom.textContent = bouton.getAttribute('data-nom');
    });
})();
