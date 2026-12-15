document.addEventListener('DOMContentLoaded', () => {
    const DELAI_MAX_MS = 15000; // D9 : sans réponse après 15 s, l'envoi compte comme un échec réseau
    const texte = (cle, defaut) => document.body.dataset[cle] || defaut;

    // Remet les boutons d'un formulaire dans leur état d'origine (après un échec, ou au retour arrière)
    function reactiver(form) {
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
            btn.disabled = false;
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
                delete btn.dataset.originalHtml;
            }
        });
        delete form.dataset.envoiEnCours;
    }

    function bloquer(form, submitter) {
        form.dataset.envoiEnCours = '1';
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
            btn.disabled = true;
        });
        if (submitter && submitter.tagName === 'BUTTON' && !submitter.querySelector('.spinner-border')) {
            submitter.dataset.originalHtml = submitter.innerHTML;
            submitter.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Envoi…';
        }
    }

    function retirerEchec(form) {
        const ancien = form.previousElementSibling;
        if (ancien && ancien.classList.contains('echec-envoi')) {
            ancien.remove();
        }
    }

    // Message au-dessus du formulaire : la saisie est toujours là, « Réessayer » renvoie le formulaire tel qu'il est
    function afficherEchec(form, relancer) {
        retirerEchec(form);
        const boite = document.createElement('div');
        boite.className = 'echec-envoi notif notif-erreur notif-en-ligne';
        boite.setAttribute('role', 'alert');

        const icone = document.createElement('span');
        icone.className = 'notif-icone';
        icone.setAttribute('aria-hidden', 'true');
        icone.textContent = '!';
        const message = document.createElement('span');
        message.className = 'me-auto';
        message.textContent = texte('txtEchec', 'Réseau indisponible. Votre saisie est conservée.');

        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'btn btn-sm btn-primary';
        bouton.textContent = texte('txtReessayer', 'Réessayer');
        bouton.addEventListener('click', relancer);

        boite.append(icone, message, bouton);
        form.parentNode.insertBefore(boite, form);
        if (boite.scrollIntoView) {
            boite.scrollIntoView({ block: 'nearest' });
        }
    }

    // Formulaire envoyé par fetch : la page reste affichée si le réseau échoue, donc la saisie est conservée
    function envoyerParFetch(form) {
        async function envoyer(submitter) {
            if (form.dataset.envoiEnCours) {
                return;
            }
            retirerEchec(form);
            // Lire les champs AVANT de désactiver les boutons ; le bouton cliqué (name/value) est ajouté à la main
            const donnees = new FormData(form);
            if (submitter && submitter.name) {
                donnees.append(submitter.name, submitter.value);
            }
            const relancer = () => envoyer(submitter);
            bloquer(form, submitter);

            if (!navigator.onLine) {
                reactiver(form);
                afficherEchec(form, relancer);
                return;
            }

            const arret = new AbortController();
            const minuteur = setTimeout(() => arret.abort(), DELAI_MAX_MS);
            try {
                const reponse = await fetch(form.action, {
                    method: 'POST',
                    body: donnees,
                    signal: arret.signal,
                    credentials: 'same-origin',
                    headers: { 'X-Form-Fetch': '1' },
                });
                if ((reponse.headers.get('Content-Type') || '').includes('application/json')) {
                    const cible = new URL((await reponse.json()).redirect, location.href);
                    if (cible.origin !== location.origin) {
                        throw new Error('redirection refusée');
                    }
                    location.href = cible.href; // le serveur a répondu : on suit sa redirection (le message flash s'affichera)
                    return;
                }
                // D2 : réponse qui n'est pas une redirection (403, 404, 500) : la page est remplacée par celle du serveur
                const html = await reponse.text();
                document.open();
                document.write(html);
                document.close();
            } catch (_) {
                reactiver(form);
                afficherEchec(form, relancer);
            } finally {
                clearTimeout(minuteur);
            }
        }

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            envoyer(e.submitter);
        });
    }

    // Formulaires exclus du fetch (data-sans-fetch) : envoi normal, avec la protection contre le double clic
    function protegerDoubleClic(form) {
        form.addEventListener('submit', (e) => {
            if (form.dataset.envoiEnCours) {
                e.preventDefault();
                return;
            }
            form.dataset.envoiEnCours = '1';
            const submitter = e.submitter;
            // Désactiver après la sérialisation du formulaire pour conserver name/value du bouton cliqué
            setTimeout(() => bloquer(form, submitter), 0);
        });
    }

    document.querySelectorAll('form[method="post" i]').forEach((form) => {
        if (form.hasAttribute('data-sans-fetch')) {
            protegerDoubleClic(form);
        } else {
            envoyerParFetch(form);
        }
    });

    // Réactiver les boutons si l'utilisateur revient via le bouton Retour du navigateur (bfcache)
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        document.querySelectorAll('form[method="post" i]').forEach(reactiver);
    });
});
