# Pièges évités — E-Varotra

> Comment l'application évite les pièges des besoins **Autorisation**, **Navigation**, **Liste**,
> **Détail**, **Formulaire**, **Suppression**, **Tableau de bord**, **Profil et paramètres** et
> **Retour utilisateur** (référence : *Les besoins fondamentaux d'une application*, R. Rabenanahary).
> Pour chaque piège : le problème, la solution (retenue ou prévue) et l'endroit du code.

**Légende :** ✅ évité · ⚠️ en partie · ❌ pas encore fait (solution prévue indiquée) ·
➖ sans objet dans ce projet

| Besoin | Piège | État |
|---|---|---|
| Autorisation | Contrôle uniquement côté interface | ✅ |
| Autorisation | Rôle envoyé par le client | ✅ |
| Autorisation | Route d'API oubliée | ✅ |
| Autorisation | Accès aux données d'autrui par l'id | ✅ |
| Autorisation | Trop de rôles à maintenir | ✅ |
| Navigation | Même menu pour tous les rôles | ✅ |
| Navigation | Aucun retour arrière possible | ✅ |
| Navigation | Liens morts | ✅ |
| Navigation | État perdu au rafraîchissement | ✅ |
| Navigation | Trop de niveaux à traverser | ✅ |
| Liste | Tout charger d'un seul coup | ✅ |
| Liste | Recherche à chaque frappe sans délai | ✅ |
| Liste | Tri limité à la page courante | ✅ |
| Liste | Liste vide sans message | ✅ |
| Liste | Filtres perdus au retour | ✅ |
| Détail | Identifiant inexistant non géré | ✅ |
| Détail | Requêtes multiples pour une page (N+1) | ✅ |
| Détail | Données sensibles exposées | ✅ |
| Détail | Actions visibles sans droit | ✅ |
| Détail | Lien impossible à partager | ✅ |
| Formulaire | Validation côté client seulement | ✅ |
| Formulaire | Message d'erreur vague | ✅ |
| Formulaire | Double envoi du formulaire | ✅ |
| Formulaire | Saisie perdue après une erreur | ✅ |
| Formulaire | Trop de champs d'un coup | ✅ |
| Suppression | Aucune confirmation | ✅ |
| Suppression | Données liées orphelines | ✅ |
| Suppression | Cascade mal maîtrisée | ✅ |
| Suppression | Suppression sans contrôle de droit | ✅ |
| Suppression | Restauration impossible | ✅ |
| Tableau de bord | Trop d'indicateurs | ✅ |
| Tableau de bord | Chiffres sans date ni source | ✅ |
| Tableau de bord | Calculs lourds à chaque ouverture | ✅ |
| Tableau de bord | Graphique inadapté aux données | ✅ |
| Tableau de bord | Totaux différents de ceux des listes | ✅ |
| Profil | Mot de passe changé sans vérifier l'ancien | ✅ |
| Profil | Rôle modifiable depuis le profil | ✅ |
| Profil | Préférences perdues à la déconnexion | ➖ |
| Profil | E-mail modifié sans vérification | ➖ |
| Profil | Paramètres éparpillés | ✅ |
| Retour utilisateur | Erreur technique affichée telle quelle | ✅ |
| Retour utilisateur | Chargement sans fin | ✅ |
| Retour utilisateur | Message qui disparaît trop vite | ✅ |
| Retour utilisateur | Couleur seule pour signaler | ✅ |
| Retour utilisateur | Aucun retour après une action | ✅ |

---

## 1. Autorisation

### Contrôle uniquement côté interface ✅
**Problème :** cacher un bouton ne protège rien : n'importe qui peut taper l'adresse ou envoyer
un `POST` à la main.

**Solution :** toutes les vérifications sont refaites par le serveur.
- Les middlewares sont posés sur les **groupes de routes** (`app/config/routes.php`) :
  `RequireValidTokenMiddleware` + `AuthMiddleware` pour les pages connectées,
  `AdminMiddleware` en plus pour `/admin/*`.
- Une seule règle de droits, `Droits::peutModifierProduit()` (`app/utils/Droits.php`), sert
  **à la fois** à afficher les boutons dans la vue et à bloquer dans le contrôleur
  (`ProductController::produitAutorise()` → 403).
- Les formulaires sont revalidés côté serveur (`ProductController::valider()`, `ImageUpload`) :
  `required`, `min`, `accept` du HTML ne sont qu'une aide.

**Vérifié :** un membre qui tape `/produit/1/modifier` (produit de la boutique) reçoit un 403.

### Rôle envoyé par le client ✅
**Problème :** si le rôle vient du formulaire ou d'un cookie, un utilisateur peut se déclarer
administrateur.

**Solution :**
- À l'inscription, le rôle est imposé par le serveur : `LoginController::ROLE_CLIENT = Role::CLIENT`,
  passé à `createUser()`. Un champ `idType=1` envoyé dans le formulaire est ignoré.
- Le rôle n'est jamais lu dans la requête : `AuthMiddleware` **relit l'utilisateur en base**
  (`LoginModel::getUserById()`) à chaque requête protégée, puis `AdminMiddleware` décide à
  partir de cette valeur (`Role::estAdmin()`).
- Le propriétaire d'un produit est fixé par le serveur (`$_SESSION['user']['id']`), jamais par
  un champ du formulaire.

**Vérifié :** une inscription envoyée avec `idType=1` crée un compte avec `idType = 2` (client).

### Route d'API oubliée ✅
**Problème :** une route ajoutée plus tard sans protection laisse modifier les données.

**Solution :**
- Le middleware est posé sur le **groupe** `/api` (`RequireValidTokenMiddleware`) : toute route
  ajoutée dans le groupe est protégée d'office.
- `tests/verifier-routes.php` parcourt toutes les routes et échoue si une route d'écriture
  (`POST`, `PUT`, `PATCH`, `DELETE`) ou `/admin` n'a pas de middleware d'authentification.
  Résultat actuel : « OK : toutes les routes sensibles sont protégées. »

### Accès aux données d'autrui par l'id ✅
**Problème :** changer `/produit/5/modifier` en `/produit/6/modifier` ne doit pas donner accès au
produit d'un autre.

**Solution :** `ProductController::produitAutorise()` **charge le produit** puis vérifie son
propriétaire avant toute action : produit inexistant → 404, produit d'un autre → 403.
Il est appelé au début de `modifier()` et `supprimer()`.

### Trop de rôles à maintenir ✅
**Problème :** chaque rôle supplémentaire multiplie les cas à vérifier.

**Solution :** deux rôles seulement, `admin` (1) et `client` (2), définis à un seul endroit
(`app/utils/Role.php`) et identiques à la table `role` de `database/base.sql`.

**Pourquoi pas de rôle « gestionnaire » ?** Dans E-Varotra, toutes les tâches de gestion
(clients, commandes, catégories, corbeille, tableau de bord) reviennent à l'administrateur, et
un client ne gère que ses propres produits et commandes. Un troisième rôle n'aurait aucun droit
qui lui soit propre : il ajouterait des cas à tester (middlewares, menus, vues) sans besoin réel.
Si un jour il faut déléguer une partie de l'administration, on ajoutera `Role::GESTIONNAIRE`
avec ses droits dans un patch dédié.

**Pourquoi pas de table `Customer` ?** Un client est simplement un `user` de rôle `client`, et
`Order.idUser` pointe directement dessus. Cela évite une jointure de plus et surtout une double
identité (un compte de connexion d'un côté, une fiche client de l'autre, qu'il faudrait garder
synchronisés). Limite connue : un administrateur ne peut pas passer une commande « pour » un
autre client, puisqu'une commande appartient toujours au compte connecté.

---

## 2. Navigation

### Même menu pour tous les rôles ✅
**Solution :** le menu est construit selon l'utilisateur dans `app/views/partials/header.php` :
- visiteur : Accueil, Connexion, Inscription ;
- membre : Accueil, Mes produits, Ajouter, Déconnexion ;
- administrateur : « Gestion » à la place de « Mes produits », plus Utilisateurs.

Chacun ne voit que les liens qu'il peut utiliser.

### Aucun retour arrière possible ✅
**Solution :**
- **Fil d'Ariane** sur les pages internes (« Accueil › Produit › Modifier »), affiché par
  `header.php` à partir de la variable `$ariane` de chaque vue.
- Lien **« ← Retour »** sur la fiche produit.
- Lien **« Annuler »** sur le formulaire d'ajout ou de modification.
- La page courante est marquée dans le menu (en gras + `aria-current="page"`).

### Liens morts ✅
**Solution :**
- Tous les liens du menu pointent vers des routes existantes.
- Les images fournies (`public/images/1.jpg` à `3.jpg`) sont présentes ; les images envoyées
  ont un nom généré par le serveur et sont supprimées en même temps que leur produit.
- Toute adresse inconnue affiche une page 404 claire avec un lien vers l'accueil
  (`notFound` dans `routes.php`).

### État perdu au rafraîchissement ✅
**Solution :** la recherche, le filtre de prix, le tri, l'ordre et la page sont dans l'**URL**
(`/?q=casque&prix_max=100000&tri=prix&page=2`). Le formulaire de la liste est en `GET`.
Rafraîchir la page, la mettre en favori ou la partager garde exactement le même affichage.

### Trop de niveaux à traverser ✅
**Solution :** toute page est accessible en **deux clics maximum** depuis l'accueil
(Accueil → fiche → Modifier). Les actions courantes sont directement dans le menu
(« Ajouter », « Mes produits »), et « Mes produits » donne Modifier / Supprimer
en un clic pour chaque produit.

---

## 3. Liste

### Tout charger d'un seul coup ✅
**Solution :** pagination **en SQL** dans `ProductModel::rechercher()` :
`LIMIT :limite OFFSET :decalage`, 8 produits par page (`ProductController::PAR_PAGE`).
Un `COUNT(*)` avec la même clause `WHERE` donne le total et le nombre de pages.

### Recherche à chaque frappe sans délai ✅
**Solution :** `public/js/recherche.js` attend que l'utilisateur ait fini de taper :
- délai de **400 ms** sans frappe avant d'envoyer (`setTimeout` / `clearTimeout`) ;
- au moins **2 caractères** (ou champ vide pour tout afficher) ;
- pas de nouvel envoi si le texte n'a pas changé.

Sans JavaScript, la recherche reste possible avec le bouton « Appliquer ».

### Tri limité à la page courante ✅
**Solution :** le tri est fait **par la base, avant la pagination** :
`ORDER BY $colonne $sens, p.id $sens LIMIT … OFFSET …`. Le tri porte donc sur tous les produits,
pas seulement sur les 8 affichés. La colonne de tri vient d'une **liste blanche**
(`ProductModel::TRIS`), jamais directement de l'URL. Le second critère `p.id` garantit un ordre
stable d'une page à l'autre.

### Liste vide sans message ✅
**Solution :** `app/views/liste.php` distingue trois cas :
- aucun produit du tout : « Aucun produit. » + bouton « Ajouter » (si connecté) ;
- aucun résultat pour les filtres : « Aucun résultat. » + bouton « Effacer les filtres » ;
- numéro de page trop grand : « Page inexistante. » + bouton « Page 1 ».

Le nombre de résultats est affiché au-dessus de la liste. « Mes produits » a aussi son message
(« Aucun produit. »).

### Filtres perdus au retour ✅
**Solution :**
- Les liens de pagination conservent tous les critères (`Liste::url($criteres, ['page' => …])`,
  `app/utils/Liste.php`).
- La dernière liste consultée est mémorisée en session (`$_SESSION['derniere_liste']`) ; le lien
  « ← Retour » de la fiche y ramène (`ProductController::retourListe()`), avec la même
  recherche, les mêmes filtres et la même page.
- Cette adresse est contrôlée (elle doit commencer par `/` et pas par `//`) pour éviter une
  redirection vers un autre site.

---

## 4. Détail

### Identifiant inexistant non géré ✅
**Solution :**
- Les routes n'acceptent que des nombres (`/produit/@id:[0-9]+`) : `/produit/abc` → 404.
- `ProductController::produit()` renvoie une **page 404 claire** (« Ce produit n'existe pas ou a
  été supprimé. ») si le produit n'est pas en base, au lieu d'une vue qui plante.

### Requêtes multiples pour une page (N+1) ✅
**Solution :** les données liées sont chargées par **jointure**, en une requête :
- produit + nom du vendeur : `LEFT JOIN user` dans `ProductModel::SELECT` (liste, fiche,
  gestion admin) ;
- « Autres produits du vendeur » : une seule requête (`ProductModel::autresDuVendeur()`) ;
- liste des utilisateurs : rôle et nombre de produits en une requête
  (`JOIN role`, `LEFT JOIN Ev_products`, `COUNT`, `GROUP BY`) dans `LoginModel::getAll()`.

### Données sensibles exposées ✅
**Solution :**
- Colonnes **listées explicitement**, jamais `SELECT *` : une colonne ajoutée plus tard n'est
  pas exposée par accident.
- Le mot de passe haché n'est jamais renvoyé : `pwd` est retiré (`unset`) avant de mettre
  l'utilisateur en session, et `getUserById()` / `getAll()` ne le sélectionnent pas.
- `/api/profil` ne renvoie que `user_id`, `nom` et `role`.
- En-têtes discrets : `X-Powered-By` (version de PHP) est supprimé dans
  `SecurityHeadersMiddleware`.

### Actions visibles sans droit ✅
**Solution :** les boutons Modifier / Supprimer de la fiche ne s'affichent que si
`Droits::peutModifierProduit()` le permet — la **même** règle que celle appliquée par le serveur.
« Ajouter » n'apparaît que pour un utilisateur connecté, « Utilisateurs » que pour
l'administrateur.

### Lien impossible à partager ✅
**Solution :**
- Chaque fiche a une **adresse stable** : `/produit/{id}`.
- Balises `<link rel="canonical">` et **Open Graph** (`og:title`, `og:description`, `og:image`,
  `og:url`) : le lien collé dans une messagerie affiche un aperçu.
- Bouton **« Copier le lien »** sur la fiche (`public/js/partage.js`), avec un repli pour les
  pages en HTTP.
- La liste aussi se partage, puisque ses critères sont dans l'URL (voir « État perdu au
  rafraîchissement »).

