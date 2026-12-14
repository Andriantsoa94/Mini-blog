# Cahier des charges — E-Varotra, vitrine de produits

> Projet FlightPHP · ITUniversity · Binôme : ETU 4320 (Andriantsoa94), ETU 4085
> Référence : *Les besoins fondamentaux d'une application* (R. Rabenanahary) — 10 besoins,
> chacun présenté en trois temps : éléments typiques, application au projet, pièges à éviter.
> Suivi de l'avancement : `Flightphp-Avancement-20260712.md` (étape 4).

**Légende :** `[x]` fait · `[ ]` à faire (ou partiel, précisé entre parenthèses)

---

## 1. Présentation du projet

### 1.1 Contexte
E-Varotra (« varotra » signifie *commerce* en malgache) est une **vitrine de produits en ligne**.
Des membres inscrits, les **vendeurs**, publient des fiches produits : un nom, une image et un
prix en ariary (Ar). Les visiteurs parcourent le catalogue (recherche, filtre de prix, tri,
pages) et consultent les fiches. Un administrateur gère l'ensemble du catalogue.

Il n'y a **pas de paiement en ligne** : les commandes (niveau 2) sont enregistrées puis suivies par statut.

> Le dépôt s'appelle `Mini-blog` parce que c'était l'intitulé du sujet de départ.
> L'application est une vitrine de produits : ce document parle donc de **produits** et de
> **vendeurs**, jamais de « billets ».

**Vocabulaire**

| Terme | Sens | Dans le code |
|---|---|---|
| Produit | Fiche : nom, image, prix | Table `Ev_products`, `ProductModel`, routes `/produit…` |
| Vendeur | Membre qui a ajouté le produit, affiché « Vendu par » | `Ev_products.idUser` |
| Produit de la boutique | Produit sans vendeur, que seul l'administrateur peut modifier | `idUser = NULL` (les 10 produits de `base.sql`) |

### 1.2 Objectifs
1. Ajouter, consulter, modifier et supprimer des produits en toute sécurité : chaque vendeur
   ne touche qu'à ses propres produits.
2. Trouver un produit facilement : recherche par nom, filtre de prix, tri, pagination.
3. Mettre en œuvre les 10 besoins fondamentaux d'une application web.
4. Appliquer de bonnes pratiques : MVC, validation côté serveur, contrôle des droits
   sur chaque route, mots de passe hachés.

### 1.3 Contraintes techniques
| Élément | Choix |
|---|---|
| Langage | PHP 8.3 |
| Framework | FlightPHP v3 (squelette « robust ») |
| Base de données | SQLite via PDO (`app/database.sqlite`, non versionnée) |
| Dépendances | Composer (`vendor/` ignoré par git) |
| Organisation | `app/controllers`, `app/models`, `app/views`, `app/middlewares`, `app/utils` |
| Secrets | `app/config/config.php` ou variables d'environnement, jamais dans git |
| Lancement | `php database/init.php`, `php database/seed.php`, `composer start` |

### 1.4 Acteurs et rôles
Deux rôles seulement (piège « trop de rôles à maintenir ») + le visiteur anonyme.

| Acteur | Description |
|---|---|
| Visiteur | Non connecté. Parcourt le catalogue et consulte les fiches produits. |
| Membre / vendeur (`client`, id 2) | Inscrit. Ajoute des produits, modifie et supprime **les siens**. |
| Administrateur (`admin`, id 1) | Gère **tous** les produits, y compris ceux de la boutique, et voit la liste des utilisateurs. Pour l'instant, on donne le rôle admin avec le script `database/promouvoir-admin.php`. |

### 1.5 Périmètre ajouté depuis la première version
Les points d'abord écartés ont été repris aux niveaux 2 et 3 :
- Commandes et lignes de commande (niveau 2) ; le paiement en ligne reste exclu.
- Envoi d'images par l'utilisateur (`app/utils/ImageUpload.php`).
- E-mail (niveau 3, partie 1) : mot de passe oublié, vérification de l'adresse, changement d'adresse confirmé. L'envoi est **simulé** : la classe `app/utils/Mailer.php` écrit chaque message dans `app/log/mails.log`.
- Langue et notifications (niveau 3, partie 2) : préférences de l'utilisateur, voir besoin 9.

