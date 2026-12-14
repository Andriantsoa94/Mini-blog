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
| carol | carol1234 | client (adresse non vérifiée) |

## Commandes utiles

| Commande | Effet |
|---|---|
| `php database/init.php --force` | Recrée la base (efface tout). À lancer aussi après une modification de `database/schema.sql` : SQLite ne sait pas modifier une clé étrangère existante (ex. `Order.idUser` passé en `ON DELETE RESTRICT`) |
| `php tests/verifier-routes.php` | Vérifie que les routes sensibles sont protégées |
| `php tests/verifier-reinitialisation.php` | Teste, sur une base temporaire, le mot de passe oublié (jeton expiré, déjà utilisé, demandes rapprochées) et l'unicité des e-mails |
| `php tests/verifier-listes.php [N]` | Remplit une base temporaire de N lignes (10 000 par défaut) et chronomètre les listes paginées |
| `php tests/verifier-tracabilite.php` | Journal réservé à l'admin, changements de statut interdits refusés sans trace dans l'historique |
| `php tests/verifier-corbeille.php` | Corbeille : 403 pour un non-admin, client restauré avec ses produits et ses images, suppression définitive refusée s'il a des commandes, une ligne de journal par action |
| `php tests/verifier-preferences.php` | Préférences : valeurs par défaut, enregistrées en base et retrouvées dans une nouvelle session, langue inconnue refusée, mêmes clés dans `fr.php` et `en.php` |
| `php scripts/ui-guard.php` | Contrôle la navigation et les retours à l'utilisateur |
| `php scripts/form-guard.php --check` | Contrôle la validation des formulaires |
| `php scripts/soft-delete-guard.php` | Vérifie qu'aucun `DELETE` physique n'existe hors de la corbeille |
| `php scripts/dashboard-check.php` | Compare les totaux du tableau de bord à ceux de la liste des commandes |

Chaque audit doit afficher 0 anomalie avant un commit.

## En cas de problème

- **Port 8000 déjà utilisé** : `php -S localhost:8080 -t public`, puis ouvrir http://localhost:8080
- **« could not find driver »** : installer l'extension SQLite de PHP (`sudo apt install php-sqlite3`)
