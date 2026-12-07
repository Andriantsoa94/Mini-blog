# Présentation du projet — Mini-Blog « E-Varotra »

> Documentation technique : à quoi sert l'application, comment elle est construite,
> comment l'installer et comment chaque partie fonctionne.
> Voir aussi : [cahier des charges](cahier-des-charges.md) · [suivi d'avancement](../Flightphp-Avancement-20260712.md)

---

## 1. Le projet en bref

**E-Varotra** (« varotra » signifie *commerce* en malgache) est un **mini-blog** écrit en PHP
avec le micro-framework **FlightPHP**. Des membres publient de courts billets qui
présentent un produit : un titre, une image et un prix en ariary (Ar). Tout le monde
peut lire les billets. Les membres gèrent les leurs et un administrateur gère l'ensemble.

| | |
|---|---|
| Équipe | ETU 4320 (Andriantsoa94), ETU 4085 |
| Établissement | ITUniversity, cours de Rojo RABENANAHARY |
| Dépôt | https://github.com/Andriantsoa94/Mini-blog/ |
| Langage | PHP 8.3 |
| Framework | FlightPHP v3 (squelette « robust ») |
| Base de données | SQLite, accès par PDO |

### Ce que l'on peut faire aujourd'hui

| Qui | Actions |
|---|---|
| **Visiteur** | Voir la liste des billets, lire un billet, créer un compte, se connecter |
| **Membre** (`client`) | Tout ce que fait le visiteur, plus : publier un billet, modifier ou supprimer **ses** billets, se déconnecter |
| **Administrateur** (`admin`) | Tout ce que fait le membre, plus : modifier ou supprimer **tous** les billets, voir la liste des utilisateurs |

---

## 2. Installation et lancement

Prérequis : PHP 8.x avec l'extension `pdo_sqlite` (vérifier avec `php -m`) et Composer.

```bash
git clone https://github.com/Andriantsoa94/Mini-blog.git
cd Mini-blog
composer install                                        # installe FlightPHP dans vendor/
cp app/config/config_sample.php app/config/config.php   # configuration locale (non versionnée)
php database/init.php                                   # crée app/database.sqlite depuis database/base.sql
php database/seed.php                                   # ajoute les comptes de démonstration
composer start                                          # serveur sur http://localhost:8000
```

### Comptes de démonstration (créés par `seed.php`)

| Nom | Mot de passe | Rôle | Billets |
|---|---|---|---|
| `admin` | `admin1234` | administrateur | 0 |
| `alice` | `alice1234` | membre | 2 |
| `bob` | `bob12345` | membre | 1 |

Les 10 billets de `base.sql` n'ont pas d'auteur (`idUser = NULL`). Ce sont les billets
« de la boutique » : seul l'administrateur peut les modifier.

### Scripts utiles

| Commande | Effet |
|---|---|
| `php database/init.php --force` | Recrée la base. **Toutes les données sont effacées.** |
| `php database/init.php autre.sqlite` | Crée la base à un autre endroit |
| `php database/promouvoir-admin.php <nom>` | Donne le rôle administrateur à un compte existant |
| `DB_FILE=chemin.sqlite php database/seed.php` | Remplit une autre base |

---

## 3. Organisation du code

Le projet suit le modèle **MVC** (Modèle, Vue, Contrôleur) proposé par le squelette FlightPHP.

```
Mini-blog/
├── public/                  Seul dossier visible depuis le navigateur
│   ├── index.php            Point d'entrée unique : charge app/config/bootstrap.php
│   ├── styles.css           Feuille de style
│   └── images/              Images des billets
├── app/
│   ├── config/
│   │   ├── bootstrap.php    Démarre l'application (autoload, config, services, routes)
│   │   ├── config.php       Configuration locale : chemin de la base, secrets (ignoré par git)
│   │   ├── services.php     Enregistre la connexion PDO (Flight::db()), les vues, le débogueur
│   │   └── routes.php       Toutes les adresses de l'application et leurs protections
│   ├── controllers/         Reçoivent la requête, valident, appellent le modèle, choisissent la vue
│   │   ├── LoginController.php    Inscription, connexion, déconnexion, session
│   │   ├── ProductController.php  Liste, détail, création, modification, suppression des billets
│   │   └── AdminController.php    Liste des utilisateurs
│   ├── models/              Seuls fichiers qui écrivent du SQL (requêtes préparées)
│   │   ├── LoginModel.php   Utilisateurs et tentatives de connexion
│   │   └── ProductModel.php Billets (table Ev_products)
│   ├── middlewares/         Contrôles exécutés AVANT le contrôleur
│   │   ├── SecurityHeadersMiddleware.php  En-têtes de sécurité HTTP (CSP, X-Frame-Options…)
│   │   ├── AuthMiddleware.php             Connexion obligatoire, expiration de session
│   │   └── AdminMiddleware.php            Rôle administrateur obligatoire (sinon 403)
│   ├── utils/
│   │   ├── Role.php         Seul endroit où les rôles sont définis (1 = admin, 2 = client)
│   │   └── Droits.php       Règles de droits par action (qui peut modifier quel billet)
│   └── views/               Pages HTML en PHP
│       ├── partials/        En-tête (menu) et pied de page communs
│       ├── liste.php        Accueil : cartes des billets
│       ├── produit.php      Détail d'un billet
│       ├── produit_form.php Formulaire de création et de modification
│       ├── login.php, register.php
│       ├── admin_utilisateurs.php
│       └── 403.php, 404.php Pages d'erreur
├── database/
│   ├── base.sql             Schéma des tables et billets de départ
│   ├── init.php             Crée la base SQLite
│   ├── seed.php             Comptes et billets de démonstration
│   └── promouvoir-admin.php Promotion d'un compte en administrateur
├── docs/                    Documentation (ce fichier, cahier des charges)
└── composer.json            Dépendances et commande `composer start`
```

---

## 4. Le chemin d'une requête

Exemple : un membre modifie son billet n° 12.

```
Navigateur ──POST /produit/12/modifier──▶ public/index.php
                                            │
                                            ▼
                                   app/config/bootstrap.php
                                            │
                                            ▼
                                   routes.php trouve la route
                                            │
                 ┌──────────────────────────┼───────────────────────────┐
                 ▼                          ▼                           ▼
     SecurityHeadersMiddleware      AuthMiddleware               (pas d'AdminMiddleware
     ajoute les en-têtes            connecté ? session expirée ?  sur cette route)
                                    relit l'utilisateur en base
                                            │
                                            ▼
                         ProductController::modifier(12)
                         1. charge le billet  → 404 s'il n'existe pas
                         2. Droits::peutModifierProduit() → 403 s'il appartient à un autre
                         3. valide les champs → réaffiche le formulaire avec l'erreur
                         4. ProductModel::update()  (requête SQL préparée)
                                            │
                                            ▼
                         Redirection vers /produit/12  ──▶ le navigateur affiche le billet
```

En résumé : **navigateur → route → middlewares → contrôleur → modèle → vue (ou redirection)**.

---

## 5. La base de données

Fichier : `app/database.sqlite`, créé à partir de `database/base.sql`. Il n'est pas versionné
car il contient les comptes.

```
role (id, libelle)
  ▲ 1
  │
  │ n
user (id, idType → role.id, nom UNIQUE, pwd)          tentative_connexion (id, nom, ip, date_tentative)
  ▲ 1
  │
  │ n  (idUser NULL = billet de la boutique)
Ev_products (id, name, price, image, idUser → user.id)
```

| Table | Rôle |
|---|---|
| `role` | Les deux rôles. Les ids sont fixés et identiques à `app/utils/Role.php` |
| `user` | Les comptes. Le mot de passe est stocké **haché** (`pwd`) |
| `Ev_products` | Les billets, avec leur auteur (`idUser`) |
| `tentative_connexion` | Les échecs de connexion, pour bloquer la force brute |

---

## 6. Règles de travail

- Une **branche par fonctionnalité**, fusionnée dans `dev`, puis dans `main` quand l'application fonctionne.
- **Messages de commit en français**, à l'infinitif et décrivant le but,
  par exemple : « Vérifier la propriété du produit avant modification ou suppression ».
- Ne jamais versionner `vendor/`, `app/config/config.php` ni `app/database.sqlite`.