---

## 5. Formulaire

### Validation côté client seulement ✅
**Problème :** `required`, `min`, `maxlength` du HTML se contournent en une ligne (outils du
navigateur, `curl`).

**Solution :** le serveur revalide tout, les attributs HTML ne sont qu'une aide.
- Produit : `ProductController::valider()` (nom 1 à 255 caractères, prix nombre > 0) et
  `ImageUpload::enregistrer()` (type lu dans le contenu du fichier, 2 Mo max).
- Connexion : champs vides refusés dans `LoginController::login()`.
- Inscription (`LoginController::register()`) : nom non vide et ≤ 50 caractères (`NOM_MAX`),
  mot de passe ≥ 8 caractères (`PWD_MIN`), nom pas déjà pris (`LoginModel::nomExiste()`).
  Une erreur de base est attrapée (`try/catch`) : détail dans `error_log()`, message neutre à
  l'écran.

### Message d'erreur vague ✅
**Solution :** un message précis, en français, qui dit quoi corriger :
« Le nom est obligatoire (255 caractères maximum). », « Le prix doit être un nombre positif. »,
« Format d'image non accepté (JPEG, PNG ou WebP uniquement). », « L'image ne doit pas dépasser
2 Mo. », « Trop de tentatives. Réessayez dans 12 minute(s). »

