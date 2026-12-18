# Backlog de modernisation PHP

**Établi le 3 novembre 2026** à partir de l’[audit](audit.md) de `develop` au commit `614eb9c`. Ce backlog est une proposition : aucun ticket ne constitue une autorisation de modification du code. Les dépendances sont des conditions techniques ou de décision ; les éléments P0 peuvent être préparés en parallèle, mais chaque implémentation reste un incrément séparé à valider.

## Lecture et suivi

**Vérification du 5 novembre 2026 :** le [nouveau bilan](../security/verification-backlog-2026-11-05.md) distingue les validations SQL/HTTPS désormais réalisées et les opérations distantes restantes. Docker a été repris ; PHP 8.2.35/MariaDB 10.11.19 sont testés avec données fictives. T13 est finalisé localement, T14/T15 implémentés, configuration privée R8 préparée et reliquats profil/création d’idée/récupération corrigés. T16 dispose de spécifications après décisions produit ; T17 ajoute le diagnostic privé et l’adaptateur Sentry désactivé. T0/T7 distant/T8/R8 réel et activation Sentry restent ouverts. Aucun état de production n’est déduit de ces résultats.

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
| 17 | [T17 — Logs et reporting](#t17--diagnostic-privé-puis-sentry) | P1 | M | Demande du 5 novembre ; T13/R8, configuration Sentry avant activation |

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

**Suivi du 4 novembre 2026 :** Composer et verrou compatibles PHP 8.2.35, autoload PSR-4 sur la déconnexion, PHPUnit, PHPStan niveau 8 et PSR-12 sur le nouveau code préparés. `composer check` passe localement sous PHP 8.5.11 ; l'artefact `--no-dev` et la route pilote sont testés sur une application fictive. La CI est préparée pour PHP 8.2.35 ; publication FTPS de l'artefact conditionnée à `T13_DEPLOY_READY=true` après validation T8/R8 et configuration de l'environnement protégé. Aucun déploiement effectué. Voir les [commandes, preuves et limites](../security/outillage-t13.md).

- **Description / fichiers :** introduire Composer, PSR-4, PHPUnit, PHPStan et contrôle de style progressif sans reformater tout le dépôt. **P1 · M.**
- **Dépendances :** T8 avant publication du nouvel artefact.
- **Acceptation / tests :** syntaxe et tests en CI, dépendances verrouillées, autoload d’une route pilote, artefact de production compatible avec PHP/extensions effectifs.

### T14 — Extraire la lecture des listes

**Suivi du 5 novembre 2026 :** repository PSR-4 utilisant le PDO partagé, adaptateur de route et templates livrés localement. Conservation explicitement validée de toutes les listes publiques visibles aux comptes connectés, des anciennes URL et des libellés de copropriétaires. Tests unitaires, vrai SQL et artefact `--no-dev` sous HTTPS local réussis ; préproduction restante.

- **Description / fichiers :** extraire repository et template de [listes](../../pages/listes/index.php), en conservant la route. **P1 · M.**
- **Dépendances :** T13 ; tests de caractérisation et règle de visibilité documentée.
- **Acceptation / tests :** mêmes résultats et liens pour les listes accessibles, plusieurs propriétaires et le comportement public validé ; aucun changement de règles implicite.

### T15 — Créer tokens et composants UI

**Suivi du 5 novembre 2026 :** amélioration de Bootstrap et des thèmes existants validée ; page pilote « Mes listes » modernisée avec composants PHP et état vide. Cinq configurations navigateur fictives vérifiées : responsive, clavier, zoom texte, thèmes et contraste des principaux liens/actions. Relecture utilisateur/lecteur d’écran et validation d’hébergement restent distincts d’un audit RGAA.

- **Description / fichiers :** étendre [style.css](../../css/style.css), créer des composants PHP et moderniser une page pilote. **P2 · M.**
- **Dépendances :** règles stabilisées et maquettes retenues.
- **Acceptation / tests :** affichage responsive et thèmes ; clavier, contraste, zoom, erreurs et fonctionnalités de la page vérifiés ; pas de déclaration de conformité RGAA sans audit dédié.

### T16 — Spécifier les fonctions futures

**Suivi du 5 novembre 2026 :** décisions précisées et documentées : [archives](spec-archives.md) logiques, inaccessibles par les anciens liens, restaurables par le développeur sur demande puis effaçables à six mois dans le seul périmètre validé ; [images](spec-images.md) par picker, photo Android ou import d’une copie validée depuis un lien ; [signalement](spec-signalement.md) d’une idée uniquement à l’admin ; [PWA installable](spec-pwa.md) sans hors ligne ni aucun Push. Spécifications préparées, implémentation séparée et prérequis d’hébergement conservés. Aucun effacement ni développement de ces fonctions ici.

- **Description actualisée :** définir séparément archivage métier, images, signalement à l’administrateur et PWA installable, sans groupes familiaux, sans mode hors ligne et sans Push. **P2 · M.** La proposition initiale de Web Push est remplacée par cette décision.
- **Dépendances :** décisions produit, stockage, conservation et capacités LWS.
- **Acceptation / tests :** critères fonctionnels et sécurité propres, stratégie de données, règles de confidentialité, conditions de déploiement et retour arrière documentés avant développement.

### T17 — Diagnostic privé puis Sentry

- **Demande du 5 novembre 2026 :** système de logs/reporting technique distinct du signalement d’une idée ; choix confirmé « socle local privé, puis Sentry ». **P1 · M.**
- **Local :** événements structurés par liste de champs autorisés, identifiant corrélé, réponse publique générique, fichier privé borné sans effacement ni troncature et rapport CLI en lecture seule. Tests de non-divulgation et de panne ; voir [l’observabilité](../security/observabilite.md).
- **Adaptateur préparé :** SDK officiel 4.35.0 verrouillé, reconstruction des événements par liste de champs autorisés, transport fictif et panne simulée testés ; production `--no-dev` depuis cache préchargé, construction hors réseau. Désactivé par défaut ; aucun événement réel envoyé.
- **Suite :** projet hébergé existant confirmé, région encore à préciser ; DSN privé, accès, conservation, extensions/transport LWS et activation externe restent à valider séparément.
- **Acceptation :** mots de passe, URL/jetons, cookies, corps de requêtes et messages SQL absents des événements ; panne de reporting sans fuite ni faux succès. Activation et recette externe séparément autorisées.
