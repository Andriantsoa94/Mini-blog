# Répartition des tâches et todo list : TP Webservices REST avec versions

**Binôme** : 4320 - 4329
**Branche de travail** : `etape-1-webservice`
**Ressource choisie** : les commandes de l'application, c'est-à-dire la table `"Order"` (+ `OrderLine`) et le modèle existant `app/models/OrderModel.php`. Le sujet demande d'adapter le TP à notre schéma : on n'a **pas** créé de table `commandes`.

| Rôle | Membre | Domaine principal |
|------|--------|-------------------|
| **A** | ETU 4320 | Modèle `OrderModel`, écriture (POST/PUT/DELETE), validation, dépréciation |
| **B** | ETU 4329 | Routes API, lecture, réponses JSON, v2 (contrôleur + présentateur), tests, documentation |

> Échangez les noms si vous préférez l'autre rôle. L'important est que **A possède le modèle** et que **B possède `app/api/routes.php`** : ce sont les deux fichiers que vous risquez de modifier en même temps.

---

## 0. Règles de travail en binôme

- [x] Chaque partie se fait sur une petite branche (`ws/p2-lecture`, `ws/p4-ecriture`, …), fusionnée dans `etape-1-webservice` après relecture par l'autre membre.
- [x] **Un commit par partie**, avec le message imposé par le sujet (voir le tableau en bas).
- [x] Fichiers « à propriétaire unique » : seul A modifie `app/models/OrderModel.php`, et seul B modifie `app/api/routes.php`. Si l'autre a besoin d'un changement dedans, il le demande (ou il fait une PR que le propriétaire relit).
- [x] Après chaque partie, celui qui l'a faite met à jour `Suivi-TP-Webservice.md` : statut, temps, hash du commit et preuve `curl`.
- [x] Chacun note ses usages de l'IA dans la section 7 du suivi au moment où il s'en sert.

---

## 1. Adaptation du TP à notre base

Les champs du sujet ne correspondent pas tous directement à ceux de notre table :

| Champ du TP | Notre base (`"Order"`) | Remarque |
|-------------|------------------------|----------|
| `id` | `o.id` | |
| `client` | `u.nom AS client` (jointure `user`) | En lecture, c'est déjà dans le `SELECT` de `OrderModel`. En écriture, on envoie `idUser` |
| `montant` | `total` | **Calculé** à partir de `OrderLine` (`ecrireLigne`) : il ne se modifie pas directement |
| `statut` | `status` | Valeurs : `draft`, `validated`, `delivered`, `cancelled` (`OrderModel::STATUTS`) |
| `date_cmd` | `created_at` | Timestamp entier, à convertir avec `date('Y-m-d', …)` dans le présentateur |
| — | `deleted_at` | Suppression douce : `DELETE` remplit ce champ au lieu de supprimer la ligne |

Ce qui en découle :
- `POST /commandes` reçoit `{ "idUser": … }` et crée une commande `draft` dont le total vaut 0.
- `PUT /commandes/@id` modifie le **statut**, en respectant `OrderModel::transitionAutorisee()`.
- `DELETE /commandes/@id` appelle `OrderModel::supprimer()` (suppression douce). On répond `404` si la commande n'existe pas ou est déjà supprimée.
- La v2 renvoie `montant: { valeur: total, devise: "MGA" }` et `date_commande` au format `AAAA-MM-JJ`.

Correspondance entre les méthodes du sujet et celles de `OrderModel` :

| Sujet | `OrderModel` |
|-------|--------------|
| `lister()` | `getAll()` ; `rechercher($criteres, $parPage)` gère déjà le statut, la page et la limite (utile pour la v2) |
| `trouver($id)` | `getById($id)` (renvoie `false` si la commande est absente) |
| `creer($data)` | `create($idUser)` |
| `modifier($id, $data)` | `changerStatut($id, $statut, $userId)` |
| `supprimer($id)` | `supprimer($id)` (ajoutée en partie 1) |

## 2. Points d'attention propres à notre projet

