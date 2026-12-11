# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|     
| Membre 1 (user git) | Andriantsoa94 |
| ETU 1 (numéro étudiant du membre 1) | 4320|
| Membre 2 (user git) | … |
| ETU 2 (numéro étudiant du membre 2) | … |
| Contexte choisi (gargote, papeterie, autre) | Mini-blog |
| Nom du projet | E-Varotra |
| Adresse du dépôt Git | … |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** une base existante garde l'ancien schéma tant qu'on ne lance pas `php database/init.php --force` (SQLite ne modifie pas une clé étrangère en place). Le profil de validation du nom à l'inscription est détaillé dans le cahier des charges (2.3).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 11/12/2026 |
| 2 | Commandes et lignes de commande | Terminé | 11/12/2026 |
| 3 | Tri, recherche et filtres | Terminé | 11/12/2026 |
| 4 | Formulaires complets | Terminé | 08/12/2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 08/12/2026 |
| 6 | Tableau de bord | Terminé | 08/12/2026 |
| 7 | Profil et paramètres | Terminé | 08/12/2026 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 08/12/2026 |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Liste des produits avec leur catégorie | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Détail d'un produit | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire (ici : membre pour ses produits, administrateur pour tout) | [x] | 11/12/2026 | ETU 1 et ETU 2 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

- **Clés étrangères** : `Ev_products.idCategory → category` (une catégorie supprimée définitivement détache ses produits : `NULL`) et `Ev_products.idUser → user`. `PRAGMA foreign_keys = ON` est activé à la connexion.
- **Contraintes** : `CHECK (price > 0)` en base, doublée par la validation serveur (prix entier ≥ 1). Pas de colonne `stock` : E-Varotra est une vitrine, il n'y a pas de gestion de stock (voir cahier des charges).
- **Rôles** : deux rôles (admin, client) au lieu d'un « gestionnaire » ; justification dans `docs/pieges-evites.md`.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Création d'une commande avec plusieurs lignes | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Annulation d'une commande par le gestionnaire (administrateur) | [x] | 11/12/2026 | ETU 1 et ETU 2 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total d'une commande est recalculé en SQL après chaque ajout, modification ou retrait de ligne : `SUM(quantity * unit_price)` des lignes de cette commande, jamais saisi à la main.
Le prix unitaire est copié dans `OrderLine.unit_price` au moment de l'ajout : si le prix du produit change ou si le produit est supprimé (`idProduct` passe à `NULL`), les anciennes commandes gardent leur montant d'origine.
Le total reste donc cohérent avec l'historique et le tableau de bord donne les mêmes chiffres que la liste (`php scripts/dashboard-check.php`).

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

On se connecte en `bob` puis on ouvre `/commandes/{id}` d'une commande d'`alice` : la réponse est un `403` (« Cette commande ne vous appartient pas »). Une commande inexistante donne un `404`. Le même test en tant qu'`admin` donne `200`.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Recherche textuelle avec délai de déclenchement | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Filtres (statut, date, catégorie) | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 11/12/2026 | ETU 1 et ETU 2 |
| Message clair quand aucun résultat ne correspond | [x] | 11/12/2026 | ETU 1 et ETU 2 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire `id="filtres"` envoie ses champs en GET (`q`, `tri`, `ordre`, `statut`, `page`). Le contrôleur les nettoie dans `criteres()`, puis le modèle les passe à `rechercher()` : le tri vient d'une liste blanche (`TRIS`), le texte est lié en paramètre avec les jokers `LIKE` échappés, et `LIMIT`/`OFFSET` ne ramène qu'une page.
`Liste::url()` reconstruit les liens de tri et de pagination à partir de ces mêmes critères, donc tout reste dans l'adresse. Filtres disponibles : statut (commandes), catégorie et prix (produits) ; il n'y a pas de filtre par date sur les listes, la période ne se choisit que sur le tableau de bord.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** `php tests/verifier-listes.php 50000` : 50 000 produits, 50 000 commandes et 5 000 clients dans une base temporaire. Une page de produits ou de commandes s'obtient en 2 à 15 ms, une page de clients (avec comptage des produits et des commandes) en environ 125 ms. Les totaux et les comptages sont vérifiés par le script.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