---

## 2. Modèle de données

### 2.1 Tables existantes (`database/base.sql`)

| Table | Champs | Contraintes | Suppression |
|---|---|---|---|
| `role` | `id`, `libelle` | Ids fixes (1 admin, 2 client), identiques à `Role.php` | Aucune |
| `user` | `id`, `idType`→`role`, `nom` (≤ 200), `pwd` | `pwd` = hash | Aucune |
| `Ev_products` | `id`, `name` (≤ 255), `price`, `image`, `idUser`→`user` (NULL = boutique) | Prix > 0, image dans la liste blanche | Physique (définitive) |
| `tentative_connexion` | `id`, `nom`, `ip`, `date_tentative` | Pas de clé étrangère (les noms inexistants sont aussi comptés) | Effacées après une connexion réussie |

### 2.2 Évolutions prévues

| Évolution | Pour quel besoin |
|---|---|
| `Ev_products.cree_le`, `Ev_products.modifie_le` | Historique sur la fiche (5), tableau de bord (8) |
| `Ev_products.supprime_le` | Suppression logique et corbeille (7) |
| `user.cree_le` | Profil (9), « nouveaux membres » du tableau de bord (8) |
| Contrainte `UNIQUE` sur `user.nom` | Authentification (1) |
| `Ev_products.description` *(optionnel)* | Détail (5), recherche dans le texte (4) |
| Table `commentaire` (`id`, `idProduit`, `idUser`, `texte`, `cree_le`) *(optionnel)* | Détail (5) |

### 2.3 Points d'attention
- `PRAGMA foreign_keys = ON` doit être activé **à chaque connexion PDO**. Pour l'instant, il
  ne l'est que dans `base.sql` et `seed.php`, pas dans `app/config/services.php`.
- **L'inscription ne valide plus rien** (`LoginController::register()`) : un nom vide, un mot de
  passe trop court ou un nom déjà pris sont acceptés. Deux comptes peuvent donc avoir le
  même nom, et la connexion devient ambiguë. Il faut remettre la validation côté serveur et
  ajouter la contrainte `UNIQUE`.

---

## 3. Les 10 besoins fondamentaux appliqués à E-Varotra

### Besoin 1 — Authentification
*« Toute application commence par savoir qui est devant l'écran. »*

- [ ] **Inscription** — `/register` : nom, mot de passe, rôle imposé à `client` ✔ ; validation du nom et du mot de passe et refus d'un nom déjà pris à remettre (voir 2.3) *(partiel)*
- [x] **Connexion / déconnexion** — `/login`, `/logout`
- [x] **Mot de passe oublié** — `/mot-de-passe-oublie` : lien à usage unique valable 30 min, jeton haché, message identique que le compte existe ou non, 3 demandes par adresse et par 15 min
- [x] **Session ou jeton (JWT)** — session PHP de 30 min, cookie `HttpOnly` + `SameSite=Lax`, régénérée à la connexion
- [x] **Vérification de l'e-mail** — e-mail obligatoire et unique à l'inscription, lien `/verifier-email/{jeton}` valable 24 h, renvoi limité, accès limité avant vérification (`VerifiedMiddleware`)

| Piège | Mesure prise |
|---|---|
| Mot de passe en clair | `password_hash()` / `password_verify()`, rehash automatique |
| Jeton sans expiration | Expiration 30 min contrôlée par `AuthMiddleware` |
| Erreur trop précise | Message unique « Nom ou mot de passe incorrect » + hash factice contre le chronométrage |
| Aucune limite de tentatives | 5 échecs (nom + IP) = blocage 15 min |
| Secret JWT dans le code | Pas de JWT ; secrets hors de git |

