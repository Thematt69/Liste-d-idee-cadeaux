# Backlog de modernisation PHP

**Sous-phase 5.6 — validée localement le 20 décembre 2026 :** revue des sous-phases 5.1 à 5.5, harmonisation Éclat essentiel, suite complète Docker et contrôle du texte et du rendu A4 pour les trois rôles. Deux constructions de l'artefact Composer ont donné un contenu identique. [Bilan, preuves et recette utilisateur](../ui-ux/bilan-phase-5.md). Restent ouverts avant publication : arbitrage sur la conservation et le lien de liste exposé, audit RGAA, recette utilisateur et validation sur cible (T13/T14). Phase 6 non engagée.

**Sous-phase 5.5 — validée localement le 19 décembre 2026, avec limites :** administration existante, notifications et pages statiques harmonisées ; suite Docker isolée et artefact Composer vérifiés. L'administration existante ne propose pas de gestion des utilisateurs à moderniser. Lecteurs d'écran, autres navigateurs et cible restent à vérifier ; aucun audit RGAA ni feu vert de publication. [Détails et limites](historique.md#sous-phase-55).

**Sous-phase 5.4 — validée localement le 19 décembre 2026, avec limites :** parcours d'identité et compte harmonisés ; tests ciblés et suite Docker isolée réussis, artefact Composer final construit et comparé. L'autocomplétion réelle, le reCAPTCHA réel, les technologies d'assistance et la cible restent à vérifier. Aucun audit RGAA ni feu vert de publication. [Détails et limites](historique.md#sous-phase-54).

**Sous-phase 5.3 — validée localement le 19 décembre 2026 :** parcours de listes et d'idées, partage, erreurs et confirmations harmonisés ; rôles, clavier, thèmes et responsive vérifiés sur le banc isolé. Suite complète Docker réussie et artefact final comparé aux sources après reconstruction explicitement autorisée. Cette validation ne vaut ni audit RGAA ni autorisation de publication. [Détails et limites](historique.md#sous-phase-53).

**Sous-phase 5.2 — validée localement le 19 décembre 2026 :** cartes d'idées, états et actions adaptés à Éclat essentiel ; impression structurée et confidentialité propriétaire préservée. Suite complète Docker isolée réussie, avec trois rôles sous Chromium, quatre largeurs, contrôle clavier et contrastes ciblés, génération PDF et contrôles MariaDB. Artefact Composer construit une fois et vérifié. Le contenu des PDF n'a pas été extrait ni leur rendu papier évalué ; lecteur d'écran, utilisateurs, autres navigateurs et cible restent à vérifier. Aucun feu vert de publication. [Détails et limites](historique.md#sous-phase-52).

**Sous-phase 5.1 — intégration et validation locale Éclat essentiel (19 décembre 2026) :** fondations CSS partagées, identité cadeau, header/navigation/footer communs et refonte de « Mes listes » intégrés. Routes, sessions, droits, formulaires, liens légaux, thème clair/sombre et pages non modernisées préservés. Suite complète du banc isolé réussie : PHP lint/PHPStan, 91 contrôles sécurité, 21 récupération, 96 Web, MariaDB et scénarios Chromium/HTTPS (dont Mes listes à 390/1440 px, clavier et contraste ≥ 4,5:1). Le test CGI hôte est absent de l'image et demeure `SKIP`. Artefact Composer reconstruit dans Docker; autoload, CSS et les deux SVG présents. Le projet `lic-phase2-dev` redémarré sans réinitialiser ses volumes; sondes HTTPS localhost:8443 et Mailpit 127.0.0.1:8025 OK. Ces validations ne couvrent pas la cible ni la production; aucun déploiement autorisé ou effectué.

**Phase 3 terminée localement, 19 décembre :** Composer/PSR-4, repositories, services et templates couvrent les parcours migrés, administration comprise. Les pages statiques et adaptateurs simples restent volontairement légers. La phase 4 UI/UX peut être préparée localement ; ce n'est pas une autorisation de publication.

**T13 ouvert :** workflow de construction sans FTP préparé localement, avec archives Web et CLI séparées. Exécution CI, configuration, migrations, protection HTTP, installation et retour arrière restent à qualifier. **T14 ouvert :** repository, contrôleur, template et tests de lecture sont réalisés localement ; les droits et données historiques doivent encore être validés en préproduction avec l'artefact de T13. Voir [la procédure de publication V2](../security/plan-remediation.md#publication-v2--prérequis-contrôle-et-retour-arrière).

La [seconde revue de la PR 35](../security/matrice-revue-copilot-pr35.md#seconde-revue--remédiation-locale) ajoute la migration 006 et confie aussi les courriels administratifs au worker. Le chantier reste local ; ne pas assimiler cette remédiation à la qualification de l’hébergement ou à la recette humaine.

**Sous-phase 3.6 — validée localement.** Administration séparée, envois après commit et états de droits préparés hors template ; composants partagés conservés. [Preuves et limites](historique.md#sous-phase-36).

**Sous-phase 3.3 — validée localement le 19 décembre 2026.** Les validations de formulaires sont regroupées dans [RequestValidation](../../src/Http/RequestValidation.php) et réutilisent [Validation](../../src/Support/Validation.php). [ListPermissions](../../src/Security/ListPermissions.php) centralise les rôles de liste, les décisions PHP et les prédicats SQL communs. Les vérifications propres à chaque lecture ou écriture restent dans SQL, sans déplacer ni supprimer les transactions, verrous ou contrôles d'état actif. Sessions et CSRF reçoivent leurs données à la frontière HTTP ; le PDO reste créé par le bootstrap et injecté dans les repositories et services. Le courrier conserve son transport injecté, son envoi synchrone après validation des écritures et ses règles de copie. Aucun changement de schéma ni de mécanisme de livraison du courrier.

**Preuves :** syntaxe et PHPStan ; 91 scénarios sécurité, 21 récupération, 66 Web et 7 requêtes CGI sur l'hôte ; suite complète dans le banc MariaDB/Chromium HTTPS/Mailpit. Le recouvrement historique des rôles propriétaire/modérateur et lecteur est vérifié sur MariaDB : seul le lecteur sans rôle prioritaire peut réserver. Artefact Composer vérifié par contenu et chargement PSR-4 (23 modules). Voir l'[historique](historique.md). Cette validation ne vaut pas feu vert de publication.

**Sous-phase 3.4 — validée localement, page « Mes listes » uniquement.** La [route](../../pages/listes/index.php) utilise désormais un [contrôleur et un template distincts](architecture-cible.md#modèle-de-migration-des-listes). Droits, liens, échappement et affichage des propriétaires vérifiés sur fixtures ; rendu du contenu principal identique avant/après en Chromium HTTPS à 390 et 1440 px. Voir les [preuves de parité](historique.md). Ni généralisation aux autres pages ni modification du workflow.

**Sous-phase 3.5a — validée localement.** La [consultation](../../pages/idees/index.php) et l’[impression](../../pages/print-liste/index.php) préparent les données avant le rendu via le [même contrôleur](../../src/Controller/IdeaListController.php). Les pages d’édition sont hors périmètre. Voir les [preuves fonctionnelles, visuelles et d’assemblage](historique.md#sous-phase-35a).

**Sous-phase 3.5b — validée localement.** Les formulaires de [liste](../../pages/modif-listes/index.php) et d'[idée](../../pages/modif-idees/index.php) utilisent chacun un contrôleur et un template distincts. Les validations, autorisations, services et transactions restent inchangés. Voir les [preuves et limites](historique.md#sous-phase-35b). T13 et T14 restent ouverts.

**Sous-phase 3.5c — validée localement.** Les routes de connexion, inscription, compte et récupération conservent leurs décisions HTTP et leurs services ; leurs templates sont séparés. Les lectures du compte sont préparées par [ProfileController](../../src/Controller/ProfileController.php). Voir les [preuves et limites](historique.md#sous-phase-35c). T13 et T14 restent ouverts.

**Phase 2, 18 décembre :** le [banc isolé et son journal](../security/environnement-phase-2.md) remplacent le blocage « pas de moteur local ». Ne pas confondre preuve sur fixtures et validation d'hébergement. Pour chaque extraction de phase 3, conserver les tests de contrôleurs et ajouter un parcours sur le moteur pour la règle extraite.

**Établi le 3 novembre 2026** à partir de l’[audit](audit.md) de `develop` au commit `614eb9c`. Ce backlog est une proposition : aucun ticket ne constitue une autorisation de modification du code. Les dépendances sont des conditions techniques ou de décision ; les éléments P0 peuvent être préparés en parallèle, mais chaque implémentation reste un incrément séparé à valider.

## Lecture et suivi

### État du 18 décembre 2026 — phase 1 sur develop

Le [bilan de phase 1](../security/verification-phase-1-2026-12-18.md) fait foi pour le code local après `5e55ec0`. Les fiches et états précédents restent historiques. **Aucune validation distante.**

| Tickets | Preuve locale | Critère restant avant clôture |
| --- | --- | --- |
| T0 / T7 | Pas de purge ni restauration dans cet incrément. | Restauration isolée démontrée ; inventaire serveur et retrait des anciens cron et fichiers. |
| T1 / T9 | Authentification historique, rôles, session liée au hachage, inscription et profil transactionnels, contrôles CGI. | Tester schéma, collisions concurrentes et reconnexion des anciennes sessions sur la cible isolée. |
| T2 / T3 / T4 / T5 / T11 | Droits sous verrou, création corrigée, réservations masquées et notifications après validation des écritures. | Deux connexions MariaDB, conflits et rollback réels ; comparer les droits et liens historiques en préproduction. |
| T6 | 21 scénarios simulés, invalidation sur changement d’identité, une seule consommation attendue. | Migration vérifiée, concurrence, anciennes demandes, CAPTCHA et courrier isolés. |
| T8 / R8 | Configuration privée et contrôle statique du workflow, sans changement de publication. | Installer et tester les paramètres, coordonner la rotation, imposer artefact minimal, revue, transport chiffré vérifié et repli. |
| T10 / T12 | Premier accès public sans écriture GET, CSRF, AJAX, contrôles du rendu normal et imprimé. | Recette navigateur avec et sans JS, TLS, Apache, contrôle des journaux et revue des autres contextes de sortie. |
| T13 à T16 | Hors de cette stabilisation. Autre branche non intégrée. | Comparer les contrats de configuration et les tests avant tout travail ultérieur ; ne pas importer les changements graphiques par inadvertance. |

### Vérifications précédentes

**Vérification du 4 novembre 2026 :** voir le [bilan ticket par ticket](../security/verification-backlog-2026-11-04.md). Les correctifs locaux sont présents, mais toutes les tâches ne sont pas clôturées : T0/T8 restent à valider côté infrastructure et T6 exige encore migration et tests isolés. Reliquats T1 et T4 corrigés ; T2/T11 complétés par transactions, verrouillage et droits administrateurs sans doublons. Les scénarios avec PDO factice ne remplacent pas les tests MariaDB.

**Suivi du 3 novembre 2026 :** les statuts initiaux ci-dessous sont conservés comme historique de la proposition. Le [suivi P0](../security/plan-remediation.md#état-observé-et-preuves) consigne les correctifs locaux T1 à T6, T9 à T12 et la CI syntaxique déjà présents, ainsi que la préparation de gouvernance/déploiement. Il détaille les validations restantes ; T7 (purge), T0 (restauration), le durcissement distant T8 et la suite de T13 ne sont pas déclarés terminés.

- **Priorités :** P0 critique ; P1 important ; P2 amélioration. **Tailles :** S, M et L sont relatives et ne sont pas des durées.
- **Statut initial de tous les tickets :** proposé ; validation et réalisation non enregistrées. Ne pas déduire l’état de production de ce statut.
- Après chaque décision ou travail, compléter l’[historique](historique.md) avec date, référence, validation, preuves et résultat des tests, puis mettre à jour le ticket concerné sans effacer son historique.
- Les tests SQL et de sécurité s’exécutent sur un environnement isolé avec données synthétiques. Voir les limites et critères transverses dans le [plan de migration](plan-migration.md#qualité-et-tests-prioritaires).

## Ordre proposé

| Ordre | Ticket | Priorité | Taille | Dépendances principales |
| --- | --- | --- | --- | --- |
| 0 | [T0 — Restauration](#t0--sauvegarde-et-restauration-isolée) | P0 | M | Accès et capacités d’hébergement |
| 1 | [T1 — Profil](#t1--cibler-le-profil-par-id-de-session) | P0 | S | Deux comptes de test ; T0 avant déploiement |
| 2 | [T2 — Permissions de listes](#t2--protéger-les-écritures-de-liste) | P0 | M | Matrice de droits ; T0 avant déploiement |
| 3 | [T3 — Réservations](#t3--sécuriser-les-réservations) | P0 | M | Rôles autorisés et base isolée |
| 4 | [T4 — Édition des idées](#t4--restreindre-lédition-des-idées) | P0 | S | Matrice de droits |
| 5 | [T5 — ID d’idée](#t5--remplacer-le-ciblage-par-nom) | P0 | S | Jeux de noms identiques |
| 6 | [T6 — Récupération du mot de passe](#t6--réparer-la-récupération-du-mot-de-passe) | P0 | L | T0, schéma additif, courrier de test |
| 7 | [T7 — Retrait de la purge](#t7--contrôler-la-purge-physique) | P0 | S/M | Purge abandonnée ; vérifier retrait et anciens cron |
| 8 | [T8 — Déploiement](#t8--sécuriser-le-déploiement) | P0 | M/L | T0 et capacités LWS |
| 9 | [T9 — Session](#t9--initialiser-correctement-la-session) | P1 | M | Tests auth et administration |
| 10 | [T10 — CSRF](#t10--ajouter-une-protection-csrf) | P1 | M | T9 |
| 11 | [T11 — Transactions de liste](#t11--rendre-la-création-de-liste-atomique) | P1 | M | T0, T2 et schéma réel |
| 12 | [T12 — Échappement](#t12--fiabiliser-léchappement) | P1 | M | Jeux de données synthétiques |
| 13 | [T13 — CI et autoload](#t13--ajouter-ci-et-autoload) | P1 | M | T8 pour déployer l’artefact |
| 14 | [T14 — Lecture des listes](#t14--extraire-la-lecture-des-listes) | P1 | M | T13 et tests de caractérisation |
| 15 | [T15 — Interface](#t15--créer-tokens-et-composants-ui) | P2 | M | Règles stabilisées, maquettes retenues |
| 16 | [T16 — Fonctions futures](#t16--spécifier-les-fonctions-futures) | P2 | M | Décisions produit et capacités LWS |

## Tickets

### T0 — Sauvegarde et restauration isolée

- **Description :** inventorier sauvegardes fichiers et base, procédure et fenêtre de perte admissible ; restaurer une copie isolée avant déploiement ou migration. **P0 · M.**
- **Périmètre :** infrastructure et données de test ; ne pas présumer que l’offre LWS fournit une capacité particulière.
- **Dépendances :** intervention du propriétaire de l’hébergement.
- **Acceptation / tests :** fichiers et base restaurés et vérifiés hors production ; isolation et procédure de reprise documentées ; aucune donnée réelle inutile dans les tests ou journaux.

### T1 — Cibler le profil par ID de session

- **Description :** corriger les deux UPDATE du [profil](../../pages/compte/index.php#L37) pour cibler l’ID de session actif ; traiter la collision de nouvelle adresse et le résultat de l’écriture. **P0 · S.**
- **Dépendances :** deux comptes synthétiques ; T0 avant déploiement. Correctif local présent, contrôles et limites dans le bilan du 4 novembre 2026.
- **Acceptation :** A ne peut jamais modifier B en soumettant son adresse ; A peut modifier son propre compte avec le mot de passe requis ; erreurs et collisions ne produisent pas de faux succès.
- **Tests :** modification légitime, adresse de B, collision, mauvais mot de passe, changement de mot de passe puis connexion, formats historiques et caractères spéciaux, compte supprimé, erreur SQL, `php -l` et `git diff --check`.
- **Retour arrière :** ancien artefact compatible avec le schéma, mais réintroduisant le défaut ; privilégier un correctif ciblé si possible. Routes et hachages existants restent conservés.

### T2 — Protéger les écritures de liste

- **Description / fichiers :** exiger propriétaire et liste active avant toute suppression, modification, attribution, retrait ou changement de rôle dans [modif-listes](../../pages/modif-listes/index.php#L15). **P0 · M.**
- **Dépendances :** matrice de droits ; T0 avant déploiement. Décider la protection du dernier propriétaire.
- **Acceptation / tests :** propriétaire autorisé ; modérateur, lecteur et sans droit refusés pour les actions interdites ; IDs d’une autre liste et rôles forgés refusés ; liste supprimée et plusieurs propriétaires testés.

### T3 — Sécuriser les réservations

- **Description / fichiers :** dans [idees](../../pages/idees/index.php#L18), vérifier identité, autorisation, lien idée/liste et état actif avant toute écriture ; réserver et annuler par opérations conditionnelles atomiques. **P0 · M.**
- **Dépendances :** décision sur les rôles et les règles de confidentialité ; base SQL isolée.
- **Acceptation / tests :** seul un utilisateur autorisé réserve une idée disponible ; seul le réservataire annule ; refus d’une idée achetée, supprimée, d’une autre liste ou déjà réservée ; deux connexions concurrentes donnent une seule réussite ; confidentialité des propriétaires vérifiée.

### T4 — Restreindre l’édition des idées

- **Description / fichiers :** remplacer le test « non propriétaire » par des rôles explicitement autorisés dans [modif-idees](../../pages/modif-idees/index.php#L191), en vérifiant aussi la liste parente active. **P0 · S.**
- **Dépendances :** matrice des droits.
- **Acceptation / tests :** POST lecteur et utilisateur sans droit refusés ; propriétaire et modérateur traités selon règle validée ; rôle inconnu et parent supprimé refusés.

### T5 — Remplacer le ciblage par nom

- **Description / fichiers :** employer l’ID d’idée autorisée pour trouver la liste, annuler la réservation et notifier dans [modif-idees](../../pages/modif-idees/index.php#L122). **P0 · S.**
- **Dépendances :** deux listes avec idées homonymes et réservataires distincts.
- **Acceptation / tests :** seule l’idée ciblée change ; destinataire et lien correspondent à cette idée ; une erreur intermédiaire ne produit pas d’effet incohérent selon la transaction retenue.

### T6 — Réparer la récupération du mot de passe

- **Description / fichiers :** dans [reset-password](../../pages/reset-password/index.php#L18), stocker séparément un jeton haché, expirant et à usage unique ; préserver le mot de passe jusqu’à validation et retourner une réponse générique. **P0 · L.**
- **Dépendances :** T0, schéma réel, migration additive, transport mail de test et décision sur les demandes déjà en cours.
- **Acceptation / tests :** ancien mot de passe valide après demande et échec d’envoi ; jeton valide change le bon compte une seule fois ; expiration, altération, rejeu, compte supprimé et erreur SQL refusés ; aucun faux succès ni fuite d’existence de compte.

### T7 — Contrôler la purge physique

**Décision du 3 novembre 2026 :** purge complètement abandonnée sur demande de l'utilisateur. Après une première préparation de confinement, les requêtes de purge et le mode CLI ont été retirés, ainsi que le nettoyage automatique et administrateur de l'historique de connexion. Voir la [règle de conservation](../security/conservation-donnees.md) et le [suivi](../security/plan-remediation.md#décision-du-3-novembre-2026--abandon-complet-de-la-purge). La proposition initiale de maintenance ci-dessous est remplacée par cette décision.

- **Description / fichiers actualisés :** retrait de l'ancien répertoire `scripts/clean/` et des nettoyages du bootstrap, de la connexion et de l'administration. **P0 · S/M.**
- **Dépendances :** faire supprimer les anciens cron/lanceurs lors d'une intervention d'hébergement autorisée ; aucun remplacement CLI.
- **Acceptation / tests :** ancienne route sans SQL ni inclusion, appels de nettoyage absents et bouton retiré ; aucun contexte HTTP ou CLI ne permet une purge. Vérifier syntaxe et déploiement sans toucher aux données.

### T8 — Sécuriser le déploiement

- **Description / fichiers :** construire un artefact minimal, vérifier FTPS et certificat, protéger les fichiers privés et documenter le retour arrière ; [workflow actuel](../../.github/workflows/deploy.yml#L1). **P0 · M/L.**
- **Dépendances :** T0 ; capacités et document root LWS vérifiés ; toute modification du workflow est une modification de production.
- **Acceptation / tests :** transfert chiffré vérifié, certificat invalide refusé, fichiers privés inaccessibles, anciennes routes fonctionnelles, déploiement et retour arrière exercés en préproduction ; rotation FTP coordonnée après sécurisation.

### T9 — Initialiser correctement la session

**Suivi du 3 novembre 2026 :** configuration des cookies déjà présente ; compte actif et rôle désormais relus depuis `lic_compte` dans le bootstrap avant les actions des pages. Le rôle mémorisé est écarté, un compte absent/supprimé ou un ID invalide invalide la session, et une erreur de vérification interrompt la requête en 503. Le widget ne fait plus de SQL. L'accueil utilise les inclusions partagées correctes ; l'inscription vérifie le résultat SQL puis régénère l'ID de session. Scénarios d'accès admin direct, révocation, suppression, erreur et authentification vérifiés avec PDO factice et HTTPS simulé ; validation MariaDB et cookies d'hébergement restante. Voir le [suivi](../security/plan-remediation.md#complément-du-3-novembre-2026--compte-actif-et-rôle-courant-t9).

- **Description / fichiers :** configurer la session avant démarrage ; résoudre le compte actif et le rôle sans dépendre de [navbar](../../widgets/navbar/index.php#L26). **P1 · M.**
- **Dépendances :** tests d’authentification et administration.
- **Acceptation / tests :** attributs de cookie observés corrects, session régénérée aux transitions appropriées, accès admin direct fonctionnel selon rôle, révocation et compte supprimé pris en compte.

### T10 — Ajouter une protection CSRF

**Suivi du 3 novembre 2026 :** déconnexion passée en POST avec le jeton existant ; GET et autres méthodes refusés, contrôle CSRF avant destruction de la session et expiration du cookie. Les helpers sont partagés sans accès SQL dans `scripts/csrf/index.php`. Le parcours et le formulaire ont été vérifiés sur fixtures avec sessions fictives et HTTPS simulé ; validation navigateur/hébergement restante. Voir le [suivi](../security/plan-remediation.md#complément-du-3-novembre-2026--déconnexion-en-post-avec-csrf).

- **Description / fichiers :** protéger les formulaires et [endpoint de notification](../../scripts/mark-notif-read/index.php) ; migrer la déconnexion vers POST. **P1 · M.**
- **Dépendances :** T9 et inventaire des actions modifiant l’état.
- **Acceptation / tests :** jetons absents ou invalides refusés, jeton valide accepté ; session expirée, AJAX et déconnexion testés.

### T11 — Rendre la création de liste atomique

**Suivi du 4 novembre 2026 :** création déjà transactionnelle avec `lastInsertId()` ; attribution aux administrateurs désormais limitée aux comptes actifs sans droit existant, préservant un copropriétaire administrateur. Suppression et transitions de visibilité sont aussi transactionnelles avec revalidation propriétaire sous verrou et rollback sur exception. Les 53 scénarios du test ciblé incluent T1/T2/T3/T4/T11 ; concurrence et contraintes MariaDB restent à vérifier. Commande : `python tools/tests/security_regressions.py`.

- **Description / fichiers :** employer `lastInsertId()` sur la même connexion et une transaction pour la [liste et ses autorisations](../../pages/modif-listes/index.php#L125). **P1 · M.**
- **Dépendances :** T0, T2, schéma et moteur réels.
- **Acceptation / tests :** créations simultanées associées aux bons propriétaires ; copropriétaires et administrateurs corrects ; échec à chaque étape sans état partiel.

### T12 — Fiabiliser l’échappement

- **Description / fichiers :** échapper les sorties de formulaires et d’[impression](../../pages/print-liste/index.php#L83), valider les URL et préserver la lecture des entités historiques. **P1 · M.**
- **Dépendances :** jeux synthétiques représentatifs ; comportement historique caractérisé.
- **Acceptation / tests :** accents, entités, guillemets et balises affichés correctement ; schémas d’URL interdits refusés ; pas d’injection dans les cas couverts.

### T13 — Ajouter CI et autoload

- **Description / fichiers :** introduire Composer, PSR-4, PHPUnit, PHPStan et contrôle de style progressif sans reformater tout le dépôt. **P1 · M.**
- **Dépendances :** T8 avant publication du nouvel artefact.
- **Acceptation / tests :** syntaxe et tests en CI, dépendances verrouillées, autoload d’une route pilote, artefact de production compatible avec PHP/extensions effectifs.

### T14 — Extraire la lecture des listes

- **Description / fichiers :** extraire repository et template de [listes](../../pages/listes/index.php#L43), en conservant la route. **P1 · M.**
- **Dépendances :** T13 ; tests de caractérisation et règle de visibilité documentée.
- **Acceptation / tests :** mêmes résultats et liens pour les listes accessibles, plusieurs propriétaires et le comportement public validé ; aucun changement de règles implicite.

### T15 — Créer tokens et composants UI

- **Description / fichiers :** étendre [style.css](../../css/style.css), créer des composants PHP et moderniser une page pilote. **P2 · M.**
- **Dépendances :** règles stabilisées et maquettes retenues.
- **Acceptation / tests :** affichage responsive et thèmes ; clavier, contraste, zoom, erreurs et fonctionnalités de la page vérifiés ; pas de déclaration de conformité RGAA sans audit dédié.

### T16 — Spécifier les fonctions futures

- **Description :** définir séparément archivage métier, images, signalement, PWA et Web Push, sans groupes familiaux. **P2 · M.**
- **Dépendances :** décisions produit, stockage, conservation et capacités LWS.
- **Acceptation / tests :** critères fonctionnels et sécurité propres, stratégie de données, règles de confidentialité, conditions de déploiement et retour arrière documentés avant développement.


## Suivi lot 1 audit V2

A02, A03, A07 et A13 : corrections locales du lot 1, avec migration 002 obligatoire avant activation sur cible. Voir [choix, migrations, retour arriere et preuves](../security/remediation-lot-1.md). Les constats et preuves historiques ci-dessus restent ceux de leur reference, pas les comportements attendus apres ce lot. Les comptes de format inconnu conservent leur compatibilite sans rehash ambigu ; leur transition exige un changement explicite du secret.

Aucune modification de base reelle, du workflow, aucun commit, push ou deploiement. T13/T14 et les autres anomalies restent ouverts selon leurs criteres propres ; la validation de cible et le NO GO de publication ne sont pas leves.


## Lot 2 de remédiation — 20 décembre 2026

A09/A10/A11/A12 traitées localement ; voir [décisions, migration, reprise et limites](../security/remediation-lot-2.md).
Migration 003 requise avant activation. Aucune opération réelle, aucun commit/push/déploiement ni changement du workflow.
Les corrections du lot 1 sont conservées. T13/T14 et le NO GO de publication restent ouverts selon leurs critères de cible.


## Lot 3 — 20 décembre 2026 : A08 et A04

- **A08** : annuaire duo supprimé, copropriétaire par adresse exacte, partage sans retour d'existence spécifique, droits affichés sans emails, quotas compte/source. Administration légitime conservée avec ses contrôles. Migration 004 requise avant activation.
- **A04** : étude de conservation livrée ; arbitrage humain et incohérence des mentions légales **toujours ouverts**. Aucune purge et aucun engagement public modifiés.
- Voir [décisions, limites, migration et validation](../security/remediation-lot-3.md). Lots précédents préservés ; T13/T14 et NO GO de publication inchangés. Aucun accès production, commit, push ni déploiement, aucun changement de workflow.

## Lot 4 — A04 : conservation et effacement

- Durées arbitrées, mécanismes et mentions légales révisés localement. Voir la
  [politique](../security/conservation-donnees.md) et le [bilan](../security/remediation-lot-4.md).
- Reste ouvert sur cible : migration 005, simulation de volumétrie, planification
  supervisée, rotation des journaux, offre LWS et preuve de reprise sans
  résurrection. Recette humaine non exécutée. T13/T14 et NO GO publication maintenus.