<!-- @form-guard:doc-start -->
| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Connexion (`login.twig`) | `nom` (obligatoire) ; `pwd` (obligatoire) | « Le nom est obligatoire. » / « Le mot de passe est obligatoire. » |
| Inscription (`register.twig`) | `nom` (obligatoire, max 50 car., unique en base) ; `pwd` (obligatoire, min 8 car.) | « Le nom est obligatoire. » / « Le nom ne doit pas dépasser 50 caractères. » / « Le mot de passe est obligatoire. » / « Le mot de passe doit contenir au moins 8 caractères. » |
| Produit (`produit_form.twig`) | `name` (obligatoire, max 255 car.) ; `price` (obligatoire, >= 1, entier) ; `idCategory` (optionnel) ; `image` (obligatoire à la création) | « Le nom du produit est obligatoire. » / « Le nom ne doit pas dépasser 255 caractères. » / « Le prix est obligatoire. » / « Le prix doit être un nombre valide. » / « Le prix doit être supérieur ou égal à 1. » / « L'image est obligatoire à la création. » |
| Catégorie (`categorie_form.twig`) | `nom` (obligatoire, max 50 car., unique en base) | « Le nom de la catégorie est obligatoire. » / « Le nom ne doit pas dépasser 50 caractères. » |
| Client (`client_form.twig`) | `nom` (obligatoire, unique en base) ; `pwd` (obligatoire à la création) | « Le nom du client est obligatoire. » / « Le mot de passe est obligatoire à la création. » |
| Profil (`profil.twig`) | `nom` (obligatoire, max 200 car., unique en base) ; `email` (max 200 car.) ; `ancien_pwd` (optionnel) ; `nouveau_pwd` (min 8 car.) | « Le nom est obligatoire. » / « Le nom ne doit pas dépasser 200 caractères. » / « L'adresse e-mail est invalide. » / « L'e-mail ne doit pas dépasser 200 caractères. » / « Le nouveau mot de passe doit contenir au moins 8 caractères. » |
<!-- @form-guard:doc-end -->

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

- **Suppression logique (normale)** : aucun lien n'est détruit (`deleted_at` horodaté sur `Ev_products`, `category`, `user`, `"Order"`). Les listes et recherches filtrent `deleted_at IS NULL`, tandis que les lignes de commande (`OrderLine`) conservent leur historique (`unit_price`) et les jetons d'un client supprimé sont révoqués (`auth_tokens.revoked_at`). Ainsi, une restauration depuis `/admin/corbeille` retrouve l'élément intact avec ses liens.
- **Suppression définitive (admin uniquement)** : détachement (`SET NULL`) pour les produits d'une catégorie (`Ev_products.idCategory = NULL`) et pour les lignes de commande (`OrderLine.idProduct = NULL`). Un client qui a des commandes (même à la corbeille) **ne peut pas** être supprimé définitivement : `Order.idUser` est en `ON DELETE RESTRICT` et `ClientModel::supprimerDefinitivement()` refuse avant d'effacer quoi que ce soit, avec un message clair. Un client sans commande est supprimé avec ses produits et ses jetons, dans une transaction. On garde ainsi la trace de toutes les ventes.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 08/12/2026 | ETU 2 |
| Chiffre d'affaires | [x] | 08/12/2026 | ETU 2 |
| Commandes en attente | [x] | 08/12/2026 | ETU 2 |
| Choix de la période | [x] | 08/12/2026 | ETU 2 |
| Graphique d'évolution adapté à la donnée | [x] | 08/12/2026 | ETU 2 |
| Totaux identiques à ceux des listes | [x] | 08/12/2026 | ETU 2 |

**Type de graphique choisi et justification :** Histogramme en barres chronologique (SVG natif sans dépendance externe) affichant le chiffre d'affaires et le nombre de commandes par jour, adapté à une série temporelle (contrairement à un camembert).

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT
    COALESCE(SUM(CASE WHEN created_at >= :debut_jour THEN 1 ELSE 0 END), 0) AS commandes_jour,
    COALESCE(SUM(CASE WHEN created_at >= :debut AND status IN ('validated', 'delivered') THEN total ELSE 0 END), 0) AS ca,
    COALESCE(SUM(CASE WHEN created_at >= :debut AND status IN ('draft', 'validated') THEN 1 ELSE 0 END), 0) AS en_attente,
    COALESCE(SUM(CASE WHEN created_at >= :debut THEN 1 ELSE 0 END), 0) AS total_commandes
