# Plan d'action : fin de la partie 1 et partie 2 du niveau 3

Chaque tâche a **un seul responsable** : aucune tâche « ensemble ». **A** = vous (piste A), **B** = votre binôme (piste B). Cocher `[x]` dans le même commit que la tâche. Durées estimées, tests rapides inclus.

| Membre | Partie 1 (reste) | Partie 2 | Total |
|---|---|---|---|
| **A** | ≈ 2 h 00 | ≈ 6 h 05 | **≈ 8 h 05** |
| **B** | ≈ 1 h 25 | ≈ 6 h 40 | **≈ 8 h 05** |

> Le reste de la piste B (R5) est une estimation : retranchez ce qui est déjà fait. S'il reste plus de travail que prévu, B passe Q1 et Q2 à A pour rééquilibrer.

## Conventions

- Branches : `feat/finition-p1` (R, A et B, une branche chacun), puis `feat/alertes-horsligne` (A) et `feat/preferences-corbeille` (B), toutes depuis `dev`.
- Un commit par tâche, préfixé de son identifiant (`L3 : requêtes des alertes`), un commit = un patch.
- `schema.sql` : un bloc par table. `routes.php` : un groupe par membre (`// partie 2 : A`, `// partie 2 : B`).
- Après chaque fusion dans `dev` : `php database/init.php --force`, puis les audits du README (0 anomalie).

## Méthode de test et usage de l'IA

- **Tests d'API et de logique (serveur) :** l'IA a servi à fluidifier l'écriture et l'enchaînement des tests (`tests/verifier-doublon.php`, `scripts/dashboard-check.php`, `scripts/preuve-doublon.sh`, test jsdom du JavaScript). Chaque test a été relu, lancé, puis vérifié en le faisant échouer exprès (par exemple `<=` changé en `<` dans `ProductModel`).
- **Tout ce qui est visuel est testé à la main**, dans le navigateur, sur ordinateur et sur téléphone : cartes d'alerte du tableau de bord, pastille de filtre actif, message de perte de connexion, message d'échec d'envoi avec « Réessayer ». Un test automatique ne dit pas si un écran est lisible ou cohérent avec le reste du site.
- **Critères d'une alerte réussie :** (1) cohérente avec le site : mêmes cartes, mêmes couleurs, même liseré et même pastille que les notifications, aucune teinte nouvelle ; (2) ergonomique : une information par carte, texte lisible, couleur jamais seule porteuse du sens (icône + texte), message qui ne cache pas un bouton sans pouvoir être fermé.
- Cette méthode est à reprendre telle quelle dans « Usage de l'IA » de `Avancement…partie2.md` (J3a et J3b).

---

## 1. Reste à faire maintenant (partie 1)

### A : à faire seul

| Fait | ID | Tâche | Durée | Dépend de |
|---|---|---|---|---|
| [x] | R1 | Fin d'A12 : tests de `Mailer` (A5), vérification (A8), limite de renvoi (A9), changement d'adresse (A10) dans `tests/verifier-reinitialisation.php` ; cocher A12 ; patch 0022 | 40 min | |
| [x] | R2 | Relire le code de B (`schema.sql`, `routes.php`, `LoginController`, `tests/verifier-tracabilite.php`) pour pouvoir fusionner et l'expliquer | 30 min | R5 |
| [x] | R3 | F1 : fusionner `feat/compte-securite` et `feat/tracabilite` dans `dev`, résoudre les conflits | 15 min | R1, R2 |
| [x] | R4 | F2 : `schema.sql` et `seed.sql` à jour, `init.php --force`, 5 audits à 0 | 10 min | R3 |
| [x] | R7a | F4 : remplir `Avancement…partie1.md` pour les étapes 1, 2, 5 (tests A), usage de l'IA et ses lignes de journal | 15 min | R4 |
| [x] | R8a | F5 : répéter la démonstration « mot de passe oublié » et « vérification e-mail » | 10 min | R4 |

### B : à faire seul