Inscription : « Nom obligatoire (50 caractères max). », « Mot de passe : 8 caractères
minimum. », « Ce nom n'est pas disponible. »

Exception volontaire : la connexion répond « Nom ou mot de passe incorrect. » sans préciser
lequel (piège « Erreur trop précise »).

### Double envoi du formulaire ✅
**Solution :** trois protections.
1. **Bouton bloqué à l'envoi** : `public/js/formulaires.js` (chargé sur toutes les pages)
   désactive le bouton de tout formulaire `POST` dès l'envoi et affiche « Envoi… » ; un second
   envoi du même formulaire est annulé. Le bouton est réactivé si l'utilisateur revient sur la
   page avec « Retour ».
2. **Redirection après POST** (motif PRG) : chaque formulaire traité renvoie un `303` vers une
   page en `GET` (`Flight::redirect()`) : rafraîchir ou faire « Retour » ne renvoie pas le
   formulaire.
3. **Jeton CSRF** : un jeton aléatoire par session (`app/utils/Csrf.php`), mis dans un champ
   caché de chaque formulaire (`Csrf::champ()`) et vérifié par `CsrfMiddleware` sur tout `POST`
   (comparaison `hash_equals()`). Sans jeton valide : 403 « Formulaire expiré. Rechargez la
   page. ». Le jeton est renouvelé à la connexion. `tests/verifier-routes.php` signale toute
   route `POST` sans ce middleware.