FROM "Order"
WHERE deleted_at IS NULL;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Envoi d'une requête POST vers `/profil` avec `role=admin` ou `idType=1` bloqué explicitement en `403` dans `ProfilController::index()` ; de plus `FormGuard::valider('profil_form')` n'accepte que la liste blanche (`nom`, `email`, `ancien_pwd`, `nouveau_pwd`) et `ProfilModel::updateProfil()` n'inclut jamais `idType`. Vérifié par test automatisé SQLite : le rôle en base reste `client`.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Liste produits avec filtres/tri conservés en GET (`/`), détail produit (`/produit/@id`), formulaires en PRG (`/profil`, `/produits/nouveau`, `/admin/categories/*`, `/admin/clients/*`) et tableau de bord (`/admin/tableau-de-bord?periode=...`) — `pageshow` réactive les boutons si retour via bfcache. Vérifié automatiquement par `php scripts/ui-guard.php` (`0` anomalie).

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 4 (formulaires) | Claude | Jeton CSRF dans les formulaires POST et sur les groupes de routes (patchs 1 et 2) | `verifier-routes` à 0 (aucun POST sans CSRF) | `/logout` passé en POST |
| 3 (listes) | Claude | Pagination, tri et recherche sur les commandes (patch 3) | Test avec beaucoup de lignes (`verifier-listes.php`), page inexistante | — |
| 3 (listes) | Claude | Même chose pour les clients, commandes sur la fiche client (patch 4) | Tri par produits et par commandes, comptages vérifiés par `verifier-listes.php` | `COUNT(DISTINCT …)` pour éviter de multiplier les lignes |
| 5 (suppression) | Claude | Empêcher la perte des commandes à la suppression définitive d'un client ; justifier les rôles et l'absence de `Customer` (patch 5) | Suppression refusée avec commande, acceptée sans commande, `soft-delete-guard` à 0 | Choix : refuser plutôt que détacher les commandes |
| 10 (jalon) | Claude | Mise à jour de ce suivi, du README et test de volume (patch 6) | Relecture de chaque case contre le code, `verifier-listes.php` exécuté | Cases non vérifiables laissées vides |

Chaque membre doit pouvoir expliquer ces six patchs.

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 (matin) | ≈ 1 h | ETU 1 : passage des vues en Twig, contrainte `CHECK (price > 0)`, correction de la suppression d'un produit, catégories de produits | Commandes et lignes de commande | Conflits de fusion sur `README.md`, `routes.php` et `header.php` lors du passage à Twig |
| 08/12/2026 (après-midi) | ≈ 30 min | ETU 2 : configuration du débogage (`launch.json`). ETU 1 : tables `Order` et `OrderLine`, modèle et gestion des commandes | Formulaires, suppression logique, tableau de bord, profil, navigation | — |
| 08/12/2026 (soir) | ≈ 2 h 15 | ETU 1 : fil d'Ariane, logo, couleur du bouton principal, nettoyage des anciennes vues `.php` et de la page 500. ETU 2 : étapes 4 à 8 (validation serveur et jetons anti-double envoi, suppression logique et corbeille, tableau de bord avec graphique SVG, profil avec blocage du rôle, navigation et états vides, scripts `form-guard` et `ui-guard`) | Protection CSRF sur toutes les routes, pagination des commandes, liste des clients | Colonnes `cree_le` absentes du `schema.sql` alors que des index les utilisaient (corrigé) ; fusions entre `dev` et `main` |
| 09/12/2026 | ≈ 30 min | ETU 2 : champ CSRF dans tous les formulaires `POST`, `CsrfMiddleware` sur les groupes de routes, déconnexion en `POST`, pagination, tri et recherche des commandes | Liste et fiche des clients | — |
| 10/12/2026 | ≈ 2 h | ETU 1 : tri par défaut configurable, liste des clients paginée avec tri et recherche, dernières commandes et montant validé sur la fiche client, refus de suppression définitive d'un client ayant des commandes, documentation des droits et des rôles, bouton d'envoi désactivé pendant la soumission | Mettre le suivi et le `README` à jour, test de volume | — |
| 11/12/2026 (nuit) | ≈ 30 min | ETU 2 : suivi et `README` alignés sur l'état réel, test de volume, journal des suppressions (qui supprime, restaure ou efface définitivement) | Note de recherche, préparation du niveau 3 | — |
| 11/12/2026 (matin) | ≈ 1 h | ETU 2 : décisions de conception et plan du niveau 3. ETU 1 : note de recherche avec sources (`docs/note-de-recherche.md`) | Test du parcours « prendre une commande » par une personne extérieure, maquettes et charte dans le dépôt, scénario de démonstration | — |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