### Besoin 2 — Autorisation
*« Être connecté ne donne pas tous les droits. »*

- [x] **Rôles** — `admin`, `client` définis dans `app/utils/Role.php`
- [x] **Pages protégées** — `AuthMiddleware` (connexion), `AdminMiddleware` (`/admin/*`)
- [x] **Routes d'API protégées** — API JSON `/api/produits` (lecture publique, écriture : 401 sans session)
- [x] **Droits par action** — `Droits::peutModifierProduit()` partagé serveur / vues
- [x] **Propriété des données** — `idUser` fixé par le serveur ; 403 sur le produit d'autrui

| Piège | Mesure prise |
|---|---|
| Contrôle uniquement côté interface | Vérification dans le contrôleur et les middlewares |
| Rôle envoyé par le client | Rôle relu en base à chaque requête ; champ `role` du formulaire ignoré |
| Route d'API oubliée | Chaque route d'API passe par les mêmes middlewares (à vérifier à leur création) |
| Accès aux données d'autrui par l'id | Chargement du produit puis contrôle du propriétaire → 403 |
| Trop de rôles | Deux rôles seulement |

**Droits par rôle**

| Action | Visiteur | Membre | Administrateur |
|---|---|---|---|
| Lister les produits (recherche, tri, pages) — `/` | ✅ | ✅ | ✅ |
| Lire une fiche produit — `/produit/{id}` | ✅ | ✅ | ✅ |
| Lire l'API — `GET /api/produits`, `GET /api/produits/{id}` | ✅ | ✅ | ✅ |
| S'inscrire / se connecter — `/register`, `/login` | ✅ | — | — |
| Se déconnecter — `/logout` | — | ✅ | ✅ |
| Ajouter un produit — `/produits/nouveau`, `POST /api/produits` | ❌ → `/login` (API : 401) | ✅ (il en devient le vendeur) | ✅ |
| Voir « Mes produits » — `/mes-produits` | ❌ → `/login` | ✅ les siens | ✅ les siens |
| Modifier un produit — `/produit/{id}/modifier` | ❌ → `/login` | ✅ les siens (sinon 403) | ✅ tous |
| Supprimer un produit — `/produit/{id}/supprimer`, `DELETE /api/produits/{id}` | ❌ → `/login` (API : 401) | ✅ les siens (sinon 403) | ✅ tous |
| Voir les utilisateurs — `/admin/utilisateurs` | ❌ → `/login` | ❌ 403 | ✅ |
| Changer le rôle d'un compte | ❌ | ❌ (rôle fixé à l'inscription) | ✅ (interface à faire ; script `database/promouvoir-admin.php`) |
| Tableau de bord — `/admin` | ❌ → `/login` | ❌ 403 | ✅ |
| Lister les commandes (recherche, tri, pages) — `/commandes` | ❌ → `/login` | ✅ les siennes | ✅ toutes |
| Créer une commande, ajouter / modifier des lignes — `/commandes/nouvelle`, `/commandes/{id}` | ❌ → `/login` | ✅ ses brouillons (sinon 403) | ✅ ses brouillons |
| Valider une commande | ❌ → `/login` | ✅ ses brouillons non vides | ✅ ses brouillons non vides |
| Livrer / annuler une commande | ❌ → `/login` | ❌ | ✅ |
| Lister les clients (recherche, tri, pages) — `/admin/clients` | ❌ → `/login` | ❌ 403 | ✅ |
| Voir la fiche d'un client (produits, 5 dernières commandes) — `/admin/clients/{id}` | ❌ → `/login` | ❌ 403 | ✅ |
| Ajouter / modifier / supprimer un client | ❌ → `/login` | ❌ 403 | ✅ (corbeille) |
| Supprimer définitivement un client | ❌ | ❌ | ✅ seulement s'il n'a aucune commande |

### Besoin 3 — Navigation
*« L'utilisateur doit toujours savoir où il est et comment repartir. »*

