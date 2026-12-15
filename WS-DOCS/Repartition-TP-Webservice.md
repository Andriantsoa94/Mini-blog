# Répartition et todo list par partie : TP Webservices REST avec versions

**Binôme** : 4320 (A) - 4329 (B)
**Branche de travail** : `etape-1-webservice` (une branche `ws/pX` par partie, fusionnée par pull request)
**Ressource** : table `"Order"` + `app/models/OrderModel.php` (le sujet demande d'adapter le TP à notre schéma ; pas de table `commandes`).

Chaque partie contient :
- **Travail** : ce qu'il faut coder, avec le responsable ;
- **Vérification** : les contrôles du sujet, adaptés à notre base, à cocher seulement après les avoir faits ;
- **Commit** : le message imposé par le sujet.

---

## Adaptation du sujet à notre base

| Sujet | Notre base (`"Order"`) | Conséquence |
|-------|------------------------|-------------|
| `client` | `idUser` (+ `u.nom AS client` en lecture) | Le POST envoie `{"idUser": 3}` |
| `montant` | `total`, calculé à partir de `OrderLine` | Non modifiable directement |
| `statut` | `status` : `draft`, `validated`, `delivered`, `cancelled` | Le PUT envoie `{"statut": "validated"}` |
| `date_cmd` | `created_at` (timestamp) | Converti en `AAAA-MM-JJ` dans le présentateur v2 |
| DELETE | `deleted_at` (suppression douce) | `OrderModel::supprimer()` |

Utilisateurs existants pour les tests : 1 (admin), 3 (bob), 4 (carol), 5 (Andriantsoa).

---

## Partie 0 — Préparation (A + B)

**Travail**
- [x] Créer la branche `etape-1-webservice`
- [x] Poser le tag `v0`

**Vérification**
- [x] `git tag -l v0` affiche `v0`
- [x] L'application démarre et les pages s'affichent
- [x] `curl -i http://localhost:8000/commandes` répond (303 vers la connexion si non connecté)

**Commit** : —

---

## Partie 1 — Isoler le modèle (A)

**Travail**
- [x] Constater que le SQL des commandes est déjà dans `OrderModel` (rien à extraire)
- [x] Retirer la table `commandes` de `schema.sql` et le fichier vide `CommandeModel.php`
- [x] Ajouter `OrderModel::supprimer($id): bool` (suppression douce)

**Vérification**
- [ ] Les pages `/commandes` et `/commandes/1` s'affichent comme avant (connecté)
- [x] Aucun SQL dans les routes ni les vues :
  `grep -rnE "SELECT|INSERT|UPDATE|DELETE FROM" app/config/routes.php app/views` ne renvoie rien
- [x] Pas de variable concaténée dans le SQL de `OrderModel` (requêtes préparées)
- [x] Pas de HTML dans `OrderModel`

**Commit** : `refactor: extraction du modèle Commande` → `8945865`

---

## Partie 2 — Première route API v1 : lecture (B)

**Travail**
- [x] Créer `app/api/routes.php` et le charger depuis `app/config/routes.php`
- [x] Groupe `/api/v1` hors du groupe `/api` protégé par jeton
- [x] `GET /commandes` → `CommandeControllerV1::lister` (`OrderModel::getAll()`)
- [x] `GET /commandes/@id` → `CommandeControllerV1::lire` (`OrderModel::getById()`)

**Vérification**
- [x] `curl -i http://localhost:8000/api/v1/commandes` → `200`
- [x] En-tête `Content-Type: application/json`
- [x] Corps JSON valide : `curl -s http://localhost:8000/api/v1/commandes | python3 -m json.tool`

**Questions (dans le suivi)**
- [x] Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?
- [ ] Comparaison page `/commandes` / réponse JSON : données identiques et différentes

**Commit** : `feat(api): GET /api/v1/commandes` → `fb7cb45`

---

## Partie 3 — Codes HTTP et ressource introuvable (B)

**Travail**
- [x] `lire()` répond `404` en JSON si la commande n'existe pas
- [x] Créer `app/api/Reponse.php` (`ok()`, `erreur()`)
- [x] `notFound` renvoie du JSON pour les URL sous `/api`

**Vérification**
- [x] `curl -i http://localhost:8000/api/v1/commandes/99999` → `404` + JSON
- [x] `curl -i http://localhost:8000/api/v1/inconnu` → `404` + JSON
- [x] `curl -i http://localhost:8000/inconnu` → toujours la page 404 HTML

**Commit** : `feat(api): réponses d'erreur JSON` → `084a2bc`

---

## Partie 4 — Écriture : POST, PUT, DELETE (A pour les méthodes, B pour les routes)

**Travail**
- [x] A : `CommandeControllerV1::creer()` → `201` + en-tête `Location`, `400` si JSON invalide
- [x] A : `CommandeControllerV1::modifier($id)` → `200`, `400` si JSON invalide, `404` si absente
- [x] A : `CommandeControllerV1::supprimer($id)` → `204` sans corps, `404` si absente
- [x] B : routes `POST /commandes`, `PUT /commandes/@id`, `DELETE /commandes/@id` dans le groupe `/api/v1` de `app/api/routes.php`

**Travail : POST avec produits et statut** (dans `creer()`, sans toucher aux modèles)
- [ ] Format du corps : `{"idUser":3, "lignes":[{"idProduct":2,"quantite":3}], "statut":"validated"}` (`lignes` et `statut` facultatifs)
- [ ] Importer `use app\models\ProductModel;` dans `CommandeControllerV1.php`
- [ ] Après `create()`, pour chaque élément de `$data['lignes'] ?? []` :
  - [ ] récupérer le produit avec `(new ProductModel(Flight::db()))->getProduct((int) $ligne['idProduct'])`
  - [ ] ignorer la ligne (ou répondre `400`) si le produit n'existe pas
  - [ ] appeler `$modele->ajouterLigne($id, $produit['id'], (int) $ligne['quantite'], $produit['price'])` (le `total` est recalculé par le modèle)
- [ ] Après les lignes, si `statut` est fourni : `$modele->changerStatut($id, $data['statut'])`
- [ ] Garder l'en-tête `Location` et `Reponse::ok($modele->getById($id), 201)`

**Vérification**
- [ ] Création :
  ```bash
  curl -i -X POST http://localhost:8000/api/v1/commandes \
    -H "Content-Type: application/json" -d '{"idUser":3}'
  ```
  → `201`, en-tête `Location: /api/v1/commandes/<id>`, commande en JSON
- [ ] Création avec produits et statut (choisir un produit existant qui n'appartient pas au client :
  `sqlite3 app/database.sqlite "SELECT id, name, price, idUser FROM Ev_products WHERE deleted_at IS NULL LIMIT 5;"`) :
  ```bash
  curl -i -X POST http://localhost:8000/api/v1/commandes \
    -H "Content-Type: application/json" \
    -d '{"idUser":3,"lignes":[{"idProduct":2,"quantite":3}],"statut":"validated"}'
  ```
  → `201`, `total` = prix du produit × 3, `status` à `validated`
- [ ] La page web `/commandes/<id>` affiche les produits ajoutés
- [ ] Modification :
  ```bash
  curl -i -X PUT http://localhost:8000/api/v1/commandes/<id> \
    -H "Content-Type: application/json" -d '{"statut":"validated"}'
  ```
  → `200` et `status` à `validated`
- [ ] Suppression : `curl -i -X DELETE http://localhost:8000/api/v1/commandes/<id>` → `204` **sans corps**
- [ ] Après chaque appel, la page web `/commandes` montre le changement
- [ ] Pièges évités :
  - [x] JSON invalide sur POST → `400` (pas `200`)
  - [x] `PUT /api/v1/commandes/99999` → `404`
  - [x] `DELETE /api/v1/commandes/99999` → `404`
  - [ ] Deuxième DELETE sur la même commande → `404`

**Commit** : `feat(api): création, modification, suppression` → `e09aa85`

---

## Partie 5 — Validation et format d'erreur v1 (A)

**Travail**
- [ ] `OrderModel::valider(array $data): array` : `idUser` obligatoire et existant, `statut` parmi `OrderModel::STATUTS`
- [ ] L'appeler dans `creer()` et `modifier()` → `400` au format v1 `{ "erreur": "champ : message" }`
- [ ] Appeler **la même méthode** dans `OrderController` (formulaire web)

**Vérification**
- [ ] `curl -i -X POST .../api/v1/commandes -H "Content-Type: application/json" -d '{}'` → `400` + `{"erreur":"idUser : obligatoire"}`
- [ ] `curl -i -X POST .../api/v1/commandes -H "Content-Type: application/json" -d '{"idUser":999999}'` → `400` (plus de `500`)
- [ ] `curl -i -X PUT .../api/v1/commandes/<id> -H "Content-Type: application/json" -d '{"statut":"payee"}'` → `400` (plus de `500`)
- [ ] Le formulaire web refuse les mêmes données invalides

**Commit** : `feat(api): validation partagée`

---

## Partie 6 — Pourquoi versionner ? (B, relu par A)

**Travail**
- [x] Classer les 6 changements (compatible / cassant) avec une phrase de justification, section 3 du suivi

**Vérification**
- [x] Les 6 lignes du tableau sont remplies
- [ ] A a relu le classement

**Commit** : — (dans le suivi)

---

## Partie 7 — Version 2 (A : modèle et présentateur v1 ; B : v2)

**Travail**
- [x] B : `tests/v1.sh` (au moins 6 appels) écrit **avant** de toucher au modèle
- [ ] B : lancer `tests/v1.sh` et garder les réponses de référence
- [x] A : pagination et filtre dans le modèle, compatibles avec les appels existants (réutiliser `rechercher()` ou ajouter des paramètres facultatifs à `getAll()`) + comptage
- [ ] A : `app/api/v1/CommandePresenterV1.php`, appliqué dans `CommandeControllerV1` avec `array_map`
- [x] B : `app/api/v2/CommandePresenterV2.php` (`id` entier, `client`, `montant: {valeur: total, devise: "MGA"}`, `statut`, `date_commande: date('Y-m-d', created_at)`)
- [x] B : `app/api/v2/CommandeControllerV2.php` : enveloppe `{data, meta}`, `?page`, `?limite` (100 max), `?statut=`
- [ ] B : erreurs v2 `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` avec `OrderModel::valider()`
- [x] B : groupe `/api/v2` dans `app/api/routes.php`
- [x] B : `tests/v2.sh`

**Vérification**
- [x] `curl -s "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=validated"` → `{data, meta}` avec `meta.page`, `meta.limite`, `meta.total`
- [x] Dans `data` : `montant` est un objet `{valeur, devise}` et le champ date s'appelle `date_commande`
- [ ] Erreur v2 : un POST invalide sur `/api/v2/commandes` renvoie `{ "erreur": { "code", "message", "champs" } }`
- [ ] `curl -s http://localhost:8000/api/v1/commandes` inchangé
- [ ] `tests/v1.sh` relancé + `diff` avec la référence : **aucune différence** (section 5 du suivi remplie)

**Questions (dans le suivi)**
- [x] Pourquoi ne pas dupliquer le SQL entre v1 et v2 ?
- [x] Où modifier le code pour une nouvelle règle de validation ? Combien de fichiers ?
- [x] Quel changement du cahier aurait pu aller dans la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?

**Commit** : `feat(api): version 2`

---

## Partie 8 — Dépréciation de la v1 (A : middleware ; B : routes)

**Travail**
- [ ] A : `app/api/DeprecationMiddleware.php` (`Deprecation`, `Sunset`, `Link`)
- [ ] B : le passer en 3ᵉ argument du groupe `/api/v1` uniquement

**Vérification**
- [ ] `curl -i http://localhost:8000/api/v1/commandes | head -n 12` montre `Deprecation`, `Sunset`, `Link`
- [ ] `curl -i http://localhost:8000/api/v2/commandes | head -n 12` ne les montre **pas**
- [x] `curl -i http://localhost:8000/api/v9/commandes` → `404` + JSON
- [ ] `tests/v1.sh` relancé : seuls les corps sont comparés, aucune différence

**Commit** : `feat(api): dépréciation de la v1`

---

## Partie 9 — Documentation (B, relu par A)

**Travail**
- [x] `docs/API.md` : routes v1 et v2 (verbe, adresse, description, codes)
- [ ] Un exemple `curl` + réponse pour chaque route
- [x] Tableau des différences v1 / v2 (cahier de la partie 7, adapté à nos champs)
- [x] Calendrier : date de dépréciation de la v1 et `Sunset` (30/06/2027)
- [x] Conseil de migration v1 → v2 en 5 lignes maximum

**Vérification**
- [ ] A, sans regarder le code, utilise l'API avec `API.md` seul (au moins un GET, un POST et une erreur)

**Commit** : `docs(api): documentation v1 et v2`

---

## Partie 10 — Facultatif

- [ ] A : `GET /api` qui liste les versions et leur état (`stable`, `dépréciée`)
- [ ] A : en-tête `X-API-Version` sur toutes les réponses
- [ ] B : `openapi.yaml` minimal

---

## Livrables et critères de contrôle (fin de TP, A + B)

- [ ] Branche `etape-1-webservice` à jour, tag `v1.0-api` posé et poussé (`git tag v1.0-api && git push --tags`)
- [ ] Code conforme à l'organisation de la section 2 du sujet (`app/api/...`)
- [ ] `docs/API.md`, `tests/v1.sh`, `tests/v2.sh` présents
- [ ] `Suivi-TP-Webservice.md` rempli (avancement, preuves, exercice, questions, non-régression, difficultés, IA, répartition, bilan)
- [ ] Modèle partagé : aucun SQL dans les routes ni dans `app/api/`
  `grep -rnE "SELECT|INSERT|UPDATE|DELETE FROM|prepare\(|query\(" app/api` ne renvoie rien
- [ ] Codes HTTP : 200, 201, 204, 400, 404 vérifiés dans les parties 2 à 5
- [ ] v1 identique à son comportement d'origine, v2 conforme au cahier
- [ ] En-têtes de dépréciation sur la v1 uniquement
- [ ] Un commit par partie avec le message imposé

---

## Récapitulatif

| Partie | Responsable | Commit | Code fait | Vérifié | Relu par |
|--------|-------------|--------|-----------|---------|----------|
| 0 | A + B | — | ✔ | ✔ | |
| 1 | A | `8945865` | ✔ | en partie (pages web à voir) | B |
| 2 | B | `fb7cb45` | ✔ | ✔ | A |
| 3 | B | `084a2bc` | ✔ | ✔ | A |
| 4 | A (méthodes), B (routes) | `e09aa85` | ✔ (sur `ws/p4`, PR #35 non fusionnée) | erreurs seulement | B |
| 5 | A | | | | B |
| 6 | B | `29f2ecf` | ✔ | ✔ (relecture A à faire) | A |
| 7 | A + B | `d205015` | v2 ✔ ; présentateur V1 et `valider()` manquants | en partie | A + B |
| 8 | A + B | | | | B |
| 9 | B | `622825f` | ✔ (exemples curl incomplets) | | A |
| 10 | A + B | | | | |
