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
- [ ] Les clients : liste, détail, création, modification et suppression avec confirmation
- [ ] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [ ] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | À faire | … |
| 2 | Commandes et lignes de commande | À faire | … |
| 3 | Tri, recherche et filtres | À faire | … |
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
| Tables `Category` et `Product` ajoutées au schéma | [ ] | … | … |
| Liste des produits avec leur catégorie | [ ] | … | … |
| Détail d'un produit | [ ] | … | … |
| Création et modification d'un produit (prix, stock, catégorie) | [ ] | … | … |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [ ] | … | … |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

…

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [ ] | … | … |
| Création d'une commande avec plusieurs lignes | [ ] | … | … |
| Prix unitaire copié dans la ligne (`unit_price`) | [ ] | … | … |
| Total de la commande recalculé à chaque modification des lignes | [ ] | … | … |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ ] | … | … |
| Liste et détail d'une commande avec le client et les lignes | [ ] | … | … |
| Un utilisateur ne modifie que ses propres commandes | [ ] | … | … |
| Annulation d'une commande par le gestionnaire | [ ] | … | … |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

…

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

…

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [ ] | … | … |
| Recherche textuelle avec délai de déclenchement | [ ] | … | … |
| Filtres (statut, date, catégorie) | [ ] | … | … |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [ ] | … | … |
| Message clair quand aucun résultat ne correspond | [ ] | … | … |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

…

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [ ] Message d'erreur affiché près du champ concerné
- [ ] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [ ] Validation côté serveur au moins aussi stricte que côté client
- [ ] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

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
- **Suppression définitive (admin uniquement)** : détachement (`SET NULL`) pour les produits d'une catégorie (`Ev_products.idCategory = NULL`) et pour les lignes de commande (`OrderLine.idProduct = NULL` via `ON DELETE SET NULL`), et suppression en cascade transactionnelle pour les produits/jetons/commandes d'un client supprimé définitivement (et suppression de l'image produit sur disque).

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
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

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