**Vérifié :** double clic sur « S'inscrire » → une seule requête `POST`, bouton « Envoi… » ;
`POST` sans jeton ou avec un faux jeton → 403 (inscription, connexion, ajout, suppression).

### Saisie perdue après une erreur ✅
**Solution :** en cas d'erreur, les valeurs saisies sont gardées en session le temps de la
redirection (`Flash::erreur($message, $valeurs)`, `app/utils/Flash.php`) puis remises dans les
champs (`Flash::prendre('saisie')`).
- Produit : nom et prix réaffichés.
- Connexion et inscription : nom réaffiché.
- Le mot de passe n'est jamais réaffiché (sécurité) ; un fichier image ne peut pas l'être
  (limite des navigateurs).

### Trop de champs d'un coup ✅
**Solution :** formulaires courts : 3 champs pour un produit (nom, prix, image), 2 pour la
connexion et l'inscription. Le vendeur n'est pas un champ : il est fixé par le serveur.

---

## 6. Suppression

### Aucune confirmation ✅
**Problème :** un clic de trop supprime un produit pour de bon.

**Solution :** « Supprimer » ne supprime plus directement, il demande confirmation.
- **Avec JavaScript** : une fenêtre Bootstrap (`modal`) « Supprimer ce produit ? » affiche le nom
  du produit, avec « Annuler » et « Supprimer ». Une seule fenêtre est partagée par toute la page
  (`app/views/partials/confirmer_suppression.php`) ; `public/js/suppression.js` y met le nom et
  l'adresse du produit cliqué.
