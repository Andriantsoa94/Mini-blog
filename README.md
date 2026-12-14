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

## Comptes de démonstration

Créés par `database/seed.sql`. Les adresses utilisent le domaine `.test`, réservé : aucun e-mail ne peut partir vers une vraie boîte.

| Nom | Mot de passe | Rôle | Adresse e-mail | Adresse vérifiée |
|---|---|---|---|---|
| admin | admin1234 | admin | admin@evarotra.test | oui |
| alice | alice1234 | client | alice@evarotra.test | oui |
| bob | bob12345 | client | bob@evarotra.test | oui |
| carol | carol1234 | client | carol@evarotra.test | **non** : montre l'accès limité et le renvoi du lien |

## Envoi des e-mails (simulé)

Il n'y a pas de serveur SMTP : la classe `app/utils/Mailer.php` ajoute chaque e-mail (date, destinataire, sujet, texte avec le lien) à la fin du fichier `app/log/mails.log`. Ce dossier est ignoré par git.

E-mails envoyés :

| Moment | Lien | Validité |
|---|---|---|
| Mot de passe oublié (`/mot-de-passe-oublie`) | `/reinitialiser/<jeton>` | 30 min, une seule fois |
| Inscription | `/verifier-email/<jeton>` | 24 h, une seule fois |
| Changement d'adresse sur `/profil` (envoyé à la nouvelle adresse) | `/verifier-email/<jeton>` | 24 h, une seule fois |
| « Renvoyer le lien » sur `/profil` (3 envois par 15 min) | `/verifier-email/<jeton>` | 24 h, une seule fois |

Pour lire le dernier e-mail et ouvrir son lien :

```bash
tail -n 15 app/log/mails.log
```

Seul le hachage SHA-256 du jeton est enregistré en base : le lien en clair n'existe que dans ce fichier.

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
