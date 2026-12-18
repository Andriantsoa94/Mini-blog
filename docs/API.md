# Documentation API Commandes (v1 et v2)

Base locale : `http://localhost:8000` (sans jeton d'authentification web sur `/api/v1` et `/api/v2`).

## Corps JSON (POST et PUT)

| Champ | Obligatoire | Valeur |
|---|---|---|
| `client` | Oui | Nom du client |
| `montant` | Oui | Nombre ≥ 0 |
| `statut` | Oui | `draft`, `validated`, `delivered` ou `cancelled` |
| `date` | Oui | `AAAA-MM-JJ` |
| `idUser` | En création | Identifiant du client |
| `lignes` | Non | `[{"idProduct": 2, "quantite": 3}]` |

## Routes v1 (dépréciée — `Sunset: 30/06/2027`)

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| `GET` | `/api/v1/commandes` | Liste des commandes | `200` |
| `GET` | `/api/v1/commandes/{id}` | Détail d'une commande | `200`, `404` |
| `POST` | `/api/v1/commandes` | Créer une commande | `201`, `400` |
| `PUT` | `/api/v1/commandes/{id}` | Modifier le statut et les lignes | `200`, `400`, `404` |
| `DELETE` | `/api/v1/commandes/{id}` | Suppression logique | `204`, `404` |

```bash
curl -s http://localhost:8000/api/v1/commandes
```

```http
HTTP/1.1 200 OK

[{"id":12,"idUser":3,"status":"validated","total":255000,"created_at":1797399572,"client":"bob"}]
```

```bash
curl -s http://localhost:8000/api/v1/commandes/5
```

```http
HTTP/1.1 200 OK

{"id":5,"idUser":5,"status":"validated","total":145000,"created_at":1797186900,"client":"Andriantsoa"}
```

```bash
curl -s -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" \
  -d '{"idUser":3,"client":"bob","montant":0,"statut":"validated","date":"2026-12-15","lignes":[{"idProduct":2,"quantite":3}]}'
```

```http
HTTP/1.1 201 Created

{"id":22,"idUser":3,"status":"validated","total":255000,"created_at":1797539963,"client":"bob"}
```

```bash
curl -s -X PUT http://localhost:8000/api/v1/commandes/5 -H "Content-Type: application/json" \
  -d '{"client":"Andriantsoa","montant":0,"statut":"validated","date":"2026-12-15","lignes":[{"idProduct":2,"quantite":3}]}'
```

```http
HTTP/1.1 200 OK

{"id":5,"idUser":5,"status":"validated","total":255000,"created_at":1797186900,"client":"Andriantsoa"}
```

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/5
```

```http
HTTP/1.1 204 No Content
```

## Routes v2 (recommandée)

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| `GET` | `/api/v2/commandes?page=1&limite=10&statut=` | Liste paginée (`limite` max `100`) et filtrable | `200`, `400` |
| `GET` | `/api/v2/commandes/{id}` | Détail formaté dans `{ "data": ... }` | `200`, `404` |
| `POST` | `/api/v2/commandes` | Créer une commande | `201`, `400` |

```bash
curl -s "http://localhost:8000/api/v2/commandes?statut=validated&page=1&limite=2"
```

```http
HTTP/1.1 200 OK

{"data":[{"id":12,"client":"bob","montant":{"valeur":255000,"devise":"MGA"},"statut":"validated","date_commande":"2026-12-16"}],"meta":{"page":1,"limite":2,"total":4,"total_pages":2}}
```

```bash
curl -s http://localhost:8000/api/v2/commandes/5
```

```http
HTTP/1.1 200 OK

{"data":{"id":5,"client":"Andriantsoa","montant":{"valeur":145000,"devise":"MGA"},"statut":"validated","date_commande":"2026-12-13"}}
```

```bash
curl -s -X POST http://localhost:8000/api/v2/commandes -H "Content-Type: application/json" \
  -d '{"idUser":3,"client":"bob","montant":0,"statut":"validated","date":"2026-12-15","lignes":[{"idProduct":2,"quantite":3}]}'
```

```http
HTTP/1.1 201 Created

{"data":{"id":23,"client":"bob","montant":{"valeur":255000,"devise":"MGA"},"statut":"validated","date_commande":"2026-12-17"}}
```

## Différences v1 / v2

| Aspect | v1 | v2 |
|---|---|---|
| Enveloppe liste | Tableau brut `[...]` | `{ "data": [...], "meta": { page, limite, total, total_pages } }` |
| Montant | Nombre `total` | Objet `montant: { "valeur": ..., "devise": "MGA" }` |
| Date | Timestamp `created_at` | Chaîne `date_commande` (`AAAA-MM-JJ`) |
| Statut | `status` | `statut` |
| Pagination | Aucune | `?page=1&limite=10` + `meta` |
| Filtre | Aucun | `?statut=validated` |
| Erreurs | `{ "erreur": "..." }` | `{ "erreur": { "code", "message", "champs" } }` |
| Modification / suppression | `PUT`, `DELETE` | Non disponibles |

## Calendrier & migration v1 → v2

- **Dépréciation v1** : le **17/12/2026** (en-tête `Deprecation: true`).
- **Retrait v1** : le **30/06/2027** (en-tête `Sunset: Wed, 30 Jun 2027 23:59:59 GMT`).
- **Migration (5 lignes)** :
  1. Remplacer `/api/v1/` par `/api/v2/` dans les appels HTTP.
  2. Lire la liste dans `reponse.data` et la pagination dans `reponse.meta`.
  3. Remplacer `total` par `montant.valeur`, `status` par `statut` et `created_at` par `date_commande`.
  4. Adapter le parseur d'erreurs vers `erreur.code`, `erreur.message` et `erreur.champs`.
  5. Utiliser `?page=`, `?limite=` et `?statut=` pour paginer/filtrer côté serveur.