- **Sans JavaScript** : le bouton est un lien vers `GET /produit/{id}/supprimer`, qui affiche une
  page de confirmation (`ProductController::confirmerSuppression()`,
  `app/views/supprimer_confirmation.php`).
- Présent sur la fiche produit et dans « Mes produits » / « Gestion ».
- La page de confirmation applique les mêmes droits que la suppression (`produitAutorise()` :
  404 / 403), et la suppression elle-même n'est possible qu'en `POST` : ouvrir l'adresse en `GET`
  ne supprime rien.

**Vérifié :** clic sur « Supprimer » → la fenêtre s'ouvre sans changer de page ; « Annuler » →
rien n'est supprimé ; « Supprimer » → produit mis à la corbeille avec un message. Le texte de la
fenêtre s'adapte : « Un administrateur peut le restaurer. » pour une suppression normale,
« Action définitive. » dans la corbeille.

### Données liées orphelines ✅
**Solution :**
- `PRAGMA foreign_keys = ON` à chaque connexion (callback de `$app->register('db', …)` dans
  `app/config/services.php`) : un produit ne peut pas pointer vers un utilisateur inexistant.
- Un client n'est supprimé définitivement que depuis la corbeille, avec ses produits, et seulement s'il n'a aucune commande.
- La suppression **définitive** d'un produit (corbeille) efface aussi son **image envoyée**
  (`ImageUpload::supprimer()`) : pas de fichiers orphelins dans `public/uploads/`. Les images fournies (`public/images/`) ne sont
  jamais effacées.

