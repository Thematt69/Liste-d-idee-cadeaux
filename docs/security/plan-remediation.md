# Suivi de remédiation P0

**Point phase 2 :** [preuves et limites locales](environnement-phase-2.md). La disponibilité d'une MariaDB de test ne clôture pas la vérification des accès, du schéma, des sauvegardes ni du transport mail en production.

Établi le 3 novembre 2026 à partir du plan P0 fourni par l'utilisateur et du dépôt local au commit `764483d`, puis complété par les changements locaux de l'incrément 8. L'[audit initial](../architecture/audit.md) décrit `614eb9c` ; son registre reste une photographie historique. Voir la [politique des agents](politique-agents.md) pour les limites d'exécution.

## État observé et preuves

**Revue V2, PR #35.** La [matrice de remédiation](#matrice-de-la-revue-v2) traite les 12 constats du commit `a4e55c7`. Le workflow préparé localement construit les archives mais ne dispose plus d'étape FTP. T8, T13 et T14 restent ouverts sur cible ; la recette utilisateur n'est pas réalisée.

**19 décembre 2026 — clôture architecturale locale de la phase 3.** Le banc isolé refuse aussi l'accès direct au template administratif. L'artefact local et les tests sont décrits dans le [bilan](../architecture/historique.md#sous-phase-36). T13/T14 et T8 restent ouverts pour la livraison, la protection effective et la recette sur cible ; aucun déploiement n'est validé.

**19 décembre 2026 — page « Mes listes ».** Le banc HTTPS isolé refuse l'accès direct au nouveau contrôleur et au template (403), sans changer la lecture autorisée par la route publique. Voir les [preuves de sous-phase 3.4](../architecture/historique.md). Cette vérification locale ne valide pas la configuration Apache de l'hébergeur et ne clôture pas T8.

**18 décembre 2026 — état courant sur `develop` à partir de `5e55ec0`.** Le [bilan de phase 1](verification-phase-1-2026-12-18.md) complète les constats historiques ci-dessous. R8 : valeurs SQL et reCAPTCHA retirées des sources courantes, courrier configurable, réponse technique générique. R1–R6, R9–R11 : corrections et contrôles supplémentaires sur profil, autorisations, réservations, récupération, transactions, sessions et rendu. R7 reste abandonné. Tests locaux : 89 + 21 + 60 scénarios, 7 requêtes CGI, 31 fichiers PHP valides. Aucune preuve de migration réelle, rotation, restauration, concurrence MariaDB, recette TLS ou déploiement. T0/T6/T8 ne sont pas clôturés ; configuration privée et schéma nécessaires avant activation.

**Revue du 4 novembre 2026 :** le [bilan du backlog](verification-backlog-2026-11-04.md) complète cet état avec les preuves, corrections et validations restantes de T0 à T12. Il ne conclut pas à une clôture globale. Les reliquats locaux T1/T4 et les écritures de listes T2/T11 ont été corrigés et font partie d'un test reproductible sans service réel.

L'utilisateur a demandé l'implémentation du plan puis le passage aux incréments suivants. Les commits ci-dessous attestent de correctifs présents dans le dépôt local. Ils ne prouvent ni leur déploiement, ni le passage de tests fonctionnels ou SQL. Les validations syntaxiques rapportées dans les échanges restent distinctes de ces tests.

| Incrément du plan P0 | Référence locale / statut | Validation restant nécessaire |
| --- | --- | --- |
| 0 — Purge et secrets (R7, R8) | Purge abandonnée sur demande explicite : ancien répertoire `scripts/clean/`, mode CLI et nettoyages de connexions retirés du dépôt. Secrets R8 encore dans le code ; état déployé inconnu. | Faire retirer les anciennes tâches/lanceurs externes, vérifier le déploiement du retrait et traiter la rotation des secrets séparément. |
| 1 — Profil (R1) | Correctif présent : `ee92747`. | Deux comptes, deux branches, collision, compte supprimé et formats historiques sur base fictive. |
| 2 — Mutations de listes (R2) | Correctif présent : `4afd4b8`. | Matrice des rôles, IDs croisés et échecs intermédiaires. |
| 3 — Réservations (R3) | Correctif présent : `ffb0f73`. | Deux connexions SQL concurrentes, idées supprimées et réservations existantes. |
| 4 — Droits et homonymes d'idées (R4, R6) | Correctif présent : `77b27bb`. | Rôles, parents supprimés, idées homonymes et interruption d'une opération multiple. |
| 5 — Récupération (R5) | Correctif présent : `6e79c0e` ; migration additive préparée dans `tools/migrations/001_password_reset_tokens.sql`. | Application de la migration non établie ; mail fictif, échec d'envoi, expiration, usage unique et comptes historiques à vérifier. |
| 6 — Création et partage (R9) | Correctif présent : `e9aa23f`. | Concurrence, taille/contraintes réelles des colonnes, transaction et liens historiques. |
| 7 — CSRF, sessions et sorties (R10, R11) | Correctifs présents : `7779142`, `e4be3d8`, `764483d`, `49ca90a` ; compte actif et rôle revalidés avant les actions via le bootstrap, accueil et inscription corrigés localement pour T9. | Tests avec PDO factice réussis ; validation MariaDB isolée, CSRF/AJAX, cookies sur l'hébergement et affichages restante. |
| 8 — Gouvernance, CI, déploiement | CI syntaxique présente : `a3608b2` ; politique, suivi, harmonisation des consignes et filtres de publication préparés localement dans le présent incrément. | Exécution CI hors production, protections GitHub, FTPS, sauvegardes et retour arrière LWS non vérifiés. |

Le serveur déclaré par l'utilisateur est MariaDB `10.11.19` ; PHP déclaré est `8.2.35`, avec `utf8mb4` et `utf8mb4_unicode_ci`. Ces informations ne remplacent pas le contrôle des moteurs de tables, contraintes, index et réglages SQL effectifs. La configuration Docker/base locale a été explicitement mise en pause dans l'échange.

## Changements locaux de l'incrément 8

- `AGENTS.md`, les consignes PHP/sécurité et `.clinerules` utilisent le bootstrap de session partagé, une isolation SQL/mail vérifiée et HTTPS local ; les autorisations et la gestion des incidents sont explicites.
- Le job de syntaxe conserve PHP `8.2.35`, monte le dépôt en lecture seule et dispose de dix minutes. Les deux checkouts ne conservent pas le jeton Git dans leur configuration locale.
- Le job FTP exige `main` même en déclenchement manuel ; un groupe de concurrence évite deux transferts simultanés de ce workflow sans annuler le transfert en cours. La validation syntaxique reste un prérequis.
- Les filtres FTP excluent documentation, graphe, consignes, outils, fichiers d'environnement, exports SQL, caches et sauvegardes usuelles. Les chemins applicatifs et `.htaccess` restent inclus. Il s'agit de filtres, pas encore d'un artefact construit depuis une liste exhaustive de fichiers autorisés.

Ces exclusions portent sur les transferts futurs et n'effacent pas les anciennes copies distantes. La [documentation de FTP-Deploy-Action v4.3.6](https://github.com/SamKirkland/FTP-Deploy-Action/tree/v4.3.6#settings) indique qu'un fichier exclu est aussi exclu du traitement des suppressions. Inventorier les fichiers déjà publiés et planifier leur protection ou retrait avec une personne autorisée. Ne pas activer `dangerous-clean-slate`.

## Prérequis GitHub et LWS avant déploiement

| Cible | Validation à fournir et action suivante |
| --- | --- |
| Branche `main` | Vérifier une règle imposant PR, revue humaine et le contrôle `Validate PHP syntax`, ainsi que les droits de contournement. Le YAML seul ne configure pas ces règles. |
| Environnement protégé | Configurer et vérifier un environnement `production` avec restriction à `main` et approbateurs, selon les possibilités du dépôt, puis le référencer dans le job de déploiement. Ajouter son nom au YAML sans règles effectives ne garantit pas la revue. |
| Secrets GitHub | Vérifier accès minimaux, emplacement des secrets FTP et contrôle des secrets du dépôt ; préparer la rotation séparément. |
| Références d'actions et image | Vérifier les SHA des versions d'actions auprès des dépôts officiels puis les épingler selon les [recommandations GitHub](https://docs.github.com/en/actions/reference/security/secure-use) ; envisager le digest de l'image PHP avec une procédure de mise à jour. Les tags actuels ne sont pas des références immuables. |
| Transport LWS | Confirmer FTPS, port et chaîne de certificat avant de modifier `protocol`/`security`. Le workflow ne spécifie actuellement pas FTPS ; son transport reste à sécuriser. |
| Fichiers web et maintenance | Inventorier document root, fichiers internes déjà présents, règles héritées et cron ; supprimer les anciens appels de purge. Une exclusion FTP n'est pas un contrôle HTTP. |
| Préservation | Confirmer sauvegardes, intégrité, restauration isolée et procédure tenant compte des écritures intervenues après sauvegarde. |

Les [protections d'environnements GitHub](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/control-deployments) peuvent imposer une approbation et limiter les branches ; leur configuration distante n'a pas été consultée ni modifiée ici. Le déploiement automatique sur push vers `main` reste présent : ne pas considérer la revue comme techniquement imposée avant vérification de ces règles.

## Validation et retour arrière de cet incrément

Contrôler localement le YAML, les liens de documentation, les changements de filtres et `git diff --check`. Vérifier en CI, sur une branche hors production, que le lint s'exécute et que le job FTP est ignoré. Aucune commande FTP, application de migration, envoi de mail ou exécution de purge n'est nécessaire à cette préparation.

Résultats locaux du 3 novembre 2026 : YAML et frontmatter valides ; 13 cas de fichiers internes exclus et 51 fichiers applicatifs suivis conservés dans le contrôle des globs ; 114 liens locaux/ancres valides ; `git diff --check` sans erreur. Les parseurs déjà installés ont été utilisés sans ajout de dépendance. La CI GitHub et le transfert réel n'ont pas été exécutés.

Avant tout déploiement autorisé, conserver le code précédent et le journal des changements serveur. Le retour arrière des modifications locales se fait par un patch ciblé rétablissant les versions précédentes des consignes et du workflow ; réexaminer alors le risque de publication des fichiers internes. Les exclusions ajoutées ne suppriment pas de données distantes. Toute restauration de données ou réouverture d'un accès doit suivre une procédure distincte validée.

L'incrément 8 est préparé localement et reste à valider en CI et sur l'infrastructure. Les priorités de confinement de l'incrément 0 et les tests isolés ne sont pas clôturés par cette préparation.

## Complément du 3 novembre 2026 — Confinement local de la purge (R7)

**Étape historique, remplacée par la décision d'abandon ci-dessous.** Un refus HTTP et une règle Apache avaient été préparés. Un mode CLI conditionnel avait été conservé ; il est désormais retiré avec tout le SQL de purge. Voir la [décision de conservation](conservation-donnees.md).

Vérifications locales : `php -l` réussi ; sept cas HTTP refusés avec statut 403 et `Cache-Control: no-store` ; six contextes CLI non autorisés refusés avec code 1 ; entrée CLI autorisée vérifiée avec un PDO factice interrompant avant la première requête. Le serveur PHP temporaire ne contenait que la copie du script et les sondes sans connexion. Le contrôle Apache réel reste à faire. Aucune purge, connexion SQL ou opération distante n'a été exécutée.

Cette étape conservait les critères et instructions SQL historiques. La nouvelle décision supprime ces opérations et demande le retrait des anciens cron sans remplacement. Le traitement des secrets R8 reste ouvert. Aucun état de déploiement n'est établi.

## Décision du 3 novembre 2026 — Abandon complet de la purge

L'utilisateur a demandé de retirer complètement le principe de purge. Les requêtes physiques de l'ancien script et son mode CLI ont été supprimés, ainsi que les nettoyages de l'historique de connexion à l'authentification et dans l'administration. Un fichier inerte avait été préparé, puis le répertoire `scripts/clean/` a été retiré du dépôt au commit `11e3fa1` ; aucun lanceur de remplacement n'est prévu. La [règle de conservation](conservation-donnees.md) remplace les procédures précédentes.

Les tâches cron et lanceurs externes doivent être retirés lors d'une intervention d'hébergement autorisée. L'état distant reste inconnu ; aucune donnée existante n'est supprimée ou restaurée par ce correctif.

## Complément du 3 novembre 2026 — Déconnexion en POST avec CSRF

La navigation soumet un formulaire POST contenant le jeton CSRF. Le script de déconnexion impose HTTPS, refuse les autres méthodes avec HTTP 405 et les jetons invalides avec HTTP 403. Après validation, il vide les données de session, expire le cookie avec ses attributs existants, détruit la session serveur et redirige vers la connexion avec HTTP 303 suivi de `exit()`.

Les trois helpers CSRF existants ont été déplacés sans changement de comportement dans `scripts/csrf/index.php`, inclus par le bootstrap Web et la déconnexion. Ce parcours fonctionne sans bootstrap SQL et ne requiert aucune connexion à la base.

Validation locale : syntaxe des quatre fichiers PHP concernés, `git diff --check`, rendu du formulaire et tests sur fixtures temporaires avec sessions fictives et HTTPS simulé. Les méthodes interdites, jetons absents/invalides/tableaux/d'une autre session, requêtes sans HTTPS, succès par formulaire ou en-tête, destruction serveur, expiration du cookie et rejeu ont été contrôlés. Aucun accès SQL, mail, navigateur de production ou déploiement n'a été utilisé. Les cookies émis par l'hébergement et l'intégration navigateur réelle restent à vérifier.

## Complément du 3 novembre 2026 — Compte actif et rôle courant (T9)

Le bootstrap appelle `refresh_session_account($bdd)` depuis `scripts/auth/index.php` après ouverture du PDO existant et avant les contrôles des pages. Le rôle en cache est supprimé ; pour une session identifiée, une lecture préparée de `lic_compte` vérifie l'ID et `deleted_to IS NULL`, puis fournit le rôle courant. Une session anonyme ne déclenche pas cette lecture et conserve son jeton CSRF.

Un compte absent/supprimé ou un ID de session invalide vide les données de session et régénère son identifiant. Une erreur lors de cette vérification interrompt la requête en HTTP 503, sans utiliser l'ancien rôle ni exposer l'exception. La navigation consomme le rôle vérifié sans requête SQL. L'accueil charge correctement session et bootstrap, avec sortie après redirection. L'inscription contrôle `fetch()` et régénère l'identifiant avant d'ouvrir la session authentifiée.

Validation locale sous PHP CLI 8.5.11 : syntaxe des cinq fichiers PHP concernés et scénarios sur fixtures temporaires, sessions fictives, HTTPS simulé et PDO sans connexion. Accès admin direct, rôle en cache obsolète, promotion/révocation, compte supprimé/inexistant, ID malformé, erreur de lecture sans action protégée, inscription réussie/échec de lecture et connexion avec hachages actuels/historiques ont été vérifiés. Les fixtures n'incorporent pas la configuration PDO réelle et interdisent les écritures administrateur et les mails inattendus.

La vérification s'applique à chaque requête passant par le bootstrap ; elle ne garantit pas qu'un rôle ne puisse changer pendant une requête déjà en cours. Aucun accès à MariaDB, mail réel ou déploiement n'a été effectué. Les tests sur le moteur isolé et l'observation des cookies réellement émis restent nécessaires avant validation d'hébergement.

## Complément du 4 novembre 2026 — Vérification précédente et T11

La demande de poursuivre le backlog avec vérification des tâches précédentes a mis en évidence des reliquats : résultat d'UPDATE de profil non contrôlé, création d'idée modérateur avec réservation non initialisée, droit de modérateur ajouté à un copropriétaire administrateur, transitions de visibilité et suppression de liste sans transaction. Ces points sont corrigés localement. Les propriétaires sont revalidés sous verrou pour les écritures multiples ; les droits existants sont conservés lors de l'attribution aux administrateurs, et les écritures sont annulées en cas d'exception.

Le test `tools/tests/security_regressions.py` passe 53 scénarios de contrôleurs et les contrôles CSRF/HTML/URL avec PDO factice, sans connexion SQL ou mail. Les scénarios de session et d'authentification de T9 ont été rejoués ; les 29 fichiers PHP passent le lint sous PHP 8.5.11. Le pilote MySQL est disponible, mais Docker n'est pas accessible depuis ce terminal et le précédent export SQL n'est plus disponible au chemin fourni.

Le [bilan](verification-backlog-2026-11-04.md) sépare code vérifié, contrôles simulés et validations distantes/SQL restantes. T0, T6 et T8 ne sont pas déclarés terminés ; les moteurs transactionnels, contraintes et deux connexions MariaDB concurrentes restent à valider avant déploiement. Aucun mécanisme de purge n'est réintroduit.


## Suivi des anomalies V2 : lot 1

A02, A03, A07 et A13 : corrections locales du lot 1, avec migration 002 obligatoire avant activation sur cible. Voir [choix, migrations, retour arriere et preuves](remediation-lot-1.md). Les constats et preuves historiques ci-dessus restent ceux de leur reference, pas les comportements attendus apres ce lot. Les comptes de format inconnu conservent leur compatibilite sans rehash ambigu ; leur transition exige un changement explicite du secret.

Aucune modification de base reelle, du workflow, aucun commit, push ou deploiement. T13/T14 et les autres anomalies restent ouverts selon leurs criteres propres ; la validation de cible et le NO GO de publication ne sont pas leves.


## Lot 2 de remédiation — 20 décembre 2026

A09/A10/A11/A12 traitées localement ; voir [décisions, migration, reprise et limites](remediation-lot-2.md).
Migration 003 requise avant activation. Aucune opération réelle, aucun commit/push/déploiement ni changement du workflow.
Les corrections du lot 1 sont conservées. T13/T14 et le NO GO de publication restent ouverts selon leurs critères de cible.


## Lot 3 — 20 décembre 2026 : A08 et A04

- **A08** : annuaire duo supprimé, copropriétaire par adresse exacte, partage sans retour d'existence spécifique, droits affichés sans emails, quotas compte/source. Administration légitime conservée avec ses contrôles. Migration 004 requise avant activation.
- **A04** : étude de conservation livrée ; arbitrage humain et incohérence des mentions légales **toujours ouverts**. Aucune purge et aucun engagement public modifiés.
- Voir [décisions, limites, migration et validation](remediation-lot-3.md). Lots précédents préservés ; T13/T14 et NO GO de publication inchangés. Aucun accès production, commit, push ni déploiement, aucun changement de workflow.

## Lot 4 — A04 : validation de la décision, mise en œuvre locale

La [décision](conservation-donnees.md) remplace l'arbitrage en attente du lot 3.
Migration 005 additive, seuils et simulations CLI, procédure d'effacement et
de reprise, texte légal révisé. Le [bilan](remediation-lot-4.md) distingue les
preuves locales de la migration, de l'activation LWS et de la recette sur
cible : A04 reste ouvert sur ces derniers points. Aucun changement de workflow.

## Matrice de la revue V2

Source : [PR #35](https://github.com/Thematt69/Liste-d-idee-cadeaux/pull/35),
revue Copilot à `a4e55c7f0407680ef21077463f9b4352e076406c` (3 constats hauts,
9 moyens). La correction est locale ; les fils GitHub ne sont pas modifiés.

| ID | Priorité et pertinence | Cause et impact | Correction et régression vérifiée |
|---|---|---|---|
| C01 | Haute, confirmée | FTP synchronisait le checkout sans l'autoload exigé ; les routes dépendantes tombaient en panne. | Retrait du FTP. Construction PHP 8.2/Composer depuis le lock, archive Web et archive CLI de même révision, sommes et procédures ci-dessous. |
| C02 | Haute, confirmée | La file transmettait à l'adresse historique sans vérifier le compte ; une adresse réattribuée pouvait recevoir un message privé. | Comparaison stricte des adresses décodées une fois, compte actif verrouillé en lecture pendant la remise, sinon `uncertain`. Fixtures : adresse changée, casse différente, équivalence HTML, compte supprimé et ligne sans identifiant. |
| C03 | Haute, confirmée | Une erreur PHP/PDO non interceptée pouvait apparaître dans les sorties planifiées. | CLI seul, diagnostics PHP sensibles désactivés et code 1 avec message fixe. Tests d'échec à l'amorçage, en configuration, connexion et traitement. |
| C04 | Moyenne, confirmée | Le contour sombre `#173a74` héritait du thème clair (1,67:1 sur `#0f1416`). | Jeton `#9fc2ff` sur les fonds sombres (10,28:1 sur le fond principal), bleu foncé sur les panneaux d'idées clairs. Tabulation, fonds adjacents et couleurs forcées en Chromium. |
| C05 | Moyenne, confirmée | La requête du propriétaire attendait le transport seulement en cas de réservation. | Courriel et éventuelle notification interne toujours atomiques avec l'écriture ; aucun transport de réservation dans la route, aucune adresse ni identifiant de réservataire retournés au propriétaire. Tests HTTP/CLI séparés avec Mailpit. |
| C06 | Moyenne, confirmée | L'échec d'une saisie était assimilé à un jeton expiré. | Revalider le lien indépendamment ; saisie corrigeable sans désactiver le formulaire, nouveau lien seulement si réellement invalide. Tests de saisie corrigée et de rejeu. |
| C07 | Moyenne, confirmée | La longueur d'un champ SQL encodé était imposée à un jeton opaque. | Chaîne non vide, non réécrite, transmise à la vérification Google ; test du corps envoyé avec un jeton long fictif. |
| C08 | Moyenne, confirmée | Le nom vide restait soumis pour annuler ou supprimer malgré `formnovalidate`. | Ignorer le nom uniquement pour ces actions ; conflits, droits et cible préservés. Annulation et suppression confirmée avec formulaire vide en navigateur. |
| C09 | Moyenne, confirmée | L'édition stockait le nom brut contrairement à la création ; `&copy;` littéral était transformé à l'affichage. | Même encodage en création et édition. Aller-retour de l'entité littérale en navigateur. |
| C10 | Moyenne, confirmée | Une mise à jour sans ligne affectée rejetait aussi une notification déjà lue. | Acquittement idempotent pour le propriétaire, date de première lecture inchangée et rejet des lignes supprimées, manquantes ou étrangères ; tests MariaDB. |
| C11 | Moyenne, confirmée | Deux administrateurs verrouillaient d'abord chacun leur compte, puis les destinataires dans un ordre potentiellement conflictuel. | Rejouer au plus deux fois la transaction intégrale sur l'erreur MariaDB 1213/40001, même jeton, aucun transport avant commit. Tests de rejeu et d'épuisement, protection de soumission concurrente conservée. |
| C12 | Moyenne, confirmée | Les mêmes premières lignes refusées occupaient tous les lots. | Trier par tentatives puis identifiant, sans modifier la limite ni la fenêtre de sept jours ; test du passage d'une ligne non tentée devant une ligne refusée. |

**Validation locale.** Syntaxe PHP et PHPStan sans erreur ; 92 scénarios
sécurité, 5 échecs CLI, 26 récupérations et 125 scénarios Web isolés. Les
7 requêtes PHP-CGI ont réussi sur l'hôte (CGI absent de l'image Docker).
Parcours Chromium/HTTPS et Mailpit, PDF A4 et contrôles MariaDB vérifiés ;
la vérification des lots MariaDB 2 à 4 a été relancée séparément après
isolation de la fixture d'ordre de file. Sur PHP 8.2.35, construction
Composer, présence de l'autoload dans les deux archives, séparation des
fichiers Web/CLI, comparaison avec le code local et sommes vérifiées.
Ces résultats ne remplacent ni l'exécution du workflow GitHub ni la recette LWS.

### Publication V2 : prérequis, contrôle et retour arrière

1. **Garder la publication bloquée.** Le [workflow](../../.github/workflows/deploy.yml)
   ne fait que valider et conditionner des fichiers. Récupérer `lic-release-<SHA>`
   d'une exécution de confiance, vérifier `REVISION` contre le commit approuvé,
   puis `sha256sum --check SHA256SUMS`. Ne pas prendre l'archive de fusion d'une
   PR pour un artefact du commit livré ; ne pas mélanger archives ou autoload de
   révisions distinctes. Ne jamais synchroniser directement le checkout.
2. **Qualifier une cible LWS distincte.** Vérifier les versions PHP Web et
   CLI (référence : PHP 8.2.35), PDO MySQL, mbstring, MariaDB et ses moteurs,
   les droits, la version CLI utilisable par le planificateur et la disponibilité
   d'un transfert chiffré. Vérifier `LIC_CONFIG_FILE` dans les deux contextes :
   chemin absolu vers un fichier non publié, lisible par les seuls comptes
   nécessaires, contenant SQL, reCAPTCHA et mail privés. Ne pas supposer que
   l'offre donne accès à un shell, au cron ou à un changement de document root.
3. **Préparer et vérifier le schéma avant le code.** Sauvegarde cohérente hors
   Web, restauration testée en environnement isolé et arrêt des écritures et
   workers concernés durant la bascule. Depuis le lot privé, comparer les
   migrations 001 à 006 à celles déjà appliquées ; exécuter le [préflight de lecture](../../tools/migrations/003_preflight.sql)
   avant 003 et vérifier de nouveau les métadonnées des tables avant
   [006](../../tools/migrations/006_notification_submissions.sql). N'appliquer en ordre que les migrations
   manquantes, contrôler les contraintes, index et données historiques.
   Pour 006, confirmer les valeurs par défaut `legacy` et NULL, sans backfill.
   Le DDL valide chaque ALTER implicitement : en cas d’application partielle,
   contrôler les colonnes présentes et terminer uniquement l’ALTER manquant
   avant de basculer le code. Voir
   [lot 2](remediation-lot-2.md) et [lot 4](remediation-lot-4.md).
4. **Séparer les destinations.** Installer `lic-web.tar.gz` comme unité (dont
   `.htaccess`, `src/`, `templates/` et `build/phase3-vendor/`) ; installer
   `lic-ops.tar.gz` intégralement dans un répertoire privé hors document root
   et sans alias HTTP, avec droits restreints. Il contient les deux CLI, les
   migrations, l'autoload et les dépendances internes de la même révision.
   Vérifier par HTTPS le refus d'accès direct aux répertoires internes et aux
   fichiers réels (y compris les fichiers PHP et non PHP), et le bon rendu des
   routes normales. Si la protection ou une bascule atomique ne peut être
   établie, conserver le NO GO ou préparer une bascule sous maintenance.
5. **Recetter avant activation.** Valider sur cible les droits historiques et
   les parcours des rôles (T14), la recette utilisateur et le transport avec
   des destinataires de test. Vérifier la commande CLI, ses droits, les sorties
   et les journaux du planificateur et du relais. Sur cible autorisée seulement,
   démarrer le worker privé avec PHP CLI (`-d display_errors=0 -d log_errors=0
   -d zend.exception_ignore_args=1 -d mail.log=`) et un délai d'exécution adapté
   au relais local. Sans worker, les courriels administratifs et de réservation restent en file ;
   la confirmation Web indique uniquement leur mise en attente.
   L'exploitation de la conservation suit son [mode opératoire](remediation-lot-4.md).
6. **Retour arrière.** Suspendre les jobs et les écritures concernées ; garder
   les deux archives précédentes et vérifier leur compatibilité avec le schéma
   avant de rebasculer ensemble Web et CLI. Ne pas supprimer les colonnes
   additives de 006 : un ancien Web ne reconnaît pas le format brut ni les
   conflits de soumission ; garder l’envoi administratif suspendu si ce code
   doit être repris. Si les données sont restaurées, préserver les deux colonnes
   et les écritures postérieures à la sauvegarde, sans rejouer les remises au
   transport. Ne pas revenir à un worker qui
   transmet sans vérifier l'adresse, ni restaurer/réarmer la file à l'aveugle.
   Si une restauration de données est nécessaire, cadrer séparément les
   écritures à préserver et appliquer le contrôle anti-résurrection avant
   reprise. Vérifier à nouveau accès internes, rôles, schéma et transport.

### Courses de remise et limites

La prise en charge `pending → sending` est validée avant toute remise. La
lecture verrouillante sur le compte voit le dernier état validé : une
modification ou une suppression qui l'a précédée interdit la remise à
l'ancienne adresse ; dans l'autre ordre elle attend la fin de la remise au
relais. Le verrou partagé est compatible avec les contrôles de clés
étrangères, et la recherche du réservataire sur la route propriétaire est une
lecture non verrouillante. La correction retire l'attente directe du transport,
sans prétendre rendre deux transactions SQL de durée strictement constante.
Le relais peut livrer plus tard : l'application ne peut pas retirer un message
déjà accepté. Ne pas laisser un relais lent prolonger indéfiniment les verrous.

Une ligne non vérifiable passe en `uncertain` immédiatement, sans réattribution
par adresse. Une interruption après la prise en charge peut laisser
`sending` ; ni `sending` ni `uncertain` ne sont repris automatiquement.
Seuls les refus sûrs redeviennent `pending`. Les horizons de [conservation](conservation-donnees.md)
ne changent pas. Les journaux applicatifs n'incluent ni adresses ni contenu ;
qualifier séparément les sorties et la rétention du relais de l'hébergeur.
