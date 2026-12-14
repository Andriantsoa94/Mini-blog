// Bouton « Afficher / Masquer » sur chaque champ mot de passe.
// Sans JavaScript, le champ reste un champ mot de passe normal.
document.addEventListener('DOMContentLoaded', function () {
    // Textes traduits côté serveur (attributs data-txt-* de <body>, voir base.twig).
    var AFFICHER = document.body.dataset.txtAfficher || 'Afficher';
    var MASQUER = document.body.dataset.txtMasquer || 'Masquer';
    var champs = [];
    document.querySelectorAll('input[type="password"]').forEach(function (champ) {
        champs.push(champ);
        var groupe = document.createElement('div');
        groupe.className = 'input-group has-validation';
        champ.parentNode.insertBefore(groupe, champ);
        groupe.appendChild(champ);

        var bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'btn btn-outline-secondary btn-sm';
        bouton.textContent = AFFICHER;
        bouton.setAttribute('aria-pressed', 'false');
        if (champ.id) {
            bouton.setAttribute('aria-controls', champ.id);
        }
        groupe.appendChild(bouton);

        // Le message d'erreur doit rester dans le groupe pour s'afficher sous le champ.
        var suivant = groupe.nextElementSibling;
        if (suivant && suivant.classList.contains('invalid-feedback')) {
            groupe.appendChild(suivant);
        }

        bouton.addEventListener('click', function () {
            var visible = champ.type === 'password';
            champ.type = visible ? 'text' : 'password';
            bouton.textContent = visible ? MASQUER : AFFICHER;
            bouton.setAttribute('aria-pressed', visible ? 'true' : 'false');
            champ.focus();
        });
    });

    // Par sécurité, on remet les champs en mode masqué si la page revient du cache (bouton Retour).
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        champs.forEach(function (c) { c.type = 'password'; });
        document.querySelectorAll('.input-group > button[aria-pressed]').forEach(function (b) {
            b.textContent = AFFICHER;
            b.setAttribute('aria-pressed', 'false');
        });
    });
});
