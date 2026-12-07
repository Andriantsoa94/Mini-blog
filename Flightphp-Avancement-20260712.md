# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Andriantsoa94 |
| ETU 1 (numéro étudiant du membre 1) | 4320 |
| Membre 2 (nom, prénom) | Mahefa-Jean (Absent)  |
| ETU 2 (numéro étudiant du membre 2) | 4085 (Binome n'a pas contribuer a la projet meme en acceptant l'invitation sur gitHub) |
| Contexte choisi (gargote, papeterie, autre) | Mini-Blog |
| Nom du projet | E-Varotra |
| Adresse du dépôt Git | https://github.com/Andriantsoa94/Mini-blog/ |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | En cours | 4 Dec 2026 |
| 2 | Environnement installé | Terminé | 6 Dec 2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 6 Dec 2026 |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | … |
| 5 | Modèle de données et base SQLite | Terminé | 6 Dec 2026 |
| 6 | Première entité de bout en bout (clients) | À faire |  |
| 7 | Authentification et rôles | Terminé | 6 Dec 2026|
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [ ] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** 

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.3.6)
- [x] Composer installé (version : 8.0)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ :  squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

->  Par exemple login : du navigateur par une methode post on va a route.php puis route.php appelle le controlleur et puis le controlleur retourne dans la page de login si il y a erreur et dans l'accueil si il y a pas erreur

---

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres
- [ ] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir la liste des produits (recherche, tri, prix, pages) — `/` | |  | — |  |
| Voir la fiche d'un produit — `/produit/{id}` | |  | — |  |
| Lire l'API — `GET /api/produits`, `GET /api/produits/{id}` ||  | — | |
| Créer un compte / se connecter — `/register`, `/login` || — | — | — |
| Se déconnecter — `/logout` | — |  | — | |
| Ajouter un produit — `/produits/nouveau`, `POST /api/produits` |  (redirigé vers `/login`, API : 401) |  (il en devient propriétaire) | — |  |
| Voir  Mes produits  — `/mes-produits` |  (redirigé vers `/login`) |  (les siens) | — |  (les siens) |
| Modifier un produit — `/produit/{id}/modifier` |  (redirigé vers `/login`) |  les siens seulement (sinon 403) | — |  tous |
| Supprimer un produit — `/produit/{id}/supprimer`, `DELETE /api/produits/{id}` |  (redirigé vers `/login`, API : 401) |  les siens seulement (sinon 403) | — |  tous |
| Voir la liste des utilisateurs — `/admin/utilisateurs` |  (redirigé vers `/login`) |  (403) | — | |
| Changer le rôle d'un compte | |  (le rôle est fixé par le serveur à l'inscription) | — |  dans l'interface (script `database/promouvoir-admin.php`) |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| **Authentification** : pourquoi ne jamais stocker un mot de passe en clair ? | Si la base fuit, tous les mots de passe sont lisibles, et souvent réutilisés ailleurs. On stocke un hash lent et salé. Projet password_hash() | OWASP Password Storage |
| Piège : jeton sans expiration | Un jeton volé resterait valable pour toujours. Projet : session de 30 min, régénérée à la connexion. | OWASP Session Management |
| Piège : erreur trop précise | Elle révèle quels comptes existent. Projet : « Nom ou mot de passe incorrect » (l'inscription révèle encore les noms pris). | OWASP Authentication|
| Piège : aucune limite de tentatives | Porte ouverte à la force brute. Projet : 5 échecs = blocage de 15 min. | OWASP Brute Force|
| Piège : secret JWT dans le code | Avec le secret, on peut forger un jeton admin. Projet : pas de JWT, secrets hors de git. | OWASP JWT |
| Non faits : mot de passe oublié, vérification e-mail | Nécessitent un champ e-mail et l'envoi de mails : absents du projet. | OWASP Forgot Password |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

| Entité | Clés | Contraintes | Suppression |
|---|---|---|---|
| `role` | `id` | `libelle` obligatoire. Ids fixes (1 = admin, 2 = client), identiques à `Role.php` | Aucune (table fixe) |
| `user` | `id`, `idType` → `role.id` | `nom` unique, `pwd` = hash obligatoire | Aucune route de suppression |
| `Ev_products` | `id`, `idUser` → `user.id` | `idUser` NULL = produit de la boutique. Prix > 0 et image vérifiés en PHP | Physique (`DELETE`), pas de suppression logique |
| `tentative_connexion` | `id` | Pas de clé étrangère : on compte aussi les essais sur des noms inexistants | Effacées après une connexion réussie |

- Clés primaires `INTEGER AUTOINCREMENT` partout.
- ⚠️ SQLite n'applique les clés étrangères que si `PRAGMA foreign_keys = ON` est exécuté à chaque connexion. Il est dans `base.sql`, mais pas dans la connexion PDO de l'application.

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | … | … |
| Pagination | [x] | 6 Dec 2026 | ETU004320 |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [x] | 6 Dec 2026 | ETU004320 |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [x] | … | ETU004320 |
| Suppression avec confirmation | [] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Pour l'organisation du code on a bien separer les modeles vues controller , les erreurs dans les controlleurs, validation encore a voir

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 6 Dec 2026 | ETU004320 |
| Connexion avec mot de passe haché | [x] | 6 Dec 2026 | ETU004320 |
| Déconnexion | [x] | 6 Dec 2026 | ETU004320 |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Test a venir

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …
Pas de style pour l'instant
---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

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
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
