# Documentation API Commandes (v1 et v2)

Base locale : `http://localhost:8000` (sans jeton d'authentification web sur `/api/v1` et `/api/v2`).

## Routes v1 (dépréciée — `Sunset: 30/06/2027`)

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| `GET` | `/api/v1/commandes` | Liste des commandes | `200` |
| `GET` | `/api/v1/commandes/{id}` | Détail d'une commande | `200`, `404` |
| `POST` | `/api/v1/commandes` | Créer une commande (`{"idUser": 2}`) | `201`, `400` |
| `PUT` | `/api/v1/commandes/{id}` | Changer le statut (`{"statut": "validated"}`) | `200`, `400`, `404` |
| `DELETE` | `/api/v1/commandes/{id}` | Suppression logique | `204`, `404` |

```bash
curl -s http://localhost:8000/api/v1/commandes/1
# {"id":1,"idUser":2,"status":"validated","total":465000,"created_at":1797325534,"client":"alice"}
```

## Routes v2 (recommandée)

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| `GET` | `/api/v2/commandes?page=1&limite=10&statut=` | Liste paginée (`limite` max `100`) et filtrable | `200`, `400` |
| `GET` | `/api/v2/commandes/{id}` | Détail formaté dans `{ "data": ... }` | `200`, `404` |

```bash
curl -s "http://localhost:8000/api/v2/commandes?statut=validated&page=1&limite=5"
# {"data":[{"id":1,"client":"alice","montant":{"valeur":465000,"devise":"MGA"},"statut":"validated","date_commande":"2026-12-15"}],"meta":{"page":1,"limite":5,"total":2,"total_pages":1}}
```

## Différences v1 / v2

| Aspect | v1 | v2 |
|---|---|---|
| Enveloppe liste | Tableau brut `[...]` | `{ "data": [...], "meta": { page, limite, total, total_pages } }` |
| Montant | Nombre `total` | Objet `montant: { "valeur": ..., "devise": "MGA" }` |
| Date | Timestamp `created_at` | Chaîne `date_commande` (`AAAA-MM-JJ`) |
| Statut | `status` | `statut` |
| Erreurs | `{ "erreur": "..." }` | `{ "erreur": { "code", "message", "champs" } }` |

## Calendrier & migration v1 → v2

- **Dépréciation v1** : en-têtes `Deprecation: true` et `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` (retrait le **30/06/2027**).
- **Migration (5 lignes)** :
  1. Remplacer `/api/v1/` par `/api/v2/` dans les appels HTTP.
  2. Lire la liste dans `reponse.data` et la pagination dans `reponse.meta`.
  3. Remplacer `total` par `montant.valeur`, `status` par `statut` et `created_at` par `date_commande`.
  4. Adapter le parseur d'erreurs vers `erreur.code`, `erreur.message` et `erreur.champs`.
  5. Utiliser `?page=`, `?limite=` et `?statut=` pour paginer/filtrer côté serveur.
