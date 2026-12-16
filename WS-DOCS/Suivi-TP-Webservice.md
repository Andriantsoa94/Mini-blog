# Suivi — TP Webservices REST avec versions

**Binôme** : 4320 - 4329
**Classe / promotion** : S5 - P18
**Dépôt Git** : https://github.com/Andriantsoa94/Mini-blog

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 10| 0a9ebe42|
| 1 | Isoler le modèle | Fait | 15| 8945865 |
| 2 | Première route API v1 | Fait | 20 | fb7cb45 |
| 3 | Codes HTTP et erreurs JSON | Fait | 15 | 084a2bc |
| 4 | POST, PUT, DELETE | En cours | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | Fait | 15 | 29f2ecf |
| 7 | Version 2 | Fait | 35 | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | Fait | 20 | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
$ curl -s -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Content-Type: application/json

[{"id":2,"idUser":1,"status":"validated","total":85000,"created_at":1796461534,"client":"admin"},{"id":1,"idUser":2,"status":"validated","total":465000,"created_at":1797325534,"client":"alice"}]
```

### Partie 3 — 404 JSON

```
$ curl -s -i http://localhost:8000/api/v1/commandes/99999
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Commande introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
$ curl -s -i "http://localhost:8000/api/v2/commandes?statut=validated&page=1&limite=5"
HTTP/1.1 200 OK
Content-Type: application/json

{"data":[{"id":1,"client":"alice","montant":{"valeur":465000,"devise":"MGA"},"statut":"validated","date_commande":"2026-12-15"},{"id":2,"client":"admin","montant":{"valeur":85000,"devise":"MGA"},"statut":"validated","date_commande":"2026-12-05"}],"meta":{"page":1,"limite":5,"total":2,"total_pages":1}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Les clients existants ignorent les champs supplémentaires qu'ils ne lisent pas. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Un client qui lit `date_cmd` reçoit `undefined`/clé absente. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type passe de nombre à objet, ce qui casse les calculs côté client. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Les appels existants sans `?statut=` gardent exactement le même comportement. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Un client qui itère directement sur la racine du tableau échoue. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Un client qui attend `200` + `[]` traite la réponse comme une erreur. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]` avec le code `200` et `Content-Type: application/json` : c'est un tableau JSON vide tout à fait valide (et non une erreur `404`).

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Les deux versions appellent le même modèle `OrderModel` (`getAll()`, `rechercher()`, `getById()`) ; seul le formatage JSON change dans `CommandePresenterV2`.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans `OrderModel` (et `OrderModel::STATUTS` / future méthode `valider()`), soit 1 seul fichier partagé par le web, la v1 et la v2.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le paramètre facultatif `?statut=` était rétrocompatible, mais nous l'avons réservé à la v2 pour figer la v1 et garder une frontière claire entre les deux contrats.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | oui | |
| Un élément | oui | |
| Élément inexistant (404) | oui | |
| Création | oui | |
| Validation (400) | oui | |
| Suppression | oui | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 1 | Nous avions d'abord créé une table `commandes` copiée du sujet, alors que notre application a déjà sa table `"Order"`, utilisée par les pages web. | Nous avons adapté le TP à notre schéma : la table `commandes` a été retirée et nous réutilisons `OrderModel`, où le SQL était déjà isolé. Nous avons seulement ajouté `supprimer()`, une suppression douce via `deleted_at`. |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 0 | IA | Répartir le TP entre les deux membres et faire une todo list | Adaptée (la ressource est passée de `commandes` à `"Order"`) | Lecture |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.


---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| A (ETU 4320) | 1 (isolation modèle, `supprimer()`), 4, 5, 8 | Relecture des routes et v2 |
| B (ETU 4329) | 2, 3, 6, 7 (v2), 9 (`docs/API.md`), `tests/v1.sh` et `tests/v2.sh` | Relecture `OrderModel::supprimer()` |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