### Cascade mal maîtrisée ✅
**Problème :** avec `Order.idUser … ON DELETE CASCADE`, supprimer définitivement un client
effaçait aussi toutes ses commandes, donc l'historique des ventes.

**Solution :** `Order.idUser` est en `ON DELETE RESTRICT` (`database/schema.sql`, actif car
`PRAGMA foreign_keys = ON` à chaque connexion). Le contrôle est aussi fait dans le code :
`ClientModel::supprimerDefinitivement()` compte d'abord les commandes du client (y compris
celles à la corbeille) et refuse s'il y en a ; la corbeille affiche « Ce client a N commande(s) :
il ne peut pas être supprimé définitivement ». Les lignes de commande (`OrderLine`) restent en
cascade sur leur commande : elles n'ont pas de sens sans elle.

Pour les produits : ce qui doit disparaître avec
un produit (son image) est supprimé **explicitement** dans le code, et seulement lors de la
suppression **définitive** depuis la corbeille : rien n'est effacé en chaîne sans qu'on l'ait
décidé.

### Suppression sans contrôle de droit ✅
**Solution :** `ProductController::supprimer()` appelle d'abord `produitAutorise()` : 404 si le
produit n'existe pas, 403 s'il appartient à un autre (sauf admin). La route est dans le groupe
protégé par `RequireValidTokenMiddleware` et `AuthMiddleware`.

### Restauration impossible ✅
**Problème :** une suppression par erreur ne se rattrape pas.

**Solution :** suppression **logique** + **corbeille**.
- Colonne `supprime_le` sur `Ev_products` (`database/base.sql`). Une base plus ancienne reçoit la
  colonne automatiquement au premier chargement (`ProductModel::__construct()`).
- « Supprimer » (membre ou admin) remplit `supprime_le` au lieu d'effacer la ligne
  (`ProductModel::delete()`), message « Produit mis à la corbeille. ». L'image est **gardée**
  pour pouvoir restaurer.
- Toutes les lectures ignorent les produits supprimés (`supprime_le IS NULL`) : liste, recherche,
  total, fiche (404), modification, « Mes produits », « Du même vendeur », et le nombre de
  produits par utilisateur dans `/admin/utilisateurs`.
- Page **`/admin/corbeille`** (administrateur, lien « Corbeille » dans le menu) :
  date de suppression, vendeur, boutons **Restaurer** et **Supprimer**.
  - Restaurer : `supprime_le` remis à `NULL`, le produit réapparaît partout.
  - Supprimer : confirmation « Supprimer définitivement ? — Action définitive. » (fenêtre, ou
    page `GET /admin/corbeille/{id}/supprimer` sans JavaScript), puis `DELETE` réel et
    suppression de l'image envoyée (`ImageUpload::supprimer()`).
- Ces actions ne s'appliquent qu'à un produit **déjà dans la corbeille** (`getSupprime()`, sinon
  404) : impossible d'effacer définitivement un produit actif en tapant l'adresse.
- Routes dans le groupe `/admin` (`AdminMiddleware`) avec `CsrfMiddleware`.

**Vérifié :** suppression → disparaît de l'accueil (14 → 13 produits), fiche 404, image gardée ;
membre sur `/admin/corbeille` → 403 ; Restaurer → de retour partout ; suppression définitive →
ligne et fichier image effacés ; URL définitive sur un produit actif → 404.

---

## 7. Tableau de bord ✅

Écran **`/admin`** (administrateur seulement, lien « Tableau de bord » dans le menu ;
`AdminController::tableauDeBord()`, vue `admin_tableau_de_bord.php`). Les liens « Utilisateurs »,
« Corbeille » (avec le nombre de produits dedans) et « Gestion des produits » sont sur cet écran.