- [x] Le modèle est déjà isolé : aucun SQL dans `app/config/routes.php` ni dans les vues, `OrderController` appelle `OrderModel`.
- [x] La table `commandes`, ajoutée par erreur dans `schema.sql`, et le fichier vide `CommandeModel.php` ont été retirés.
- [ ] Un groupe `/api` existe déjà dans `app/config/routes.php` avec `RequireValidTokenMiddleware`. Les groupes `/api/v1` et `/api/v2` doivent être **séparés** de ce groupe, sinon chaque appel demandera un jeton.
- [ ] Le `notFound` de `app/config/routes.php` renvoie déjà du JSON pour `/api/...` (partie 3.3 presque faite). Il reste à vérifier le cas `/api/v9/commandes`.
- [ ] Le code existant utilise `$router->group(...)` et `$app`, et non `Flight::group`. Gardez ce style dans `app/api/routes.php`.
- [ ] `OrderModel` est une classe instanciée : on l'appelle avec `new OrderModel(Flight::db())`, et non avec des méthodes statiques.
- [ ] Namespaces et autoload : vérifiez que des classes placées dans `app/api/v1/` (namespace `app\api\v1`) sont bien chargées (`composer.json` → `autoload`).
- [ ] Ne mettez **pas** `CsrfMiddleware` sur les routes API : les POST faits avec curl seraient rejetés.
- [ ] Le PHP de la machine hôte n'a pas `pdo_sqlite` : testez via l'appli lancée (Docker ou Vagrant), pas avec `php -r`.

---

## 3. Planning et dépendances

```
Étape 1 (parallèle)   A : Partie 1 (modèle) ✔        B : Partie 6 (exercice) + squelette api/routes.php + Reponse.php
Étape 2               B : Parties 2 + 3 (lecture, 404)
Étape 3 (parallèle)   A : Parties 4 + 5 (écriture, validation)   B : tests/v1.sh (référence AVANT la v2)
Étape 4 (parallèle)   A : Partie 7 côté modèle + présentateur V1   B : Partie 7 côté v2 (contrôleur, présentateur, routes)
Étape 5 (parallèle)   A : Partie 8 (dépréciation)    B : Partie 9 (API.md) + tests/v2.sh
Étape 6 (ensemble)    Relecture croisée, Partie 10 (facultatif), suivi, tag v1.0-api
```

**Blocages à respecter :**
- A ne touche pas au modèle en partie 7 **avant** que B ait enregistré les réponses de référence avec `tests/v1.sh`.
- B termine `API.md` **après** la partie 8, car les en-têtes de dépréciation doivent y figurer.

---

## 4. Todo list de A (ETU 4320)

### Partie 1 : Isoler le modèle
- [x] Vérifier qu'aucun SQL n'est écrit dans les routes ni dans les vues : le SQL est déjà dans `OrderModel`
- [x] Retirer la table `commandes` de `schema.sql` et supprimer `CommandeModel.php`
- [x] Ajouter `OrderModel::supprimer($id): bool` (suppression douce, `false` si absente ou déjà supprimée)
- [ ] Vérifier que les pages `/commandes` et `/commandes/@id` s'affichent comme avant
- [x] Commit (`8945865`)

### Partie 4 : POST, PUT, DELETE
- [x] `CommandeControllerV1::creer()` : `POST /api/v1/commandes` → `201` + en-tête `Location`, ou `400` si le JSON est invalide
- [ ] `CommandeControllerV1::modifier($id)` : `PUT /api/v1/commandes/@id` → `200`, `400` ou `404` (vérifier l'existence d'abord)
- [ ] `CommandeControllerV1::supprimer($id)` : `DELETE /api/v1/commandes/@id` → `204` **sans corps**, ou `404`
- [ ] Demander à B d'ajouter les 3 routes dans `app/api/routes.php` (voir la todo de B, partie 4)
- [ ] Recharger `/commandes` après chaque appel pour prouver que le modèle est partagé
- [ ] Commit : `feat(api): création, modification, suppression`

### Partie 5 : Validation partagée
- [ ] `OrderModel::valider(array $data): array` : `idUser` obligatoire et existant, `statut` parmi `OrderModel::STATUTS`
- [ ] L'appeler dans POST et PUT → `400` avec `{ "erreur": "statut : valeur non autorisée" }`
- [ ] Appeler **la même méthode** dans `OrderController` (formulaire web)
- [ ] Commit : `feat(api): validation partagée`

