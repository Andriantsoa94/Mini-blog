# E-Varotra

Vitrine de produits en FlightPHP et SQLite.

## Prérequis

- PHP 8 avec les extensions `pdo_sqlite` et `fileinfo`
- Composer

## Lancer le projet

1. Récupérer le projet

   ```bash
   git clone https://github.com/Andriantsoa94/Mini-blog.git
   cd Mini-blog
   ```

2. Installer les dépendances

   ```bash
   composer install
   ```

3. Créer la configuration

   ```bash
   cp app/config/config_sample.php app/config/config.php
   ```

4. Créer la base (tables + données de démonstration)

   ```bash
   php database/init.php
   ```

5. Démarrer le serveur

   ```bash
   composer start
   ```

6. Ouvrir http://localhost:8000

## Comptes de test

| Nom | Mot de passe | Rôle |
|---|---|---|
| admin | admin1234 | admin |
| alice | alice1234 | client |
| bob | bob12345 | client |

## Commandes utiles

| Commande | Effet |
|---|---|
| `php database/init.php --force` | Recrée la base (efface tout). À lancer aussi après une modification de `database/schema.sql` : SQLite ne sait pas modifier une clé étrangère existante (ex. `Order.idUser` passé en `ON DELETE RESTRICT`) |
| `php tests/verifier-routes.php` | Vérifie que les routes sensibles sont protégées |

## En cas de problème

- **Port 8000 déjà utilisé** : `php -S localhost:8080 -t public`, puis ouvrir http://localhost:8080
- **« could not find driver »** : installer l'extension SQLite de PHP (`sudo apt install php-sqlite3`)