### Trop d'indicateurs ✅
**Solution :** **3 chiffres** seulement : produits ajoutés, nouveaux membres, comptes bloqués
(trop de tentatives de connexion). Un choix de période : **7 jours** ou **30 jours**
(`?periode=7|30`, toute autre valeur revient à 7).

### Chiffres sans date ni source ✅
**Solution :** sous chaque chiffre, la **période** (« 7 derniers jours »), l'**heure du calcul**
(« Calculé le 07/12/2026 à 21:42 ») et la **table** d'où il vient (`Ev_products`, `user`,
`tentative_connexion`).
- Colonne **`cree_le`** ajoutée sur `Ev_products` et `user` (`database/base.sql`), remplie à
  chaque création (`ProductModel::create()`, `LoginModel::createUser()`).
- Une base plus ancienne reçoit la colonne automatiquement au premier chargement ; les lignes
  déjà présentes ont `cree_le` vide et ne sont pas comptées comme « ajoutées ».

### Calculs lourds à chaque ouverture ✅
**Solution :** uniquement des `SELECT COUNT(*)` avec un `WHERE` sur une date **indexée**
(`idx_products_cree_le`, `idx_user_cree_le`) ; le graphique est un seul `GROUP BY`. Aucune ligne
n'est chargée en PHP pour être comptée.

### Graphique inadapté aux données ✅
**Solution :** **barres** « Produits ajoutés par semaine » sur les **8 dernières semaines**
(évolution dans le temps, peu de points), en SVG dans la page (pas de bibliothèque, compatible
avec la CSP). Chaque barre porte sa valeur, la semaine est sous la barre. Pas de camembert.

### Totaux différents de ceux des listes ✅
**Solution :** les comptes passent par les **mêmes conditions** que la liste
(`ProductModel::conditions()`, donc le filtre `supprime_le IS NULL`) : `compter()`,
`compterAjoutesDepuis()`, `ajoutesParSemaine()`. Le « 12 en ligne » du tableau de bord est le
« 12 produits » de l'accueil. Le blocage reprend `LoginController::MAX_TENTATIVES` et
`DUREE_BLOCAGE`, les mêmes règles que la page de connexion.

**Vérifié :** chiffres 7 j et 30 j identiques aux requêtes directes en base ; total du tableau
de bord = total de l'accueil ; 5 mauvais mots de passe → « Comptes bloqués : 1 » ; membre sur
`/admin` → 403, visiteur → `/login`.

---

## 8. Profil et paramètres

Écran **`/profil`** pour tout utilisateur connecté (`ProfilController`, vue `profil.php`).

### Mot de passe changé sans vérifier l'ancien ✅
**Solution :** formulaire « Changer le mot de passe » sur `/profil` (`POST /profil/mot-de-passe`,
avec jeton CSRF) : **mot de passe actuel**, **nouveau** (≥ 8 caractères, `PWD_MIN`) et
**confirmation** (`ProfilController::changerMotDePasse()`).
- L'ancien est vérifié en base avec `password_verify()` (`LoginModel::verifierMotDePasse()`).
- Les mauvais essais comptent dans `tentative_connexion` : après 5, « Trop de tentatives » pendant
  15 minutes, comme à la connexion (pas de devinette du mot de passe depuis une session volée).
- Le nouveau doit être différent de l'ancien.
- Après le changement : `session_regenerate_id(true)`, nouveau jeton CSRF, et **révocation des
  autres jetons** (`revoked_at`, `LoginModel::revoquerAutresJetons()`) : les autres appareils sont
  déconnectés, la session en cours reste ouverte.

**Vérifié :** ancien faux, trop court, confirmation différente → message précis ; changement
réussi → session renouvelée, autre session d'Alice renvoyée vers `/login`, ancien mot de passe
refusé, nouveau accepté ; sans jeton CSRF → 403 ; 6 essais faux → bloqué.

### Rôle modifiable depuis le profil ✅
**Solution :** aucun formulaire ne permet de changer son rôle. Le rôle est imposé à
l'inscription (`ROLE_CLIENT`), tout champ `idType` envoyé est ignoré, et le rôle est relu en
base à chaque requête protégée. Seul un script serveur peut nommer un administrateur
(`database/promouvoir-admin.php`).