### Partie 7 : côté modèle
- [ ] ⚠️ Attendre que B ait lancé `tests/v1.sh` et enregistré les fichiers de référence
- [ ] Pagination et filtre : réutiliser `rechercher()` (qui renvoie déjà `items` + `total`) ou ajouter des paramètres facultatifs à `getAll()`, sans changer les appels existants
- [ ] Méthode de comptage si `rechercher()` ne suffit pas
- [ ] Créer `CommandePresenterV1` et l'appliquer dans `CommandeControllerV1` avec `array_map`
- [ ] Relancer `tests/v1.sh` et faire un `diff` : **aucune différence**

### Partie 8 : Dépréciation de la v1
- [ ] Créer `app/api/DeprecationMiddleware.php` (`Deprecation`, `Sunset`, `Link`)
- [ ] Demander à B de le passer en 3ᵉ argument du groupe `/api/v1` uniquement (voir la todo de B, partie 8)
- [ ] Vérifier que les en-têtes sont présents sur la v1 et **absents** sur la v2
- [ ] Vérifier que `/api/v9/commandes` renvoie `404` en JSON
- [ ] Commit : `feat(api): dépréciation de la v1`

### Relecture pour B
- [ ] Relire `CommandeControllerV2` : pas de SQL, uniquement des appels à `OrderModel`
- [ ] Relire `docs/API.md` comme un « tiers extérieur » : peut-on utiliser l'API avec ce seul fichier ?

---

## 5. Todo list de B (ETU 4329)

### Partie 6 : Exercice
- [ ] Classer les 6 changements (compatible ou cassant) avec une justification, dans la section 3 du suivi
- [ ] Faire relire le classement par A

### Préparation de l'API (pendant la partie 1)
- [ ] Créer `app/api/routes.php` et le charger depuis `app/config/routes.php` (`require __DIR__ . '/../api/routes.php';`)
- [ ] Créer `app/api/Reponse.php` (`ok()`, `erreur()`)

### Partie 2 : Lecture v1
- [ ] Dans `app/api/routes.php`, créer le groupe `/api/v1` (hors du groupe `/api` protégé par jeton) : `$router->group('/api/v1', function (Router $router) { ... });`
- [ ] Route `GET /commandes` → `CommandeControllerV1::lister`
- [ ] Route `GET /commandes/@id` → `CommandeControllerV1::lire`
- [ ] Vérifier : `200`, `Content-Type: application/json`, JSON valide
- [ ] Répondre aux questions de la partie 2 dans le suivi (table vide, comparaison avec la page web)
- [ ] Commit : `feat(api): GET /api/v1/commandes`

### Partie 3 : Erreurs JSON
- [ ] `lire()` → `404` JSON si `getById()` renvoie `false`
- [ ] Vérifier le `notFound` existant : `/api/v1/inconnu` et `/api/v1/commandes/99999` renvoient du JSON
- [ ] Commit : `feat(api): réponses d'erreur JSON`

### Partie 4 : routes d'écriture (pour les méthodes de A)
- [ ] Dans le groupe `/api/v1` de `app/api/routes.php`, ajouter :
  - [ ] `POST /commandes` → `CommandeControllerV1::creer`
  - [ ] `PUT /commandes/@id` → `CommandeControllerV1::modifier`
  - [ ] `DELETE /commandes/@id` → `CommandeControllerV1::supprimer`
- [ ] Retirer de `app/config/routes.php` la route provisoire `$router->post('/api/v1/commandes', ...)` et son `use`, ajoutés par A pour tester
- [ ] Remplacer `Flight::json(...)` par `Reponse::ok()` et `Reponse::erreur()` dans `creer()`

### Test de non-régression (avant la partie 7 de A)
- [ ] `tests/v1.sh` avec au moins 6 appels : liste, un élément, 404, création, validation 400, suppression
- [ ] Enregistrer les corps de réponse de référence (`/tmp/v1_*.json` ou `tests/ref/`)
- [ ] Prévenir A que la référence est prête
- [ ] Remplir la section 5 du suivi après chaque `diff`

