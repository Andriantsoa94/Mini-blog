# Note de recherche — E-Varotra

> Binôme : Andriantsoa94 (ETU 4320) · Katsuexe (ETU 4329)
> Mise à jour : 13/12/2026 (ajout du niveau 3 : sections 8 à 11)
>
> Pour chaque piste : la question, ce que disent les sources, ce que le projet applique (avec
> l'endroit du code), et la source consultée. Les numéros entre crochets renvoient à la
> liste des sources en fin de document. Le détail piège par piège se trouve dans
> [`pieges-evites.md`](pieges-evites.md).

---

## 1. Authentification

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Pourquoi ne jamais stocker un mot de passe en clair ? | Si la base fuit, tous les mots de passe sont lisibles, et ils sont souvent réutilisés sur d'autres sites. On stocke un hachage **lent et salé** (bcrypt, Argon2) : on ne peut que le comparer, pas le relire. | `password_hash(..., PASSWORD_DEFAULT)` dans `ClientModel` et `ProfilModel`, vérification avec `password_verify()`. | [1] [2] |
| Comment limiter la force brute ? | Compter les échecs et bloquer temporairement après un seuil, sans bloquer le compte pour toujours (sinon n'importe qui peut bloquer un utilisateur). | 5 échecs par couple nom + IP ⇒ blocage de 15 min (`LoginController::MAX_TENTATIVES`, table `tentative_connexion`). Les tentatives sont effacées après une connexion réussie. | [3] |
| Quel message d'erreur à la connexion ? | Un message unique pour « nom inconnu » et « mauvais mot de passe », sinon on révèle quels comptes existent. | « Nom ou mot de passe incorrect. » — limite connue : l'inscription signale encore un nom déjà pris. | [3] |
| Pourquoi régénérer l'identifiant de session ? | Contre la **fixation de session** : un attaquant qui connaît l'identifiant avant la connexion ne doit pas pouvoir le réutiliser après. | `session_regenerate_id(true)` à la connexion (`LoginController`). | [4] [5] |
| Comment protéger le cookie de session ? | `HttpOnly` (illisible en JavaScript), `Secure` (HTTPS seulement), `SameSite` (limite l'envoi depuis un autre site). Un jeton doit **expirer**. | `httponly`, `secure` si HTTPS, `samesite=Lax`. Jeton `auth_token` aléatoire (`random_bytes(32)`), stocké **haché** (SHA-256) en base, valable 30 min, révocable (`revoked_at`). | [4] [6] |
| Mot de passe oublié, vérification de l'e-mail | Voir la section 8 (niveau 3). | Réalisés au niveau 3, partie 1. | [30] |

## 2. Autorisation et rôles

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Où contrôler les droits ? | **Toujours côté serveur**, à chaque requête. Cacher un bouton n'est pas une protection. | Middlewares `AuthMiddleware`, `AdminMiddleware`, `ApiAuthMiddleware` sur les routes (`app/config/routes.php`), plus `Droits.php` dans les contrôleurs. | [7] |
| Accès aux données d'autrui par l'identifiant (IDOR) | Changer `/commande/12` en `/commande/13` ne doit rien donner : on vérifie que la ressource appartient à l'utilisateur. | Un client qui ouvre la commande d'un autre reçoit `403`. | [8] |
| Rôle envoyé par le client | Ne jamais lire le rôle depuis un formulaire : le serveur le fixe. | Rôle imposé à `client` à l'inscription ; `role`/`idType` refusé en `403` dans `ProfilController`, liste blanche dans `FormGuard`. | [7] |
| Route d'API oubliée | Une API doit être protégée comme les pages ; elle répond par un code HTTP, pas une redirection. | `ApiAuthMiddleware` ⇒ `401` JSON si non connecté. | [7] |

## 3. Formulaires et sécurité des entrées

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Validation côté client ou serveur ? | Le client sert au confort ; seul le serveur fait foi (le client se contourne). Valider par **liste blanche** : type, longueur, format. | Règles centralisées dans `FormGuard` / `form_norms.php`, appliquées au serveur ; le détail est dans le suivi (étape 4). | [9] |
| Injection SQL | Requêtes **préparées** avec paramètres liés. Ce qui ne peut pas être un paramètre (nom de colonne de tri) passe par une liste blanche. | PDO `prepare()` + `bindValue()` partout ; tri via `TRIS` dans `ProductModel`, `OrderModel`, `ClientModel` ; jokers `LIKE` échappés. | [10] [11] |
| Faille XSS | Échapper toute donnée affichée selon le contexte, et ajouter une politique CSP comme seconde barrière. | Échappement automatique de Twig ; en-tête `Content-Security-Policy` avec nonce (`SecurityHeadersMiddleware`). | [12] [13] [14] |
| Requêtes forgées (CSRF) | Un jeton secret lié à la session dans chaque formulaire `POST`, vérifié au serveur. `SameSite` aide mais ne suffit pas seul. | `CsrfMiddleware` + `Csrf::champ()` ; jeton par formulaire, à usage unique, comparé avec `hash_equals()` (`FormGuard::verifierJeton`). | [15] |
| Double envoi | Désactiver le bouton à l'envoi **et** refuser un jeton déjà consommé côté serveur. Rediriger après un `POST` (motif PRG) pour que F5 ne renvoie pas le formulaire. | Bouton désactivé (`public/js/form-guard.js`), jeton à usage unique, redirection après chaque `POST`. | [15] [16] |
| Envoi d'images | Vérifier le vrai type du fichier (pas seulement l'extension), limiter la taille, renommer le fichier. | `app/utils/ImageUpload.php`. | [17] |

## 4. Données : modèle, suppression et intégrité

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Clés étrangères dans SQLite | SQLite ne les applique que si `PRAGMA foreign_keys = ON` est exécuté **à chaque connexion**. | Exécuté dans `app/config/services.php` à l'ouverture de la base (framework Flight [20]). | [18] [20] |
| Contraintes en base | Les règles métier simples (prix > 0, statut connu) se mettent aussi en `CHECK` : la base refuse une donnée invalide même si le code oublie de la vérifier. | `CHECK (price > 0)`, `CHECK (quantity > 0)`, `CHECK (status IN (...))` dans `schema.sql`. | [19] |
| Prix unitaire copié dans la ligne | Une commande est un historique : si le prix du produit change, l'ancienne commande doit garder le prix payé. | `OrderLine.unit_price` copié à l'ajout ; total recalculé avec `SUM(quantity * unit_price)`. | [0] |
| Suppression logique ou définitive ? | La suppression logique (`deleted_at`) permet de restaurer et garde les liens ; la définitive doit dire quoi faire des données liées (bloquer, détacher, cascade). | `deleted_at` sur produits, catégories, clients, commandes ; corbeille admin ; `ON DELETE SET NULL` / `CASCADE` / `RESTRICT` choisis table par table (voir suivi, étape 5). | [18] |

## 5. Listes : tri, recherche, pagination

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Tout charger ou paginer ? | Paginer **en SQL** (`LIMIT`/`OFFSET`) : le navigateur ne reçoit qu'une page, et le tri porte sur toutes les données, pas seulement la page affichée. `OFFSET` devient lent sur de très grands volumes (pagination par clé possible). | `rechercher()` dans les modèles ; test de volume `tests/verifier-listes.php`. | [11] [21] |
| Recherche à chaque frappe | Attendre que l'utilisateur ait fini de taper (**debounce**) pour ne pas envoyer une requête par touche. | 400 ms et 2 caractères minimum (`public/js/recherche.js`). | [22] |
| Garder l'état dans l'adresse | Recherche, tri, filtres et page dans l'URL (`GET`) : le lien se partage, F5 et le retour arrière gardent le contexte. | Formulaire `#filtres` en `GET` (`?q=&tri=&ordre=&page=`). | [16] |

## 6. Interface, retours et accessibilité

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Bon message d'erreur | Près du champ, en langage clair, qui dit comment corriger, sans détail technique. | Messages par champ (`Flash`), saisie conservée ; page 500 générique sans trace. | [23] [24] |
| Contraste | WCAG niveau AA : au moins **4,5:1** pour le texte normal. | Mesuré à 4,53:1. | [25] |
| Ne pas dépendre de la couleur | Une information ne doit pas passer seulement par la couleur (daltonisme) : ajouter texte ou icône. | Messages de succès/erreur avec texte et icône. | [26] |
| Fil d'Ariane | Indique où l'on se trouve et permet de remonter d'un niveau. | Sur les écrans de détail et de formulaire. | [27] |
| Retour arrière et cache du navigateur | Une page restaurée depuis le cache (bfcache) ne relance pas le script de chargement ; l'événement `pageshow` permet de remettre l'interface dans un bon état. | Boutons réactivés sur `pageshow`. | [28] |

## 7. Tableau de bord

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Quel graphique ? | Une évolution dans le temps se lit avec des barres ou une courbe sur un axe chronologique ; le camembert sert aux parts d'un tout, pas aux tendances. | Histogramme SVG par jour (CA et nombre de commandes). | [29] |
| Totaux cohérents | Le tableau de bord doit utiliser les mêmes règles que les listes (mêmes statuts, `deleted_at IS NULL`), sinon les chiffres divergent. | Requête unique avec `CASE WHEN` ; vérifiée par `scripts/dashboard-check.php`. | [11] |

## 8. Mot de passe oublié et vérification de l'e-mail (niveau 3, partie 1)

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Que contient le lien de réinitialisation ? | Un jeton **aléatoire** (générateur cryptographique), assez long, à usage unique et qui expire vite. On ne stocke que son hachage : une fuite de la base ne donne pas de lien utilisable. | `bin2hex(random_bytes(32))`, SHA-256 en base (`password_reset.token_hash`), 30 min, `used_at` renseigné à l'emploi. | [30] [31] |
| Quel message après la demande ? | Le même, que l'adresse existe ou non, et dans le même délai : sinon le formulaire révèle quelles adresses sont inscrites (énumération). | Message unique et même redirection ; 3 demandes par adresse et par 15 min, adresses inconnues comptées aussi. | [30] [3] |
| Que faire après la réinitialisation ? | Invalider les sessions ouvertes : un attaquant connecté avec l'ancien mot de passe doit être déconnecté. | Révocation des `auth_tokens` du compte. | [30] [4] |
| Pourquoi vérifier l'adresse ? | Prouver que l'utilisateur la reçoit, avant de s'en servir pour réinitialiser son mot de passe ou le prévenir. Un changement d'adresse se confirme sur la **nouvelle** adresse avant de remplacer l'ancienne. | `email_verified_at`, lien valable 24 h ; `pending_email` gardé jusqu'à la confirmation ; `VerifiedMiddleware` bloque l'écriture avant vérification. | [3] [30] |
| Envoi réel ou simulé ? | En développement, un faux envoi (fichier, outil de capture) évite d'écrire à de vraies personnes ; le domaine `.test` est réservé et ne peut pas recevoir d'e-mail. | `app/utils/Mailer.php` écrit dans `app/log/mails.log` ; comptes de démonstration en `@evarotra.test`. | [32] |

## 9. Journal, historique et corbeille (niveau 3, parties 1 et 2)

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Que journaliser ? | Les évènements de sécurité : échecs de connexion, changements de droits, suppressions. Pour chacun : qui, quoi, sur quoi, quand. | Table `journal` : connexions échouées, changements de rôle, mises à la corbeille, restaurations, suppressions définitives ; écran `/admin/journal` filtré. | [33] |
| Que ne jamais journaliser ? | Mots de passe, jetons de session ou de réinitialisation, données personnelles inutiles : le journal deviendrait lui-même une cible. | Seuls des noms et des identifiants sont écrits ; relecture de chaque appel à `Journal::ecrire()` et `error_log()`. | [33] |
| Historique des statuts | Écrire le changement et sa trace dans une **même transaction** : soit les deux réussissent, soit aucun. Les transitions autorisées se contrôlent côté serveur. | `OrderModel::changerStatut()` en transaction, `order_status_history`, `OrderModel::TRANSITIONS`. | [34] [7] |
| Corbeille : vider automatiquement ? | Une suppression définitive est irréversible ; laissée à une tâche automatique, elle n'a plus d'auteur. On garde une action humaine, tracée. | Pas de vidage automatique ; images effacées du disque seulement à la suppression définitive ; refus si le client a des commandes (`docs/niveau3-decisions.md`). | [33] [18] |

## 10. Préférences et langue (niveau 3, partie 2)

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Où garder les préférences ? | En base, liées au compte : en session ou dans un cookie, elles se perdent à la déconnexion ou d'un navigateur à l'autre. | Table `UserPreference`, lue côté serveur à chaque page (`app/utils/I18n.php`). | [0] |
| Enregistrer sans doublon | Une ligne par compte (clé primaire `user_id`) et un « upsert » : insérer, ou mettre à jour si la ligne existe. | `INSERT … ON CONFLICT (user_id) DO UPDATE` dans `PreferenceModel::enregistrer()`. | [35] |
| Comment traduire ? | Sortir les textes du code dans un fichier par langue, avec les mêmes clés ; une clé manquante retombe sur la langue par défaut. Déclarer la langue de la page avec l'attribut `lang` (lecteurs d'écran, césure, traduction automatique). | `app/lang/fr.php`, `app/lang/en.php`, fonction `t()` dans Twig ; `<html lang="{{ langue }}">`. | [36] [37] |
| Valeur choisie dans une liste | Le serveur n'accepte que les valeurs prévues (liste blanche) : une option de `<select>` se modifie dans le navigateur. | `choices` dans `form_norms.php` vérifié par `FormGuard`, plus `CHECK (langue IN ('fr', 'en'))` en base. | [9] [19] |
| Couper les notifications | Les messages de confirmation peuvent être masqués ; les erreurs jamais, l'utilisateur doit savoir qu'une action a échoué. | Préférence `notifications` : `public/js/notification.js` et une règle CSS masquent les succès, pas les erreurs. | [23] |

## 11. Perte de connexion et double envoi (niveau 3, partie 2)

| Piste | Réponse | Dans le projet | Sources |
|---|---|---|---|
| Savoir si on est hors ligne | `navigator.onLine` et les évènements `online` / `offline` : `false` est fiable (aucun réseau), `true` ne garantit pas que le serveur répond. Il faut donc aussi traiter l'échec de la requête elle-même. | Piste A (tâche 4 du plan, en cours). | [38] |
| Échec d'un envoi | `fetch()` rejette sa promesse en cas d'erreur réseau, mais pas pour une réponse 4xx ou 5xx : il faut tester `response.ok`. Garder la saisie et proposer de réessayer. | Piste A (tâche 4 du plan, en cours). | [39] |
| Réessayer sans créer de doublon | Un jeton unique par envoi, vérifié par le serveur : un second envoi du même jeton ne crée rien (idempotence). | Déjà en place pour les formulaires normés (`FormGuard::verifierJeton`, à usage unique) ; à généraliser par la piste A. | [40] [15] |

---

## Sources

Consultées entre juillet et décembre 2026.

**Cours**

- [0] R. Rabenanahary, *Les besoins fondamentaux d'une application* (support de cours).

**Sécurité — OWASP Cheat Sheet Series**

- [1] Password Storage — https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html
- [3] Authentication — https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html
- [4] Session Management — https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html
- [7] Authorization — https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html
- [8] Insecure Direct Object Reference Prevention — https://cheatsheetseries.owasp.org/cheatsheets/Insecure_Direct_Object_Reference_Prevention_Cheat_Sheet.html
- [9] Input Validation — https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html
- [10] SQL Injection Prevention — https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html
- [12] Cross Site Scripting Prevention — https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html
- [13] Content Security Policy — https://cheatsheetseries.owasp.org/cheatsheets/Content_Security_Policy_Cheat_Sheet.html
- [15] Cross-Site Request Forgery Prevention — https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html
- [17] File Upload — https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html
- [24] Error Handling — https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html

**PHP, Twig, SQLite**

- [2] PHP — `password_hash` — https://www.php.net/manual/fr/function.password-hash.php
- [5] PHP — `session_regenerate_id` — https://www.php.net/manual/fr/function.session-regenerate-id.php
- [11] PHP — Requêtes préparées PDO — https://www.php.net/manual/fr/pdo.prepared-statements.php
- [14] Twig — filtre `escape` et échappement automatique — https://twig.symfony.com/doc/3.x/filters/escape.html
- [18] SQLite — Foreign Key Support — https://www.sqlite.org/foreignkeys.html
- [19] SQLite — `CREATE TABLE` (contraintes `CHECK`) — https://www.sqlite.org/lang_createtable.html
- [20] Flight PHP — documentation — https://docs.flightphp.com/

**Web, interface, accessibilité**

- [6] MDN — `Set-Cookie` (`HttpOnly`, `Secure`, `SameSite`) — https://developer.mozilla.org/fr/docs/Web/HTTP/Headers/Set-Cookie
- [16] Post/Redirect/Get — https://en.wikipedia.org/wiki/Post/Redirect/Get
- [21] M. Winand, *Use The Index, Luke* — pagination sans `OFFSET` — https://use-the-index-luke.com/no-offset
- [22] MDN — Debounce — https://developer.mozilla.org/en-US/docs/Glossary/Debounce
- [23] Nielsen Norman Group — Error Message Guidelines — https://www.nngroup.com/articles/error-message-guidelines/
- [25] W3C — WCAG 2.1, Contrast (Minimum) — https://www.w3.org/WAI/WCAG21/Understanding/contrast-minimum.html
- [26] W3C — WCAG 2.1, Use of Color — https://www.w3.org/WAI/WCAG21/Understanding/use-of-color.html
- [27] Nielsen Norman Group — Breadcrumbs — https://www.nngroup.com/articles/breadcrumbs/
- [28] MDN — `pageshow` event — https://developer.mozilla.org/en-US/docs/Web/API/Window/pageshow_event
- [29] From Data to Viz — https://www.data-to-viz.com/

**Niveau 3**

- [30] OWASP — Forgot Password Cheat Sheet — https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html
- [31] PHP — `random_bytes` — https://www.php.net/manual/fr/function.random-bytes.php
- [32] RFC 2606 — Reserved Top Level DNS Names (`.test`) — https://www.rfc-editor.org/rfc/rfc2606
- [33] OWASP — Logging Cheat Sheet — https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html
- [34] SQLite — Transaction — https://www.sqlite.org/lang_transaction.html
- [35] SQLite — UPSERT — https://www.sqlite.org/lang_upsert.html
- [36] W3C — Declaring language in HTML — https://www.w3.org/International/questions/qa-html-language-declarations
- [37] MDN — attribut `lang` — https://developer.mozilla.org/fr/docs/Web/HTML/Global_attributes/lang
- [38] MDN — `Navigator.onLine` — https://developer.mozilla.org/en-US/docs/Web/API/Navigator/onLine
- [39] MDN — Using the Fetch API — https://developer.mozilla.org/en-US/docs/Web/API/Fetch_API/Using_Fetch
- [40] IETF — The Idempotency-Key HTTP Header Field (brouillon) — https://datatracker.ietf.org/doc/draft-ietf-httpapi-idempotency-key-header/