### Préférences perdues à la déconnexion ➖
**Sans objet :** l'application n'a pas de préférences. Les choix de la liste (recherche, tri,
page) sont dans l'URL, donc conservés dans les favoris. Si des préférences sont ajoutées, les
enregistrer **en base** (table liée à l'utilisateur), pas en session.

### E-mail modifié sans vérification ➖
**Sans objet :** les comptes n'ont pas d'adresse e-mail (choix assumé : pas d'envoi de mails).

### Paramètres éparpillés ✅
**Solution :** un seul écran **`/profil`** : nom, rôle, date d'inscription (`cree_le`), nombre de
produits (sans ceux de la corbeille, lien vers « Mes produits ») et changement de mot de passe.
On y accède depuis le menu en cliquant sur **son nom** (à côté de « Déconnexion »).

---

## 9. Retour utilisateur

### Erreur technique affichée telle quelle ✅
**Solution :**
- Pages 403 et 404 propres, avec un message court et un bouton « Accueil ».
- Erreur inattendue (exception) : page **500** propre, « Un problème est survenu. Réessayez dans
  un instant. » (`app/views/500.php`, `Debugger::$errorTemplate`). Aucun SQL ni chemin de
  fichier à l'écran.
- Tracy est en mode **Production par défaut** (`app/config/services.php`) : le détail technique
  part dans `app/log/` (ignoré par git). La page de débogage complète ne s'affiche que si on la
  demande : `composer dev` (variable `APP_ENV=dev`). `composer start` reste en mode sûr, pour
  une démonstration.
- Ailleurs, détail dans les journaux (`error_log()`) et message neutre à l'écran : par exemple
  « L'envoi de l'image a échoué, réessayez. » dans `ImageUpload`.
- API : réponses JSON courtes (`{"error": "Jeton requis"}`).

**Vérifié :** base vide (table absente) → `composer start` : page 500 propre, aucun nom de table
ni chemin ; `composer dev` : page Tracy complète ; erreur enregistrée dans `app/log/`.

### Chargement sans fin ✅
**Solution :** aucune requête asynchrone (`fetch`) : chaque action est un chargement de page
classique, que le navigateur affiche ou signale en erreur. La recherche automatique
(`recherche.js`) soumet simplement le formulaire.

### Message qui disparaît trop vite ✅
**Solution :** les messages de succès restent affichés **jusqu'à ce que l'utilisateur les
ferme** (alerte Bootstrap avec croix, pas de disparition automatique). Les erreurs restent dans
le formulaire tant qu'il n'est pas renvoyé.

### Couleur seule pour signaler ✅
**Solution :** chaque état est écrit en toutes lettres : « Produit mis à la corbeille. »,
« Le prix doit être un nombre positif. », « Accès refusé », « 404 ». La couleur (rouge pour
l'erreur et « Supprimer ») ne fait que renforcer le texte. La page courante du menu est en gras
**et** marquée `aria-current`.

### Aucun retour après une action ✅
**Solution :** un message après chaque action, affiché en haut de la page suivante
(`Flash::succes()`) :
- produits : « Produit ajouté. », « Produit modifié. », « Produit mis à la corbeille. » ;
- corbeille : « Produit restauré. », « Produit supprimé définitivement. » ;
- compte : « Compte créé, connectez-vous. », « Mot de passe modifié. … » ;
- déconnexion : « Vous êtes déconnecté. » (`LoginController::logout()` : la session est
  détruite, puis une nouvelle session vide est ouverte juste pour porter ce message).

**Vérifié :** déconnexion → `/login` affiche « Vous êtes déconnecté. », le message disparaît au
rechargement, et `/mes-produits` renvoie vers `/login`.

---

## Réserves à corriger

Par ordre d'importance :

1. **Contrainte `UNIQUE` sur `user.nom`** en base, en plus du contrôle `nomExiste()`.