| Fait | ID | Tâche | Durée | Dépend de |
|---|---|---|---|---|
| [x] | R5 | Terminer et vérifier la piste B : historique des statuts (B2, B4), journal (B5 à B9 : connexions échouées, changements de rôle, filtres utilisateur et date, aucun secret, tableau « action / raison »), tests B11 | ≈ 1 h | |
| [x] | R6 | F3 : README (méthode d'envoi des e-mails, comptes de démonstration) et `docs/cahier-des-charges.md` (retirer « hors périmètre ») | 10 min | R4 |
| [x] | R7b | F4 : remplir `Avancement…partie1.md` pour les étapes 3, 4, 5 (tests B), usage de l'IA et ses lignes de journal | 15 min | R4 |
| [x] | R8b | F5 : répéter la démonstration « journal » et « historique des statuts » | 10 min | R4 |

Les deux chacun de leur côté : cocher l'étape 6 (jalon) du fichier d'avancement une fois R4 fait, et recopier l'adresse du dernier commit.

---

## 2. Partie 2 : grandes tâches par fonctionnalité

| Grande tâche | Responsable | Durée |
|---|---|---|
| 1. Corbeille et restauration (reste à vérifier) | B | ≈ 45 min |
| 2. Alertes du tableau de bord | **A** | ≈ 2 h 30 |
| 3. Préférences de l'utilisateur (langue, notifications) | B | ≈ 3 h 25 |
| 4. Perte de connexion | **A** | ≈ 2 h 40 |
| 5. Contrôle qualité final | B (Q1 à Q4), A (Q5a) | ≈ 1 h 25 + 15 min |
| 6. Jalon final et démonstration | A et B, chacun ses fonctions | ≈ 1 h + 30 min (note) |

### Tâche 1 : corbeille et restauration (B)

La corbeille existe depuis le niveau 2 (`/admin/corbeille`, restauration, suppression définitive réservée à l'administrateur, journal). Il reste à la prouver.

| Fait | ID | Tâche | Durée | Dépend de |
|---|---|---|---|---|
| [x] | C1 | `tests/verifier-corbeille.php` : 403 pour un non-admin, restauration d'un client qui retrouve ses liens, suppression définitive refusée si le client a des commandes, une ligne de journal par action | 30 min | |
| [x] | C2 | Trancher la question du vidage automatique (proposition : non, voir `Avancement…partie2.md`), remplir l'étape 1 du fichier d'avancement | 15 min | C1 |

### Tâche 2 : alertes du tableau de bord (A)

Le projet n'a pas de colonne `stock`. **Décision à prendre en premier (L1)** : ajouter un stock aux produits, ou remplacer l'alerte de stock bas par une autre alerte sur produit (par exemple « produit sans image ou sans catégorie »). Le plan suppose la première option avec un seuil fixe de 5 unités ; seuil par produit en bonus.

| Fait | ID | Tâche | Durée | Dépend de |
|---|---|---|---|---|
| [x] | L1 | Décision stock bas (stock + seuil fixe, ou autre alerte) et définition de « commande en retard » (par exemple `validated` depuis plus de 7 jours), notées dans `docs/niveau3-decisions.md` | 10 min | |
| [x] | L2 | Colonne `stock` dans `schema.sql`, `seed.sql`, formulaire et modèle produit, FormGuard | 40 min | L1 |
| [x] | L3 | `DashboardModel` : requêtes SQL des deux alertes (calcul côté base) | 35 min | L2 |
| [x] | L4 | `dashboard.twig` : cartes d'alerte au format des indicateurs (icône + texte, **aspect vérifié à la main**) ; liens vers la liste filtrée (`/?stock_bas=1`, `/commandes?retard=1`) et filtres correspondants | 45 min | L3 |
| [x] | L5 | Cohérence : le nombre de l'alerte égale le nombre de lignes de la liste filtrée (`scripts/dashboard-check.php`), étape 2 du fichier d'avancement (requête SQL à coller) | 20 min | L4 |

### Tâche 3 : préférences de l'utilisateur (B)

| Fait | ID | Tâche | Durée | Dépend de |
|---|---|---|---|---|
| [x] | P1 | Table `UserPreference` (`user_id`, `langue`, `notifications`) dans `schema.sql`, modèle, valeurs par défaut | 30 min | |
| [x] | P2 | Fichiers de langue `app/lang/fr.php` et `en.php`, fonction `t()` disponible dans Twig, langue lue côté serveur | 50 min | P1 |
| [x] | P4 | Page `/preferences` : langue et notifications, route, FormGuard, CSRF, accès réservé aux utilisateurs connectés | 40 min | P2 |
| [x] | P5 | Notifications désactivées : `notification.js` n'affiche plus les messages de succès (les erreurs restent) | 20 min | P4 |
| [x] | P3 | Traduire les libellés principaux (menu, connexion, listes, boutons, messages). **À faire après la fusion de L4 et H2 de A** pour éviter les conflits sur les vues | 50 min | L4, H2, P2 |
| [x] | P6 | Test : préférences retrouvées après déconnexion puis connexion depuis un autre navigateur ; étape 3 du fichier d'avancement | 15 min | P3, P4 |

### Tâche 4 : gestion de la perte de connexion (A)

| Fait | ID | Tâche | Durée | Dépend de |
|---|---|---|---|---|
| [x] | H1 | Détection en ligne ou hors ligne (`navigator.onLine`, évènements `online` et `offline`), message d'état dans le style des notifications, avec texte et icône (**aspect vérifié à la main**) | 30 min | |
| [x] | H2 | Envoi des formulaires par `fetch` avec échec réseau : message clair, saisie conservée, bouton « Réessayer » (`formulaires.js`, `form-guard.js`) | 1 h | H1 |
| [x] | H3 | Anti-doublon : jeton d'envoi à usage unique par formulaire, vérifié côté serveur ; un second envoi du même jeton ne crée rien | 50 min | H2 |
| [x] | H4 | Test : coupure du réseau dans les outils du navigateur pendant un envoi, puis réessai ; étape 4 du fichier d'avancement (méthode, résultat, explication du doublon) ; **essai manuel**, pas d'outil automatique pour le visuel | 20 min | H3 |

### Tâche 5 : contrôle qualité final

| Fait | ID | Responsable | Tâche | Durée | Dépend de |
|---|---|---|---|---|---|
| [ ] | Q1 | B | Aucun secret dans le dépôt (`grep`, `.gitignore`, `config.php` non versionné) ; droits vérifiés sur chaque route (`verifier-routes.php`), nouvelles routes incluses | 30 min | tâches 1 à 4 |
| [ ] | Q2 | B | Base recréée de zéro à partir des scripts, sans erreur, sur un clone propre | 15 min | Q1 |
| [ ] | Q3 | B | Parcours principaux relus sur téléphone et sur ordinateur | 30 min | Q2 |
| [ ] | Q4 | B | Liste des fonctions non terminées et des faiblesses connues dans le `README` et le fichier d'avancement | 20 min | Q3 |
| [x] | Q5a | A | (Optionnel) tests automatisés sur les alertes et l'anti-doublon | 15 min | L5, H4 |

### Tâche 6 : jalon final et démonstration

| Fait | ID | Responsable | Tâche | Durée | Dépend de |
|---|---|---|---|---|---|
| [x] | J1 | B | Note de recherche complète, sources incluses (`docs/note-de-recherche.md`) | 30 min | |
| [ ] | J2 | A | Fusion finale dans `dev`, `schema.sql` et `seed.sql` à jour, `README` (installation, lancement, comptes) | 20 min | Q4 |
| [ ] | J3a | A | Remplir `Avancement…partie2.md` : étapes 2 et 4, usage de l'IA, journal de séance | 15 min | J2 |
| [ ] | J3b | B | Remplir `Avancement…partie2.md` : étapes 1, 3 et 5, usage de l'IA, journal de séance | 15 min | J2 |
| [ ] | J4a | A | Répéter : mot de passe oublié, vérification e-mail, alerte de stock bas, perte de connexion | 10 min | J2 |
| [ ] | J4b | B | Répéter : statut et historique, corbeille, changement de langue, journal | 10 min | J2 |
| [ ] | J5 | A | Adresse du dernier commit dans les deux fichiers d'avancement | 5 min | J3a, J3b |

Les rubriques de bilan, la répartition du travail et les noms des membres sont à écrire par chacun dans ses propres mots.

---

## Ordre conseillé

- **A :** R1, R2 (dès que B a fini R5), R3, R4, R7a, R8a ; puis L1, L2, L3, L4, H1, H2, H3, H4, L5 ; puis Q5a, J2, J3a, J4a, J5.
- **B :** R5, R6, R7b, R8b ; puis C1, C2, P1, P2, P4, P5 ; puis P3 (après L4 et H2), P6 ; puis Q1 à Q4, J1, J3b, J4b.

## Points de synchronisation

1. **R5 avant R2 et R3** : A ne fusionne que quand la piste B est terminée.
2. **L4 et H2 avant P3** : A pousse ses changements de vues d'abord, B traduit ensuite. Entre-temps, A écrit ses textes en français ; B les ajoute aux fichiers de langue en P3.
3. **Q1 à Q4 après les tâches 1 à 4** : B fait le contrôle qualité quand tout est fusionné.
4. Fichiers touchés par les deux : `schema.sql`, `seed.sql`, `routes.php`, `base.twig`, `profil.twig`, `notification.js`. Rebaser sur `dev` après chaque tâche terminée.