### Partie 7 : côté v2
- [ ] `app/api/v2/CommandePresenterV2.php` : `id` en entier, `client`, `montant: {valeur: total, devise: "MGA"}`, `statut: status`, `date_commande: date('Y-m-d', created_at)`
- [ ] `app/api/v2/CommandeControllerV2.php` : enveloppe `{ data, meta }`, `?page` et `?limite` (100 au maximum), filtre `?statut=`
- [ ] Erreurs v2 : `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }`, en réutilisant `OrderModel::valider()`
- [ ] Dans `app/api/routes.php`, créer le groupe `/api/v2` avec les mêmes routes que la v1 (GET liste, GET un, POST, PUT, DELETE) vers `CommandeControllerV2`
- [ ] `tests/v2.sh`
- [ ] Répondre aux 3 questions de la partie 7 dans le suivi (avec A)
- [ ] Commit : `feat(api): version 2`

### Partie 8 : routes (pour le middleware de A)
- [ ] Dans `app/api/routes.php`, passer `[new DeprecationMiddleware()]` en 3ᵉ argument du groupe `/api/v1` uniquement

### Partie 9 : Documentation
- [ ] `docs/API.md` : routes v1 et v2 (verbe, adresse, description, codes)
- [ ] Un exemple `curl` et sa réponse pour chaque route
- [ ] Tableau des différences v1/v2 (cahier de la partie 7, adapté à nos champs)
- [ ] Calendrier : date de dépréciation et `Sunset` (30/06/2027)
- [ ] Conseil de migration v1 → v2 en 5 lignes maximum
- [ ] Commit : `docs(api): documentation v1 et v2`

### Relecture pour A
- [ ] Relire `OrderModel::supprimer()` : requête préparée, aucun HTML
- [ ] Tester avec curl les cas d'échec de A : PUT et DELETE sur un id inexistant, `204` sans corps, `201` avec `Location`

---

## 6. Tâches communes (fin de TP)

- [ ] Partie 10, au choix et si le temps le permet : A fait `GET /api` (liste des versions) et `X-API-Version`, B fait `openapi.yaml`
- [ ] Relancer `tests/v1.sh` et `tests/v2.sh` une dernière fois
- [ ] Vérifier les critères de contrôle : pas de SQL dans les contrôleurs API, bons codes HTTP, dépréciation sur la v1 seulement
- [ ] Compléter les sections 6 (difficultés), 7 (IA), 8 (répartition) et 9 (bilan) du suivi
- [ ] Fusionner toutes les branches dans `etape-1-webservice`, puis `git tag v1.0-api` et `git push --tags`

---

## 7. Récapitulatif et avancement

> Colonnes de droite à remplir au fil du TP. Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`. La colonne « Relu » se coche par le relecteur.

| Partie | Responsable | Relecteur | Dépend de | Message de commit | Statut | Temps (min) | Commit (hash) | Relu ✔ | Remarque |
|--------|-------------|-----------|-----------|-------------------|--------|-------------|---------------|--------|----------|
| 0 | A + B | — | — | (déjà fait) | Fait | 10 | 0a9ebe42 | | |
| 1 | A | B | — | `refactor: extraction du modèle Commande` | En cours | | 8945865 | | SQL déjà isolé dans `OrderModel` ; ajout de `supprimer()`. Reste à vérifier les pages web |
| 2 | B | A | 1 | `feat(api): GET /api/v1/commandes` | À faire | | | | |
| 3 | B | A | 2 | `feat(api): réponses d'erreur JSON` | À faire | | | | |
| 4 | A | B | 2 | `feat(api): création, modification, suppression` | À faire | | | | |
| 5 | A | B | 4 | `feat(api): validation partagée` | À faire | | | | |
| 6 | B | A | — | (dans le suivi) | À faire | | | | |
| 7 (modèle, V1) | A | B | 5 + `tests/v1.sh` | `feat(api): version 2` | À faire | | | | |
| 7 (v2) | B | A | 5 | (même commit ou commit séparé) | À faire | | | | |
| 8 | A | B | 7 | `feat(api): dépréciation de la v1` | À faire | | | | |
| 9 | B | A | 8 | `docs(api): documentation v1 et v2` | À faire | | | | |
| 10 | A + B | — | 9 | `feat(api): bonus …` | À faire | | | | |

### Avancement par membre

| Membre | Parties terminées | Partie en cours | Bloqué par | Dernière mise à jour |
|--------|-------------------|-----------------|------------|----------------------|
| A (ETU 4320) | 0 | 1 (vérification des pages web) | — | 2026-12-15 |
| B (ETU 4329) | 0 | | | |
