document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[method="post" i]').forEach((form) => {
        let submitted = false;
        form.addEventListener('submit', (e) => {
            if (submitted) {
                e.preventDefault();
                return;
            }
            submitted = true;
            const submitter = e.submitter;
            // Désactiver après la sérialisation du formulaire pour conserver name/value du bouton cliqué
            setTimeout(() => {
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
                    btn.disabled = true;
                });
                if (submitter && submitter.tagName === 'BUTTON' && !submitter.querySelector('.spinner-border')) {
                    submitter.dataset.originalHtml = submitter.innerHTML;
                    submitter.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Envoi…';
                }
            }, 0);
        });
    });

    // Réactiver les boutons si l'utilisateur revient via le bouton Retour du navigateur (bfcache)
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        document.querySelectorAll('form[method="post" i] button[type="submit"], form[method="post" i] input[type="submit"]').forEach((btn) => {
            btn.disabled = false;
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        });
    });
});
