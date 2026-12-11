# Niveau 3, partie 1 : décisions de conception (phase 0)

> Décisions prises ensemble avant de se séparer en deux pistes.
> Si l'une d'elles change, modifier **ce fichier** dans le même commit que le code, pour que l'autre membre le voie.

## Décisions

| Sujet | Décision | Raison |
|---|---|---|
| Durée du jeton de réinitialisation | 30 minutes | Assez long pour ouvrir l'e-mail, assez court pour limiter le vol d'un lien |
| Durée du jeton de vérification d'e-mail | 24 heures | L'utilisateur peut ouvrir son e-mail plus tard ; le lien ne donne aucun accès au compte |
| Stockage des jetons | Haché (SHA-256), le jeton en clair n'existe que dans le lien | Même choix que `auth_tokens` : une fuite de la base ne donne pas de lien utilisable |
| Génération | `bin2hex(random_bytes(32))` | Aléatoire cryptographique |
| Usage | Unique : `used_at` renseigné après emploi, refusé ensuite | Un lien intercepté ou rejoué ne sert pas deux fois |
| Message « mot de passe oublié » | Identique que le compte existe ou non | Évite de révéler quelles adresses sont inscrites |
| Limite des demandes | 3 demandes par adresse et par période de 15 minutes (compte aussi les adresses inconnues) | Évite le spam et l'énumération |
| Envoi des e-mails | Simulé : écrit dans `app/log/mails.log` via une classe `Mailer` | Pas de serveur SMTP en démonstration ; `app/log/` est déjà ignoré par git |
| E-mail à l'inscription | Obligatoire et unique | Sans adresse, ni réinitialisation ni vérification |
| Accès avant vérification | Lecture autorisée (liste, fiche produit, profil, déconnexion, renvoi du lien). Bloqués : créer ou modifier un produit, créer une commande, valider une commande | On n'agit sur le catalogue et les commandes qu'avec une adresse joignable |
| Changement d'adresse | Nouvelle adresse dans `pending_email` ; l'ancienne reste active jusqu'à la confirmation | Une faute de frappe ne doit pas verrouiller le compte |
| Comptes de démonstration | `admin`, `alice`, `bob` marqués vérifiés dans `seed.sql` | La démo ne doit pas dépendre d'un e-mail |
| Nom de la table du journal | On garde `journal` (pas `AuditLog`) | Table déjà utilisée par la corbeille ; à justifier dans le fichier d'avancement |
| Transitions de commande | `draft`→`validated` (propriétaire, total > 0), `validated`→`delivered` (admin), `draft`/`validated`→`cancelled` (admin) | Règles déjà en place dans `OrderController::statut()`, à centraliser |

## Conventions de travail

- Branches : `feat/compte-securite` (piste A), `feat/tracabilite` (piste B), toutes deux créées depuis `dev`.
- Un commit par tâche du plan, préfixé de son identifiant : `A4: page du nouveau mot de passe`.
- Rebaser sur `dev` après chaque tâche terminée ; ne fusionner dans `dev` que des tâches testées.
- `schema.sql` : une table ou colonne par bloc séparé, pour limiter les conflits.
- `routes.php` : ajouter ses routes dans un groupe à soi (commentaire `// piste A` ou `// piste B`).

## Transitions de commande (B3)

Définies une seule fois dans `OrderModel::TRANSITIONS` et vérifiées côté serveur par
`OrderModel::transitionAutorisee()` avant chaque changement. Toute autre transition est refusée
(message « Changement de statut impossible. »).

| Statut actuel | Nouveau statut | Qui peut le faire | Condition |
|---|---|---|---|
| `draft` | `validated` | Propriétaire de la commande | Total > 0 |
| `draft` | `cancelled` | Administrateur | — |
| `validated` | `delivered` | Administrateur | — |
| `validated` | `cancelled` | Administrateur | — |
| `delivered`, `cancelled` | — | Personne | Statuts finaux |
