document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[method="post" i]').forEach((form) => {
        let submitted = false;
        form.addEventListener('submit', (e) => {
            if (submitted) {
                e.preventDefault();
                return;
            }
            submitted = true;
            // Désactiver après la sérialisation du formulaire pour conserver name/value du bouton cliqué
            setTimeout(() => {
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
                    btn.disabled = true;
                });
            }, 0);
        });
    });
});
