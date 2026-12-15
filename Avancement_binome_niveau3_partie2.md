# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | RALAMBOHARISON Voa-Hary Andriantsoa |
| ETU 1 (numéro étudiant du membre 1) | 4320 |
| Membre 2 (nom, prénom) | RAHARINOSY Rindra |
| ETU 2 (numéro étudiant du membre 2) | 4329 |
| Contexte choisi (gargote, papeterie, autre) | Mini-Blog |
| Nom du projet | E-Varotra |
| Adresse du dépôt Git | [E-varotra](https://github.com/Andriantsoa94/Mini-blog) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 14/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 15/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 14/12/2026 |
| 4 | Gestion de la perte de connexion | Terminé | 15/12/2026 |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 13/12/2026 | ETU1 |
| Restauration d'un élément | [x] | 13/12/2026 | ETU1 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 13/12/2026 | ETU1 |
| Restauration et suppression définitive écrites dans le journal | [x] | 13/12/2026 | ETU1 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 13/12/2026 | ETU1 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**
Enfaite on ne peut pas supprimer un client s'il a encore des commandes Car cela impliquerait des chiffres fausses car les commandes sont supprimer

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. Une suppression définitive est irréversible : elle doit rester une décision de l'administrateur, élément par élément, et être écrite dans le journal avec son auteur. Une tâche automatique effacerait sans auteur ni relecture et demanderait une tâche planifiée (cron) que le projet n'a pas. Les images ne sont effacées du disque qu'à la suppression définitive, pour qu'un client restauré retrouve ses produits avec leurs images (voir `docs/niveau3-decisions.md`).

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 15/12/2026 | ETU 2 |
| Alerte de commandes en retard | [x] | 15/12/2026 | ETU 2 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 15/12/2026 | ETU 2 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 15/12/2026 | ETU 2 |
| Calcul des alertes réalisé côté base de données | [x] | 15/12/2026 | ETU 2 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe à `5` unités (`stock <= 5`, incluant les ruptures à `0`, hors produits supprimés `deleted_at IS NULL`).
- Critère d'une commande en retard : commande au statut `validated` depuis plus de `7` jours (`created_at < time() - 7 * 86400`, hors supprimées).

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*)
FROM Ev_products p
WHERE p.deleted_at IS NULL
  AND p.stock <= :seuil_stock; -- :seuil_stock = 5
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 13/12/2026 | ETU1 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 13/12/2026 | ETU1 |
| Activation et désactivation des notifications | [x] | 15/13/2026 | ETU1 |
| Préférences enregistrées côté serveur | [x] | 14/12/2026 | ETU1 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 14/12/2026 | ETU1 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Un fichier PHP par langue (`app/lang/fr.php` et `app/lang/en.php`) qui renvoie un tableau `clé => texte`. La clé est le texte français lui-même (`t('Commandes')` donne « Orders » en anglais), sauf pour la page Préférences (clés `zone.element`). La fonction `t()` (`app/utils/I18n.php`) est utilisable dans Twig et dans les contrôleurs. Une clé absente retombe sur le français, puis sur la clé elle-même : la page ne casse jamais. Les paramètres comme `{nom}` sont remplacés par `t()`. Justification : les textes sont séparés du code, ajouter une langue revient à ajouter un fichier, et les vues restent lisibles en français.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 15/12/2026 | ETU 2 |
| Saisie du formulaire conservée après l'échec | [x] | 15/12/2026 | ETU 2 |
| Bouton pour réessayer | [x] | 15/12/2026 | ETU 2 |
| Détection de l'état en ligne ou hors ligne | [x] | 15/12/2026 | ETU 2 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 15/12/2026 | ETU 2 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Coupure réseau simulée via les outils de développement (Offline) lors de l'envoi d'un formulaire : le bandeau hors-ligne s'affiche (icône + texte), la requête `fetch` échoue sans perdre les champs saisis, un bouton « Réessayer » permet de relancer l'envoi une fois le réseau revenu, et `tests/verifier-doublon.php` confirme qu'un jeton déjà consommé est refusé comme rejeu sans créer de doublon.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si la requête initiale a bien atteint le serveur et créé la ligne en base, mais que la réponse s'est perdue sur le réseau, l'utilisateur croit à un échec et clique sur « Réessayer », ce qui exécuterait une deuxième insertion. Pour l'éviter, chaque formulaire porte un jeton unique (`_token`) généré côté serveur et consommé atomiquement dès la première réception (`FormGuard::verifierJeton`). Un second envoi avec le même jeton est immédiatement reconnu comme un rejeu et bloqué avant toute écriture en base.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 — Alertes | Assistant IA | Fluidifier l'écriture de `scripts/dashboard-check.php` et des requêtes SQL des alertes | Relu, lancé puis vérifié par sabotage (`<=` changé en `<` dans `ProductModel`, échec constaté puis rétabli) ; aspect visuel vérifié à la main sur ordinateur et téléphone | Ajustement du style des cartes d'alerte et pastilles pour rester cohérent avec le site |
| 4 — Perte de connexion | Assistant IA | Fluidifier l'écriture de `tests/verifier-doublon.php`, `scripts/preuve-doublon.sh` et du JS hors-ligne (`connexion.js`, `form-guard.js`) | Relu, lancé, puis testé à la main en coupant le réseau dans les outils du navigateur (« Réessayer ») | Messages d'état harmonisés (icône + texte, bouton fermable) |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 14/12/2026 | 2 h 00 | L1–L4, H1–H3 : alertes stock bas et retard, détection hors ligne et anti-doublon | Tests manuels navigateur et sabotage L5 | Aucun |
| 15/12/2026 | 1 h 30 | L5, H4, R1–R4, A12 : essai sabotage, tests Mailer/vérification/renvoi/changement email, mise à jour avancement | Contrôle final Q1–Q4 (B), démonstration | Aucun |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Corbeille et restauration (C1–C2), Préférences langue & notifications (P1–P6), Note de recherche (J1) |
| Membre 2 (ETU 2) | Alertes du tableau de bord (L1–L5), Gestion de la perte de connexion & anti-doublon (H1–H4), Finition Partie 1 (R1–R4, A12) |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
