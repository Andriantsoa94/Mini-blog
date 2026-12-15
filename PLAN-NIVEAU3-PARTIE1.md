# Plan niveau 3, partie 1 : deux pistes en parallèle

Durées estimées (tests rapides inclus). Cocher `[x]` au fur et à mesure, dans le même commit que la tâche.
Décisions de conception : `docs/niveau3-decisions.md`.

| Piste | Branche | Contenu | Durée |
|---|---|---|---|
| **A** | `feat/compte-securite` | Mot de passe oublié, vérification de l'e-mail | ≈ 5 h 45 |
| **B** | `feat/tracabilite` | Historique des statuts, journal, mailer, tests | ≈ 5 h 15 |

Durée en parallèle : ≈ 7 h 15 (phase 0 : 30 min, pistes : 5 h 45, phase finale : 1 h).

---

## Phase 0, ensemble (≈ 30 min)

- [x] Décisions de conception (`docs/niveau3-decisions.md`)
- [x] Plan partagé (ce fichier)
- [ ] Appliquer le patch sur `dev`, pousser, puis chacun crée sa branche depuis `dev`

```bash
git switch dev && git am 0001-phase-0-niveau3-decisions-et-plan.patch && git push
git switch -c feat/compte-securite   # membre A
git switch -c feat/tracabilite       # membre B
```

---

## Piste A : mot de passe oublié, puis vérification e-mail

| Fait | ID | Tâche | Durée | Dépend de |
|---|---|---|---|---|
| [x] | A1 | Table `password_reset` (hash, `expires_at`, `used_at`) dans `schema.sql` + modèle | 35 min | |
| [x] | A2 | Page de demande + vue + norme FormGuard, message identique si le compte existe ou non | 30 min | A1 |
| [x] | A3 | Limite de demandes par adresse et par période (modèle : `tentative_connexion`) | 20 min | A2 |
| [x] | A4 | Page du nouveau mot de passe, jeton à usage unique, révocation des `auth_tokens` | 50 min | A1 |
| [x] | A5 | Brancher le `Mailer` de B1 (lien dans le log), lien « mot de passe oublié » sur `/login` | 20 min | **B1**, A2 |
| [x] | A6 | `email_verified_at` + table des jetons de vérification. **À pousser en premier** : B10 en dépend | 15 min | |
| [x] | A7 | E-mail obligatoire et unique à l'inscription (`register`, FormGuard) | 25 min | |
| [x] | A8 | Envoi du lien à l'inscription + route `/verifier-email/@token` | 40 min | **B1**, A6, A7 |
| [x] | A9 | Renvoi du lien de vérification (avec limite) | 20 min | A8 |
| [x] | A10 | Changement d'adresse : `pending_email` + jeton, ancienne adresse conservée (`ProfilController`) | 40 min | A8 |
| [x] | A11 | Compte de démonstration non vérifié (`carol`) dans `seed.sql` et le README | 5 min | A6 |
| [x] | A12 | Tests étapes 1 et 2 : jeton expiré, jeton déjà utilisé, adresse inconnue, demandes rapprochées, Mailer (A5), vérification (A8), renvoi (A9), changement d'adresse (A10) (`tests/verifier-reinitialisation.php`) | 45 min | A1 à A10 |

Ordre conseillé : A6, A1, A2, A3, A4, A7, puis A5 et A8 dès que B1 est poussé, A9, A10, A11, A12.

---

## Piste B : mailer, historique des statuts, journal

| Fait | ID | Tâche | Durée | Dépend de |
|---|---|---|---|---|
| [x] | B1 | Classe `Mailer` simulée, écrit dans `app/log/mails.log`. **À pousser en premier** : A5 et A8 en dépendent | 30 min | |
| [x] | B2 | Table `order_status_history` + insertion dans `changerStatut()` en transaction | 30 min | |
| [x] | B3 | Transitions dans `OrderModel::TRANSITIONS`, contrôle serveur, tableau à rédiger | 25 min | |
| [x] | B4 | Affichage chronologique dans `commande.twig` + historique dans `seed.sql` | 30 min | B2 |
| [x] | B5 | Étendre `Journal` : `connexion_echouee`, `changement_role`, `cible_id` nullable | 20 min | |
| [x] | B6 | Journaliser les connexions échouées dans `LoginController` | 15 min | B5 |
| [x] | B7 | Changement de rôle : `POST /admin/utilisateurs/@id/role` (garde-fou « dernier admin ») + journal | 45 min | B5 |
| [x] | B8 | Filtres utilisateur et date sur `/admin/journal`, pagination qui les conserve | 35 min | |
| [x] | B9 | Vérifier qu'aucun secret n'est journalisé + tableau « action / raison » | 15 min | B6, B7 |
| [x] | B10 | `VerifiedMiddleware` : accès limité avant vérification | 30 min | **A6** |
| [x] | B11 | Tests : journal en non-admin (403), changement de statut interdit | 30 min | B3, B8 |

Ordre conseillé : B1, B2, B3, B4, B5, B6, B7, B8, B9, B10 dès que A6 est poussé, B11.

---

## Points de synchronisation

1. **B1 (`Mailer`) avant A5 et A8** : A fait A1 à A4 en attendant, B le pousse dans la première demi-heure.
2. **A6 (`email_verified_at`) avant B10** : A le pousse en premier.
3. Fichiers touchés par les deux pistes : `schema.sql`, `seed.sql`, `routes.php`, `LoginController.php`. Rebaser sur `dev` après chaque tâche terminée, un bloc par table dans `schema.sql`, un groupe de routes par piste.
4. Après chaque fusion dans `dev`, relancer `php database/init.php --force` puis les audits du README (0 anomalie).

---

## Phase finale (≈ 1 h)

**À faire ensemble, ou par une seule personne qui a lu le contenu des deux pistes** (code, `schema.sql`, `routes.php`, tests). Cette personne ne peut pas se contenter de son propre travail : elle doit comprendre aussi ce que l'autre a fait, car les deux membres doivent savoir l'expliquer.

| Fait | ID | Tâche | Durée |
|---|---|---|---|
| [x] | F1 | Fusion des deux branches dans `dev`, résolution des conflits (`routes.php`, `schema.sql`, `LoginController`) | 15 min |
| [x] | F2 | `schema.sql` et `seed.sql` à jour, base recréée avec `init.php --force` | 10 min |
| [x] | F3 | README (méthode d'envoi des e-mails, comptes de démonstration) et `docs/cahier-des-charges.md` (retirer « hors périmètre ») | 10 min |
| [x] | F4 | Fichier d'avancement rempli (identité, dates, usage de l'IA, journal de séance, bilan) | 15 min |
| [x] | F5 | Répétition de la démonstration : mot de passe oublié, vérification e-mail, journal | 10 min |