- [x] **Menu principal** — `partials/header.php`, adapté au rôle (Mes produits, Ajouter un produit, Utilisateurs, Déconnexion)
- [x] **Routes (une adresse par écran)** — `/`, `/produit/{id}`, `/produits/nouveau`, `/produit/{id}/modifier`, `/mes-produits`, `/admin/utilisateurs`
- [x] **Fil d'Ariane** — « Accueil › Produit › Modifier » sur les pages internes
- [x] **Page d'accueil** — liste des derniers produits
- [x] **Page 404** — `views/404.php` pour toute adresse inconnue

| Piège | Mesure prévue |
|---|---|
| Même menu pour tous les rôles | Menu adapté au rôle : « Ajouter un produit », « Mes produits » (membre), « Utilisateurs » (admin) ✅ |
| Aucun retour arrière | Lien « Retour à la liste » sur le détail, « Annuler » sur les formulaires ✅ |
| Liens morts | Tous les liens du menu pointent vers des routes existantes ; images `1.jpg` à `3.jpg` présentes ✅ |
| État perdu au rafraîchissement | Recherche, tri et page dans l'URL (`?q=&tri=&page=`) |
| Trop de niveaux | Deux clics maximum depuis l'accueil |

### Besoin 4 — Liste
*« Une liste inutilisable rend l'application inutilisable. »*

- [x] **Tableau ou cartes** — cartes (image, nom, vendeur, prix)
- [x] **Tri par colonne** — date (défaut : récents d'abord), nom, prix
- [x] **Recherche** — par nom (`LIKE` paramétré)
- [ ] **Filtres** — prix min / max ✔, « mes produits » ✔ (page dédiée) ; filtre par vendeur à faire *(partiel)*
- [x] **Pagination** — 8 produits par page, `LIMIT/OFFSET` en SQL

| Piège | Mesure prévue |
|---|---|
| Tout charger d'un coup | Pagination **en SQL** (`ProductModel::rechercher()`) ✅ |
| Recherche à chaque frappe | Recherche envoyée par formulaire (bouton « Rechercher ») |
| Tri limité à la page courante | `ORDER BY` en SQL avant `LIMIT` ; colonnes de tri en liste blanche |
| Liste vide sans message | « Aucun produit pour le moment » / « Aucun résultat pour … » |
| Filtres perdus au retour | Paramètres conservés dans l'URL et dans les liens de pagination |

### Besoin 5 — Détail
*« Le détail relie un élément à tout son contexte. »*

- [x] **Informations principales** — nom, image, prix, vendeur
- [x] **Données liées** — vendeur (« Vendu par ») et « Autres produits du vendeur » *(commentaires : évolution optionnelle)*
- [ ] **Historique** — date de création et de dernière modification
- [x] **Actions possibles** — Modifier / Supprimer (si droit), Copier le lien
- [x] **Retour vers la liste** — lien « ← Retour à la liste » (filtres conservés)

| Piège | Mesure prévue |
|---|---|
| Identifiant inexistant | 404 dans `produit()` si le produit n'existe pas ✅ |
| Requêtes N+1 | Une jointure produit + vendeur (`ProductModel::SELECT`) ✅ |
| Données sensibles exposées | Jamais de `pwd` ni d'`idType` dans les vues ou l'API |
| Actions visibles sans droit | Boutons affichés seulement si `Droits::peutModifierProduit()` |
| Lien impossible à partager | URL stable `/produit/{id}` |

### Besoin 6 — Formulaire
*« Un formulaire transforme une intention en données fiables. »*

- [x] **Champs typés** — `text` (nom), `number` (prix), `select` (image)
- [x] **Validation** — côté serveur dans `ProductController::valider()` et `LoginController`
- [x] **Messages d'erreur** — message précis par champ (« Le prix doit être un nombre positif. »)
- [x] **Valeurs par défaut** — formulaire de modification pré-rempli
- [x] **Annuler et enregistrer** — bouton « Enregistrer » ; lien « Annuler »

| Piège | Mesure prise / prévue |
|---|---|
| Validation côté client seulement | Le serveur revalide tout (`required`, `minlength` ne sont qu'une aide) |
| Message vague | Messages explicites, en français |
| Double envoi | Redirection après POST (PRG) ✅ ; bouton désactivé à l'envoi ⬜ ; jeton CSRF ⬜ |
| Saisie perdue après erreur | Valeurs renvoyées dans le formulaire ✅ |
| Trop de champs | 4 champs maximum par formulaire |

### Besoin 7 — Suppression
*« Supprimer est l'action la plus difficile à rattraper. »*

- [ ] **Confirmation** — page ou boîte « Supprimer ce produit ? » avant le `POST`
- [ ] **Suppression logique** — colonne `supprime_le` sur les produits
- [ ] **Suppression définitive** — réservée à l'admin depuis la corbeille
- [ ] **Corbeille** — `/admin/corbeille` : restaurer ou supprimer définitivement
- [x] **Journal de l'action** — qui a supprimé quoi et quand (table `journal`, page `/admin/journal`)

| Piège | Mesure prévue |
|---|---|
| Aucune confirmation | Confirmation obligatoire ; suppression uniquement en `POST` ✅ |
| Données liées orphelines | Clés étrangères actives ; un vendeur n'est jamais supprimé |
| Cascade mal maîtrisée | Pas de `ON DELETE CASCADE` implicite |
| Suppression sans contrôle de droit | `produitAutorise()` : 404 / 403 avant toute suppression ✅ |
| Restauration impossible | Suppression logique + corbeille |

### Besoin 8 — Tableau de bord
*« Un tableau de bord répond en un coup d'œil aux questions du métier. »*

Écran `/admin` (administrateur uniquement).

- [ ] **Indicateurs clés** — **3 chiffres** : produits ajoutés, nouveaux membres, comptes bloqués (sur la période)
- [ ] **Graphiques** — produits ajoutés par semaine (barres)
- [ ] **Période choisie** — 7 jours / 30 jours / tout
- [ ] **Alertes** — comptes bloqués par trop de tentatives
- [ ] **Raccourcis** — utilisateurs, corbeille, nouveau produit

| Piège | Mesure prévue |
|---|---|
| Trop d'indicateurs | Trois indicateurs seulement |
| Chiffres sans date ni source | Période et date de calcul affichées sous chaque chiffre |
| Calculs lourds | Requêtes `COUNT` simples, indexées |
| Graphique inadapté | Barres pour une évolution dans le temps sur peu de points |
| Totaux différents des listes | Mêmes requêtes / mêmes filtres (produits non supprimés) que la liste |

### Besoin 9 — Profil et paramètres
*« L'utilisateur garde la main sur son compte. »*

Écran `/profil` (membre connecté).

- [ ] **Informations personnelles** — nom, date d'inscription, nombre de produits
- [ ] **Changement de mot de passe** — `LoginModel::updatePassword()` existe ; écran à faire *(partiel)*
- [ ] **Préférences** — nombre de produits par page
- [ ] **Langue** — français ou anglais, enregistrée en base (niveau 3, partie 2)
- [ ] **Notifications** — afficher ou non les messages de succès, enregistré en base (niveau 3, partie 2)

| Piège | Mesure prévue |
|---|---|
| Mot de passe changé sans l'ancien | Ancien mot de passe obligatoire + nouvelle session (`session_regenerate_id`) |
| Rôle modifiable depuis le profil | Aucun champ rôle ; tout champ `idType` envoyé est ignoré |
| Préférences perdues | Préférences enregistrées en base, pas en session |
| E-mail modifié sans vérification | Nouvelle adresse dans `pending_email`, confirmée par un lien ; l'ancienne reste active jusque-là |
| Paramètres éparpillés | Un seul écran `/profil` |

### Besoin 10 — Retour utilisateur
*« Sans retour, l'utilisateur doute de chaque clic. »*

- [x] **Message de succès** — message flash en session (`app/utils/Flash.php`) : « Produit ajouté »…
- [x] **Message d'erreur** — `.alert-error` dans les formulaires
- [ ] **Indicateur de chargement** — bouton « Envoi… » désactivé à la soumission
- [x] **État « liste vide »** — « Aucun produit pour le moment » / « Aucun produit ne correspond… »
- [ ] **Notifications** — messages de succès désactivables dans les préférences (niveau 3, partie 2)

| Piège | Mesure prise / prévue |
|---|---|
| Erreur technique affichée telle quelle | Détails dans `error_log`, message neutre à l'écran ✅ ; pages 403/404 propres ✅ |
| Chargement sans fin | Pas d'appel asynchrone sans délai maximal |
| Message qui disparaît trop vite | Message flash affiché jusqu'au prochain écran, fermé par l'utilisateur |
| Couleur seule pour signaler | Icône + texte (« Erreur : … », « Succès : … ») |
| Aucun retour après une action | Chaque `POST` redirige avec un message flash |

---

## 4. Récapitulatif des écrans

- [x] **Accueil / liste des produits** — `GET /` · Tous
- [x] **Fiche produit** — `GET /produit/{id}` · Tous
- [x] **Inscription** — `/register` · Visiteur
- [x] **Connexion** — `/login` · Visiteur
- [x] **Déconnexion** — `/logout` · Connecté
- [x] **Nouveau produit** — `/produits/nouveau` · Connecté
- [x] **Modifier un produit** — `/produit/{id}/modifier` · Vendeur ou admin
- [ ] **Supprimer un produit** — `POST /produit/{id}/supprimer` · Vendeur ou admin *(fonctionne, mais sans confirmation)*
- [x] **Mes produits** — `/mes-produits` · Connecté
- [ ] **Profil** — `/profil` · Connecté
- [ ] **Tableau de bord** — `/admin` · Admin
- [x] **Utilisateurs** — `/admin/utilisateurs` · Admin
- [ ] **Corbeille** — `/admin/corbeille` · Admin
- [x] **API produits** — `/api/produits[/{id}]` · Lecture : tous · écriture : connecté
- [x] **Pages d'erreur** — 403, 404

---

## 5. Priorités (ordre de réalisation)

**Indispensable**
- [x] 404 sur produit inexistant
- [x] Pagination + recherche + tri en SQL
- [ ] Confirmation de suppression
- [ ] `PRAGMA foreign_keys = ON` dans la connexion PDO (`app/config/services.php`)
- [x] Menu selon le rôle
- [x] Messages de succès

**Important**
- [x] « Mes produits »
- [ ] Inscription : remettre la validation (nom, mot de passe, nom unique)
- [ ] Suppression logique + corbeille
- [ ] Jeton CSRF
- [ ] Profil avec changement de mot de passe

**Souhaitable**
- [ ] Tableau de bord admin
- [x] API JSON
- [x] Fil d'Ariane
- [x] Journal des suppressions
- [ ] Commentaires sur les produits *(optionnel)*

## 6. Critères de recette

- [x] Un visiteur qui tape `/produit/9999` voit une page 404 claire.
- [x] Un membre qui ouvre `/produit/{id}/modifier` d'un produit d'autrui reçoit un 403.
- [x] Un membre qui ouvre `/admin/utilisateurs` reçoit un 403 ; un visiteur est redirigé vers `/login`.
- [x] Ajouter `idType=1` au formulaire d'inscription ne crée pas un administrateur.
- [ ] S'inscrire avec un nom déjà pris ou un mot de passe de moins de 8 caractères est refusé avec un message précis.
- [x] 6 mauvais mots de passe d'affilée bloquent la connexion 15 minutes.
- [x] Un formulaire produit invalide réaffiche les valeurs saisies avec un message précis.
- [x] Une liste de 1 000 produits s'affiche par pages de 8, la recherche et le tri restent actifs en changeant de page.
- [x] Aucun mot de passe en clair dans `app/database.sqlite`.
