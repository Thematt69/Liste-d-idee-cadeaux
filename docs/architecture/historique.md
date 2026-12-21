# Historique des audits, décisions et validations

<a id="sous-phase-56"></a>
## 19–20 décembre 2026 — Sous-phase 5.6 : harmonisation et bilan de phase 5

Revue indépendante de 5.1 à 5.5 sur l'arbre de travail : corrections de palette et de focus, cartes de listes à nouveau soulignées, lecture des vidéos d'erreur à la demande et notifications replacées dans le flux sans masquer la navigation. Les contrôleurs métier, droits, sessions, transactions et protections CSRF sont inchangés.

- Vérification ciblée sur l'hôte : lint PHP, 91 contrôles sécurité, 21 récupération, 118 Web et sept requêtes CGI. Dernière suite complète Docker sur le projet jetable `lic-phase56-test-a117ef` confirmée au code de sortie 0 à la reprise : PHPStan, MariaDB et Chromium/HTTPS avec Mailpit et CAPTCHA fictifs ; CGI testé sur l'hôte seulement.
- Texte extrait, A4 et rendu raster inspectés pour les trois rôles : aucune information de réservation dans le PDF propriétaire. Captures finales examinées à 320 px en sombre et 1440 px en clair. Deux exports Composer identiques sur 109 fichiers, dont 97 correspondent au contenu des sources. Les trois volumes persistants du projet de développement ont été retrouvés intacts après nettoyage des seuls projets de test.
- Le [bilan de phase 5](../ui-ux/bilan-phase-5.md) consigne les preuves, le périmètre des tests et la recette restante. Conservation et éventuel remplacement du lien exposé à arbitrer ; aucune révocation. Aucun audit RGAA complet, validation sur cible, commit, push ni déploiement. La phase 6 n'est pas engagée.

<a id="sous-phase-55"></a>
## 19 décembre 2026 — Sous-phase 5.5 : administration, notifications et pages statiques

Sur `v2/modernisation-php` à partir de `70201d9` et des modifications locales antérieures : formulaire administratif, notifications, plan du site, déclaration d'accessibilité, CGU, mentions légales et pages d'erreur harmonisés avec Éclat essentiel. La lecture d'une notification attend la confirmation du serveur ; en cas d'échec, elle reste visible avec un message et une possibilité de réessai. Routes, autorisations, CSRF, transactions et statut RGAA déclaré conservés. Le formulaire de notification est la seule gestion administrative existante ; aucune interface de gestion des utilisateurs n'a été créée.

- Vérifications ciblées : syntaxe des neuf fichiers PHP modifiés et du JavaScript, 91 scénarios sécurité, 118 scénarios Web et sept contrôles CGI sur l'hôte. Syntaxe Python vérifiée par Pylance.
- Suite Docker complète réussie sur projet jetable : PHPStan, 91 scénarios sécurité, 21 récupération, 118 Web, MariaDB et Chromium/HTTPS avec courrier et CAPTCHA fictifs. L'image ne possède pas `php-cgi` ; les contrôles CGI ont été exécutés sur l'hôte. Les contrôles navigateur incluent administration, rôles, notifications, pages statiques et erreurs, clavier, thèmes et quatre largeurs de 320 à 1440 px, avec contrastes ciblés. Deux régressions constatées pendant la validation, retour de focus et contraste du bouton administratif sombre, ont été corrigées et retestées.
- Artefact Composer construit depuis les sources finales : onze fichiers concernés comparés aux sources, autoload chargeable ; vérifications complémentaires intégrées à la construction. Composer hors réseau n'a pas pu consulter les données d'avertissement de dépendances : aucun audit de ces avis n'est prétendu. Le projet de développement persistant reste actif, sans réinitialisation de volumes.
- Le retrait d'un lien donnant potentiellement accès à une liste dans la déclaration a été autorisé après exposition de son paramètre dans une sortie d'outil ; sa révocation doit être évaluée séparément. Les mentions légales annoncent une purge automatique contraire à la décision locale de conservation ; leur texte reste inchangé et doit être revu par le responsable.

Les contrôles ciblés ne sont pas un audit RGAA. Lecteurs d'écran, autres navigateurs et hébergement cible restent à vérifier ; T13 et T14 restent ouverts. Aucun commit, push ni déploiement.

<a id="sous-phase-36"></a>
## 19 décembre 2026 — Sous-phase 3.6 et bilan local de phase 3

L'administration conserve sa route comme contrôleur HTTP et utilise un template séparé ; les destinataires sont lus avant rendu. L'orchestration des courriels est dans le service après commit : échecs signalés et autres destinataires encore traités. Le contrôleur du formulaire de liste prépare les états d'affichage des droits ; les vérifications serveur des mutations restent inchangées. Les widgets communs sont conservés, ainsi que la lecture dédiée des notifications. Les pages statiques, adaptateurs HTTP et conditions de rendu simples ne reçoivent pas de couches artificielles. Aucun changement de SQL, de transaction, de route ou de CSS.

- Tests ciblés sur fixtures : 96 scénarios Web et 7 CGI, dont destinataires échappés, CSRF, courriel absent ou en échec, et affichage des droits propriétaire, administrateur, soi-même et lecteur.
- Une suite complète sur projet Compose jetable et images distinctes : lint PHP 8.2.35, PHPStan, 91 scénarios sécurité, 21 récupération, 96 Web, MariaDB et Chromium/HTTPS avec Mailpit. Le nouveau template répond 403 en accès direct sur le banc. CGI absent de l'image ; les 7 contrôles ont réussi sur l'hôte. Le projet et ses volumes de test ont été retirés.
- Un artefact Composer local construit : autoload présent, contrôleurs chargeables et 70 fichiers des répertoires applicatifs comparés, identiques aux sources. La requête Packagist a été annulée par la désactivation réseau de Composer ; aucune dépendance applicative n'était à télécharger. Les images de base étaient en cache.
- Aucun nouveau comparatif de captures avant/après pour l'administration ni pour les droits de liste ; les tests vérifient les états et le contenu, pas une parité visuelle exhaustive. Les captures précédentes des listes, idées et impression restent identiques sur les parcours rejoués.

La phase 3 architecturale est terminée localement et la préparation UI/UX de phase 4 peut commencer. T13 et T14 restent ouverts : construction en CI et livraison de l'artefact, protection HTTP et compatibilité sur l'hébergement, recette des droits et données historiques en préproduction et retour arrière. Les tests isolés ne prouvent pas ces points. Aucun commit, push, changement du workflow ni déploiement.

<a id="sous-phase-35c"></a>
## 19 décembre 2026 — Sous-phase 3.5c : pages d'identité

Les routes de connexion, inscription, compte et récupération gardent les bootstraps, contrôles HTTP, sessions, validations et appels aux services. Les quatre templates sont séparés ; [ProfileController](../../src/Controller/ProfileController.php) prépare les lectures du profil et de l'historique. Aucun changement de SQL, transaction, courriel, widget ou CSS.

- Après chaque migration : lint des fichiers PHP et tests ciblés sur fixtures. Les tests de connexion et d'inscription couvrent notamment les mots de passe historiques, les sessions et CSRF ; le compte couvre aussi lectures, échappement, compte absent et mises à jour ; la récupération conserve ses 21 scénarios de jeton, CAPTCHA et courrier fictifs.
- Chromium sur HTTPS et MariaDB fictive : dix captures du contenu principal identiques avant/après, à 390 et 1440 px, pour connexion, inscription, demande de récupération, lien invalide et compte. Pour le compte, référence reconstituée à partir du code avant séparation ; l'historique variable est ramené à une ligne avec date et adresse fixes avant les captures. Les données réelles de l'historique restent vérifiées séparément sur fixture.
- Suite complète exécutée une fois sur une base neuve : PHP 8.2.35, lint, PHPStan, 91 scénarios sécurité, 21 récupération, 91 Web, MariaDB et Chromium/HTTPS avec Mailpit. Les cinq nouveaux fichiers internes répondent 403. CGI absent de l'image ; sept contrôles CGI passent sur l'hôte.
- Artefact Composer : une première construction avec réseau entièrement désactivé a échoué sur les étapes d'images de base, dont le cache dépend du mode réseau. La construction suivante utilise ces étapes en cache ; l'installation Composer applicative reste hors réseau. L'autoload charge le contrôleur et les 44 fichiers `src/`, templates, routes et règles Apache comparés sont identiques aux sources. Aucun test de l'hébergement, commit, push ni déploiement.

<a id="sous-phase-35b"></a>
## 19 décembre 2026 — Sous-phase 3.5b : édition des listes et idées

Sur `develop` à partir de `5e55ec0` et des changements locaux préexistants, les routes conservent bootstraps, validations, choix HTTP et appels aux services. [ListFormController](../../src/Controller/ListFormController.php) prépare les données de liste, candidats et droits ; [IdeaFormController](../../src/Controller/IdeaFormController.php) prépare les états du formulaire d'idée. Les [templates](../../templates/) ne réalisent plus les lectures métier. Aucun changement de SQL, transaction, route, widget ou CSS.

- Après chaque migration : lint des trois fichiers PHP, 91 scénarios sécurité et respectivement 86 puis 89 Web ; sept contrôles CGI sur l'hôte. Les fixtures couvrent notamment création solo/duo, liste privée ou partagée, refus lecteur, échappement, propriétaire et états de réservation du modérateur.
- Chromium sur HTTPS et MariaDB fictive : seize captures du contenu principal identiques avant/après, à 390 et 1440 px. Préfixes SHA-256 :

| Formulaire | État | 390 px | 1440 px |
| --- | --- | --- | --- |
| Liste | Création solo | `d773cae15b0a` | `0acf52ec556c` |
| Liste | Création duo | `ab0e98e71692` | `7223fdc8bc5f` |
| Liste | Modification propriétaire | `dcc7e31df930` | `3ffc40863175` |
| Liste | Refus lecteur | `f43ee3e44d79` | `3ad8f91f4620` |
| Idée | Création propriétaire | `5550f1929cee` | `0c1654f5876e` |
| Idée | Modification propriétaire | `6454ef781e30` | `376c35db9b15` |
| Idée | Modification modérateur | `55e5c7225846` | `e70df3baf1f6` |
| Idée | Refus lecteur | `0eb2f9f88adc` | `d55a86d7290d` |

- Suite complète exécutée une fois sur une base neuve : PHP 8.2.35, lint, PHPStan, 91 scénarios sécurité, 21 récupération, 89 Web, MariaDB et navigateur HTTPS avec Mailpit. Les quatre nouveaux fichiers internes répondent 403. CGI absent de l'image ; sept contrôles CGI passent sur l'hôte.
- Artefact Composer construit une fois : les deux contrôleurs sont chargeables par PSR-4 ; 37 fichiers `src/`, templates, routes et règles Apache comparés sont identiques aux sources. Composer a signalé une requête Packagist annulée car le réseau était désactivé ; les dépendances applicatives n'ont pas nécessité de téléchargement. Aucun test d'hébergement, commit, push ni déploiement.

<a id="sous-phase-35a"></a>
## 19 décembre 2026 — Sous-phase 3.5a : consultation et impression

Les routes conservent leur bootstrap et leurs décisions HTTP. La consultation garde la réservation, le conflit 409 et le premier accès public par POST avec CSRF ; l’impression ne crée pas de droit et conserve son alerte si la liste est inaccessible. Le [contrôleur de lecture](../../src/Controller/IdeaListController.php) prépare les propriétaires et les idées pour les [vues de consultation](../../templates/idees/) et [d’impression](../../templates/print-liste/index.php). Il ne recherche pas le réservant et ne transmet aucun indice de réservation pour un propriétaire. Le statut « Acheté » reste distinct. Aucun changement de SQL, de transaction, de widget ni de CSS.

- Après la consultation : lint, 91 scénarios sécurité et 75 Web. Après l’impression : lint et 82 scénarios Web, dont les cas modérateur, achat avec nom à échapper, liste inaccessible et paramètre absent ou invalide.
- Sous Chromium/HTTPS, les huit captures PNG du contenu principal (consultation) ou du conteneur imprimable (impression) sont identiques avant/après sur la liste limitée fictive. Préfixes des empreintes SHA-256 comparées :

| Route | Rôle | 390 px | 1440 px |
| --- | --- | --- | --- |
| Consultation | Propriétaire | `a5ac4bb0d3a7` | `d4cf22017628` |
| Consultation | Lecteur | `bc06b4cd020c` | `232071501e9a` |
| Impression | Propriétaire | `0666dee7dff8` | `174748a96049` |
| Impression | Lecteur | `2bb3b959fef3` | `101950efd8fa` |

- Suite complète exécutée une fois sur une base neuve : lint PHP 8.2.35, PHPStan, 91 scénarios sécurité, 21 récupération, 82 Web, tests MariaDB (verrous, rollback, réservations concurrentes), Chromium/HTTPS et Mailpit. Impression automatique et génération PDF confirmées ; les captures ci-dessus comparent le rendu écran, pas les octets du PDF. Les quatre nouveaux fichiers internes répondent 403 en accès direct. Les sept contrôles CGI, non disponibles dans l’image, passent sur l’hôte.
- Artefact Composer construit une fois : nouveau contrôleur chargeable par PSR-4 ; les 25 modules, les quatre templates, les deux routes et les règles Apache exportés sont identiques aux sources. Aucune validation d’hébergement, aucun commit, push ni déploiement.

## 19 décembre 2026 — Sous-phase 3.4 : page « Mes listes »

La route conserve son bootstrap et son contrôle de compte. Les lectures des listes et de leurs propriétaires sont terminées avant le rendu ; les règles SQL, les widgets et les ressources visuelles n'ont pas changé. Le [modèle de migration](architecture-cible.md#modèle-de-migration-des-listes) décrit les responsabilités de chaque fichier.

- Les neuf nouveaux scénarios Web passent avant et après extraction : visite anonyme, liste vide, zéro à trois propriétaires, compte courant à différentes positions, noms historiques ou à échapper, lien avec caractères réservés.
- Sous Chromium/HTTPS, les cartes du propriétaire fictif ont le même ordre et les mêmes destinations. Les captures PNG du contenu principal avant/après ont la même empreinte SHA-256 à **390 px** (`65b56c272f1838b78da6036dbc757b7fc1821afd83b0234fc60f3b76f2c78b2f`) et **1440 px** (`5ead78eeb024b66521f0bc7580c85373789b3eb3a5d7f0d58d8f6b8127467fe7`).
- Lint et PHPStan réussis. Sur l'hôte : 91 scénarios sécurité, 21 récupération, 75 Web et 7 requêtes CGI. Suite complète réussie sur le banc jetable PHP 8.2.35/MariaDB 10.11.19/Chromium/Mailpit, y compris les refus HTTPS 403 du contrôleur et du template.
- Artefact Composer reconstruit localement : 24 modules PHP sous `src/`, contrôleur chargeable par PSR-4, route, template, contrôleur et règles Apache identiques aux sources. Pas de validation d'hébergement, de commit, de push ni de déploiement.

## 19 décembre 2026 — Sous-phase 3.3 validée localement

Validation des formulaires centralisée sans changer les réponses des routes. Partage des règles et prédicats de droits de liste ; vérification de session et CSRF sur des dépendances explicites. Le bootstrap, les adaptateurs de rendu et de transport, les transactions et les verrous restent à leur place.

Le lint PHP et PHPStan passent. Régressions sur l'hôte : 91 sécurité, 21 récupération, 66 Web et 7 requêtes CGI. Suite complète sur un projet Docker jetable, avec images distinctes du banc de développement : PHP 8.2.35, MariaDB, Chromium/HTTPS et Mailpit. Le test de repository vérifie aussi le refus de réserver avec un droit lecteur doublé d'un rôle propriétaire ou modérateur. L'artefact Composer reconstruit contient 23 modules et les fichiers applicatifs comparés sont identiques aux sources ; les classes de la sous-phase sont chargeables par PSR-4.

La 3.4 peut commencer localement sur la séparation préparation/rendu de la page des listes. T13 et T14 restent ouverts ; aucune validation d'hébergement, aucun commit, push ni déploiement.

## 18 décembre 2026 — Sous-phase 3.3, validations et droits

Extraction des validations communes, de la lecture du compte de session et de l'accès aux listes ; injection de l'échappement dans les courriels. Les services de listes refusent les données invalides avant leur transaction. Une règle PHP commune couvre l'édition des idées ; les contrôles SQL et verrous restent en place. Le bouton de suppression propriétaire, masqué par une variable absente, est rétabli et testé face au modérateur.

Vérifications : PHP 8.2.35 et PHPStan ; 91 scénarios sécurité, 21 récupération, 66 Web et sept contrôles CGI sur l'hôte ; validations et refus de service ; MariaDB, droits, rollback, réservations concurrentes, navigateur HTTPS et Mailpit isolés. La suite Docker utilise un projet et des images propres pour préserver le banc de développement existant. L'artefact Composer reconstruit contient l'autoload et les 22 modules `src/` identiques aux sources locales. Les validations HTTP, les fonctions globales des adaptateurs et les règles SQL restent partiellement réparties : la sous-phase n'est pas déclarée achevée.

## 18 décembre 2026 — Sous-phase 3.3, courriels et authentification

Regroupement de la composition des courriels de récupération, réservation et administration dans `NotificationMailer`, avec transport injecté. Les copies, l'échappement et le moment d'envoi après transaction sont conservés. L'enregistrement de connexion est déplacé dans le repository d'authentification ; l'adresse est transmise par la route.

Vérifications : `py -3 tools/local/dev.py test` avec PHP 8.2.35 et PHPStan, 91 scénarios sécurité, 21 récupération, 65 Web, test isolé des courriels, MariaDB et navigateur HTTPS avec Mailpit. CGI absent de l'image ; sept contrôles CGI ont réussi séparément sur l'hôte. Les règles transverses demeurent partiellement réparties entre fonctions globales, routes et services : la sous-phase ne doit pas être déclarée entièrement achevée. Aucun déploiement.

## 18 décembre 2026 — Phase 3, profil et autres parcours

Extraction du profil et de la récupération, des écritures de listes et d'idées et de la création des notifications administratives. Transactions et verrous restent dans les services et requêtes injectés avec le PDO existant ; les routes valident encore les entrées, produisent les réponses et rendent le HTML. Les courriels et les helpers transverses restent procéduraux. Contrôleurs et templates séparés restent à faire ; la phase n'est pas terminée.

Les suites isolées ont été relancées après chaque extraction. Le banc PHP 8.2.35 inclut PHPStan, tests simulés et navigateur HTTPS avec MariaDB et Mailpit : récupération à usage unique, profil, création et partage de liste, droits et réservation concurrente. Les tests ne valident pas l'hébergement distant.

## 18 décembre 2026 — Phase 3, incréments supplémentaires

Extraction partielle de la connexion et de l'inscription, de la lecture des idées et de l'impression, de la réservation et des notifications. Les routes et la présentation historiques restent en place ; profil, récupération, gestion des listes et idées, administration, courriels, contrôleurs et templates restent à migrer. Les services d'identité appellent encore des helpers globaux.

La suite `py -3 tools/local/dev.py test` a réussi sur PHP 8.2.35 : PHPStan, 89 scénarios sécurité, 21 récupération, 65 Web, MariaDB et navigateur HTTPS isolés, dont réservation concurrente et inscription suivie d'une connexion. Le contrôle CGI est ignoré dans l'image ; sept contrôles CGI ont été exécutés séparément sur l'hôte. Ces tests ne prouvent pas le fonctionnement de l'hébergement.

Un artefact local Composer a été construit : 59 fichiers applicatifs suivis ou modules ont été comparés sans différence, l'autoload est présent et les dossiers internes vérifiés sont exclus. L'installation Composer applicative est hors réseau ; la construction complète dépend des images et étapes de base. Le workflow FTP n'a pas été modifié et ne produit pas cet artefact. Aucun déploiement n'est validé.

## 18 décembre 2026 — Phase 3, premier incrément local

Sur `develop` à partir de `5e55ec0` et des changements locaux des phases 1 et 2 : autorisation d'une migration progressive autonome, sans publication ni modification du workflow. Ajout de Composer/PSR-4 et extraction des lectures de listes et de leurs propriétaires dans un repository PDO injecté. Les routes, le SQL de visibilité, les sessions, les contrôles et le HTML sont conservés. Le répertoire généré est séparé du `vendor/` préexistant et les chemins internes sont refusés par Apache local.

Suite `py -3 tools/local/dev.py test` réussie avant et après extraction : PHP 8.2.35, PHPStan, 89/21/60 scénarios simulés, MariaDB et navigateur HTTPS isolés. Le test MariaDB spécifique couvre visibilité, propriétaires, doublons et suppressions logiques. Le contrôle CGI est ignoré dans l'image ; PSR-12 est vérifié sur le nouveau module. Cette preuve ne qualifie ni l'infrastructure distante ni les autres extractions.

Les autres parcours, contrôleurs, services et templates restent à migrer. Le workflow actuel ne génère pas l'autoload : publication interdite en l'état ; construire un artefact, tester la protection HTTP et les routes en préproduction avant toute intervention autorisée.

18 décembre 2026 — [Banc de phase 2 et journal de vérification](../security/environnement-phase-2.md) : copie procédurale de develop, données fictives et réseau interne. Aucun rapprochement de branches ni déploiement.

Journal associé à l’[audit](audit.md), à l’[architecture cible](architecture-cible.md), au [plan](plan-migration.md) et au [backlog](backlog.md). Il est destiné à une reprise sans accès à la conversation.

## Règles de conservation

Ajouter une entrée datée après chaque audit, validation, changement important ou incrément, avec branche/commit, preuves et tests lorsqu’ils sont connus. Distinguer proposition, décision explicite, validation et réalisation. Ne jamais supprimer une ancienne décision : indiquer quelle nouvelle entrée la remplace et pourquoi. Avant de remplacer une version documentaire présente, la copier sous `archives/` avec une date et un nom explicites ; conserver les versions antérieures et ne pas y exporter de secrets, jetons ou données personnelles. Mettre à jour les autres documents concernés et les statuts du backlog sur preuve.

## 3 novembre 2026 — Audit initial et proposition

**Référence examinée :** branche `develop`, commit `614eb9c`. **Méthode :** lecture statique locale, sans contact avec la production ni test sur données réelles.

### Décisions et contraintes explicitement fournies

- Viser l’option D : PHP natif structuré, sans framework complet imposé et sans réécriture complète.
- Conserver comptes, mots de passe, listes, idées, autorisations, réservations, relations et données archivées ; aucune transformation destructive de la base de production.
- Maintenir la disponibilité, les routes et liens autant que possible ; prévoir déploiements contrôlables et retour arrière.
- Les groupes familiaux sont définitivement abandonnés ; les anciennes maquettes correspondantes sont exclues.
- La PWA Android est une évolution optionnelle, distincte de la modernisation visuelle.
- L’implémentation ne commence qu’après validation explicite du plan ; ensuite, chaque incrément de code exige une validation avant modification et une nouvelle validation avant le suivant. Pas de commit, push ni déploiement sans demande explicite.

### Résultats et statut

Les risques principaux concernent le profil, les permissions de listes et d’idées, les réservations, la récupération du mot de passe, une écriture par nom non unique, une purge physique potentiellement accessible et le transport de déploiement. Ils sont détaillés dans l’[audit](audit.md#registre-des-risques), avec leurs conditions et limites.

**Recommandation :** corriger les risques prioritaires par incréments indépendants, puis extraire progressivement services, repositories, contrôleurs et templates. Premier incrément proposé : [T1, profil par ID de session](backlog.md#t1--cibler-le-profil-par-id-de-session).

**Validation :** le plan et T1 ont été proposés ; aucune validation explicite de leur implémentation n’est enregistrée. Aucun changement applicatif, migration, action sur des données, branche, commit, push ou déploiement n’a été réalisé au titre de cet audit.

**Vérifications :** 27 fichiers PHP ont passé `php -l` avec PHP 8.5.11 local. Aucun test fonctionnel, SQL, d’accès réel, visuel ou en production. Le graphe Graphify existant était associé à un commit antérieur et sa commande locale a échoué. Schéma SQL, configuration serveur, sauvegardes et état de production non vérifiés.

## 3 novembre 2026 — Premier export documentaire

**Demande explicite :** créer quatre documents dans `docs/architecture/` pour conserver l’audit, l’architecture proposée, le plan et cet historique, sans modifier code, configuration ou données. Cette demande ne vaut pas validation du plan.

**Résultat alors annoncé :** création de `audit.md`, `architecture-cible.md`, `plan-migration.md` et `historique.md` ; vérification des liens de fichiers et de `git diff --check`. Les fichiers étaient alors non suivis par Git et aucun commit n’a été créé.

## 3 novembre 2026 — Reconstitution et export documentaire

**Nouvelle demande explicite :** disposer de six documents versionnables, dont un index et un backlog opérationnel, avec historique et preuves. Aucun changement applicatif, de configuration, de dépendances ou de données n’est autorisé.

**Constat :** au début de cette intervention, `docs/architecture/` était vide et Git ne signalait aucun fichier documentaire suivi ou non suivi. Les quatre documents annoncés précédemment n’étaient donc pas disponibles sur disque ; la cause de leur absence est inconnue. Aucune ancienne copie présente n’a été écrasée, et aucune archive exacte de ces fichiers absents ne peut être produite depuis le dossier.

**Action documentaire :** reconstitution des conclusions et décisions à partir des résultats conservés dans l’échange ; création de [l’index](README.md), [l’audit](audit.md), [l’architecture cible](architecture-cible.md), [le plan](plan-migration.md), [le backlog](backlog.md) et du présent journal. La feuille de route et les tickets sont désormais séparés pour faciliter le suivi. Cette reconstitution n’est pas une validation de l’architecture ni un nouvel audit de production.

## Décisions et informations en attente

Renseigner les réponses dans une nouvelle entrée ; ne pas transformer une recommandation en décision sans validation explicite.

1. **Plan et T1 :** validation générale, puis autorisation et périmètre exact du premier incrément.
2. **Partage :** listes publiques énumérées ou accessibles seulement par lien ; conséquences d’un changement de visibilité sur anciens liens et droits.
3. **Rôles :** pouvoirs des propriétaires, modérateurs et lecteurs ; copropriétaires, dernier propriétaire et accès automatique des administrateurs.
4. **Réservations :** qui réserve, annule et voit l’identité ; effets d’une modification ou suppression d’idée réservée.
5. **Conservation :** suppression versus archivage, restauration, durées et conséquences d’une suppression de compte sur les relations.
6. **Courriels :** politique de copie cachée, notamment pour les liens sensibles.
7. **Infrastructure :** offre et panneau LWS, document root, espace privé, FTPS, version et extensions PHP, SSH, cron, préproduction, sauvegarde et restauration.
8. **Base :** schéma, moteur, contraintes, index, doublons et état des données historiques.
9. **Instructions d’agent :** les instructions Copilot ciblées actuelles déconseillent de nouvelles couches de services ; si le plan est validé, prévoir leur adaptation dans un incrément distinct.

## 3 novembre 2026 — Incrément 8, gouvernance et préparation du déploiement

**Autorisation :** l'utilisateur a demandé l'implémentation du plan P0, puis les incréments successifs, et a fourni à nouveau le plan en demandant le correctif suivant. Cette entrée complète les validations initialement en attente ci-dessus. Elle n'autorise pas un commit, push, déploiement, changement de secrets, migration ou action sur la production.

**Référence locale :** `764483d` au début de l'intervention, arbre de travail propre. Les correctifs applicatifs, CSRF, sessions, URL et le lint CI sont présents dans l'historique Git ; le [suivi P0](../security/plan-remediation.md) en donne les références. Le serveur déclaré dans l'échange est MariaDB 10.11.19 avec PHP 8.2.35 ; la mise en place de la base Docker locale est en pause. Aucun état de déploiement ou de migration n'en est déduit.

**Préparation locale :** création de la [politique opérationnelle](../security/politique-agents.md) et du [plan de remédiation](../security/plan-remediation.md), harmonisation d'AGENTS/Copilot/Cline sur la session, HTTPS et les effets d'exécution ; ajout de compléments à l'audit et au backlog sans supprimer les constats historiques. Le README décrit les mécanismes sans prétendre à une couverture systématique.

**Workflow :** filtres de publication des fichiers internes, contrôle de branche `main` pour le job FTP, sérialisation des transferts et retrait de la persistance des identifiants de checkout. Le lint conserve PHP 8.2.35 avec un montage en lecture seule et un délai de dix minutes. La configuration des approbateurs, protections GitHub, FTPS et fichiers déjà publiés reste à vérifier avec le responsable. Le déclenchement automatique sur `main` reste présent.

**Vérification :** YAML du workflow et frontmatter des trois consignes PHP/sécurité validés avec le parseur YAML de Prettier déjà installé ; 13 cas de fichiers internes exclus et les 51 fichiers applicatifs suivis conservés par les motifs glob contrôlés avec minimatch ; 114 liens locaux et ancres vérifiés ; `git diff --check` sans erreur. Relecture indépendante du diff sans blocage identifié. Aucun fichier PHP modifié. La CLI Graphify a de nouveau échoué au lancement ; aucune reconstruction ni installation n'a été tentée. Aucun test applicatif/SQL, exécution GitHub Actions, transfert FTP, purge, migration ou envoi de mail n'a été exécuté.

**État :** préparation locale de l'incrément 8, validation CI et infrastructure restantes. La purge, les secrets et les tests isolés restent prioritaires et non clôturés. Retour arrière : patch ciblé des consignes/workflow ; toute opération sur des données ou accès réels exige sa procédure propre.

## 3 novembre 2026 — Confinement de la purge, R7

**Étape historique remplacée par l'abandon complet de la purge consigné dans l'entrée suivante.**

**Autorisation et état initial :** demande de passer au correctif suivant selon le plan P0 ; HEAD `764483d`. Les changements de gouvernance de l'incrément 8 étaient déjà dans l'index et sont préservés. L'entrée de `scripts/clean/index.php` chargeait session et bootstrap SQL sans garde d'accès ; aucun inventaire distant des protections ou cron n'a été effectué.

**Correctif alors préparé :** refus de tout SAPI autre que `cli` avant inclusion et SQL ; règle Apache `Require all denied`. Le script ne chargeait plus le bootstrap Web et ne se connectait plus automatiquement. Un mode CLI exigeait une constante booléenne et le PDO `$bdd` fourni par un lanceur privé. Ces critères, instructions SQL et procédure CLI ont ensuite été retirés selon la [décision de conservation](../security/conservation-donnees.md).

**Vérifications :** `php -l` réussi ; sur copie temporaire isolée, sept refus HTTP 403 sans cache, six refus CLI avec code de sortie 1 et une entrée CLI autorisée simulée avec un PDO sans connexion interrompant avant la première requête. Aucun SQL ni script applicatif partagé exécuté. Les 41 liens locaux/ancres des documents concernés sont valides ; `git diff --check` sans erreur et diff relu. Apache, tâches planifiées, déploiement et fonctionnement SQL de la maintenance non vérifiés.

**État et préservation :** confinement préparé localement uniquement ; aucun changement distant, purge ou donnée modifiée. Les anciens appels HTTP et appels CLI directs doivent être inventoriés avant déploiement, puis remplacés seulement selon une procédure de maintenance autorisée. Les secrets R8 restent à traiter séparément. Un retour arrière éventuel doit conserver un refus HTTP côté serveur avant rétablissement de l'ancien code.

## 3 novembre 2026 — Abandon complet de la purge

**Décision explicite :** « Retire le principe de purge complètement ». Cette demande remplace le confinement avec possibilité de maintenance CLI proposé à l'étape précédente.

**Changements locaux :** retrait de tout le SQL de purge, de son autorisation CLI, du helper de nettoyage de l'historique, de son appel à la connexion, du traitement POST et du bouton administrateur. L'ancienne route est un fichier inerte qui retourne HTTP 410 ou quitte en CLI avec code 1, sans inclusion ni SQL ; la règle Apache de refus est conservée. Les références spécifiques au nettoyage dans l'extracteur Graphify sont retirées sans exécuter l'outil. La procédure de maintenance est remplacée par la [règle de conservation](../security/conservation-donnees.md) ; AGENTS, README, politique, suivi et backlog sont alignés.

**Validation :** `php -l` réussi sur les quatre fichiers PHP modifiés ; syntaxe Python compilée sans exécuter l'extracteur ; anciens appels/fonction/autorisation absents du code actif. Sur une copie temporaire isolée, six cas HTTP retournent 410 et deux cas CLI quittent avec code 1, y compris avec l'ancien contexte autorisé, sans SQL. Les 146 liens locaux/ancres sont valides ; `git diff --check` sans erreur. Aucune donnée réelle ni tâche distante n'est modifiée ; les anciens cron/lanceurs doivent être supprimés par le responsable lors d'une intervention autorisée. Aucun lanceur de remplacement n'est à créer.

## 3 novembre 2026 — Déconnexion en POST avec CSRF

**Autorisation et référence :** demande de passer au correctif suivant ; HEAD `11e3fa1`, arbre de travail propre. L'abandon de la purge est conservé. Ce correctif complète l'incrément 7 / T10.

**Changements :** remplacement du lien de déconnexion par un formulaire POST avec jeton ; exigence HTTPS, refus des méthodes différentes et des jetons invalides avant destruction de session. Le succès vide la session, expire son cookie avec ses attributs, détruit la session serveur et redirige en 303 avec sortie immédiate. Les helpers CSRF sont extraits à l'identique dans `scripts/csrf/index.php` et partagés par le bootstrap et la déconnexion sans accès SQL pour celle-ci.

**Vérifications locales :** `php -l` réussi pour les quatre fichiers PHP concernés ; helpers CSRF comparés à la référence, identiques après extraction ; tests sur copies temporaires des scripts et du widget avec données de session fictives et contexte HTTPS simulé. Formulaire POST et jeton rendus, GET/HEAD/PUT/DELETE refusés sans perdre la session, jetons manquants/invalides/tableaux/croisés refusés, redirection HTTPS préservant POST, succès avec champ ou en-tête, expiration du cookie, destruction du stockage serveur et refus du rejeu vérifiés. Les 49 liens locaux/ancres du suivi concerné sont valides et `git diff --check` passe. Le suivi de conservation a aussi été aligné sur l'absence effective du répertoire `scripts/clean/` dans la référence courante.

**Limites :** aucune connexion SQL ni action distante ; pas de test navigateur ou TLS réel. La vérification des cookies sur l'hébergement et du compte actif/rôle admin reste à effectuer dans les incréments correspondants. Retour arrière éventuel par patch ciblé, en tenant compte du fait que rétablir un lien GET réintroduit le défaut CSRF de déconnexion.

## 3 novembre 2026 — T9, compte actif et rôle avant les actions

**Autorisation et référence :** l'utilisateur demande le correctif suivant selon le backlog ; HEAD `49ca90a`, arbre de travail propre. T9 conserve un reliquat local sur le compte actif et le rôle courant ; les prérequis d'hébergement de T0/T8 restent à valider séparément.

**Correctif :** nouveau helper de session dans `scripts/auth/index.php`, appelé par le bootstrap après initialisation du PDO partagé et avant les contrôles des pages. Le rôle mémorisé est écarté puis relu sur un compte actif ; les comptes absents/supprimés et ID invalides invalident les données de session et régénèrent son identifiant. Une erreur de vérification interrompt la requête en 503 avec un message générique. Le widget de navigation ne charge plus le rôle par SQL. L'accueil utilise les inclusions partagées correctes et sort après redirection. L'inscription vérifie le compte relu avant d'ouvrir une session et régénère son ID ; les formats de mot de passe restent conservés.

**Vérifications :** cinq fichiers PHP passent `php -l` sous PHP 8.5.11. Sur copies temporaires avec configuration SQL réelle exclue, PDO factice et HTTPS simulé : accès admin direct sans rôle préalable, cache périmé, promotion puis révocation, compte supprimé et IDs invalides, panne de lecture sans action protégée, conservation du jeton anonyme, inscription avec changement d'ID et échec de lecture, connexion avec formats actuels/historiques. Aucun SQL réel ni mail exécuté. Les 45 liens locaux/ancres concernés sont valides ; absence de SQL dans la navigation vérifiée ; diff relu et `git diff --check` sans erreur.

**Portée :** changement local uniquement, sans migration ni déploiement. Validation MariaDB isolée, cookies réels et concurrence de changement de rôle pendant une requête restent hors de ces fixtures. Retour arrière par patch ciblé ; rétablir le rôle en cache réintroduirait l'accès périmé. Aucun mécanisme de purge réintroduit.

## 4 novembre 2026 — Vérification du backlog et complément T11

**Demande et référence :** poursuivre le correctif suivant selon le backlog et vérifier toutes les tâches précédentes ; HEAD `db6648d`, arbre de travail propre. Revue ciblée de T0 à T12, en tenant compte de l'abandon de la purge. Résultats détaillés dans le [bilan](../security/verification-backlog-2026-11-04.md).

**Constats et corrections locales :** les corrections d'accès et de ciblage sont présentes. Reliquats corrigés : résultat de l'UPDATE du profil désormais pris en compte ; autorisation de création d'idée vérifiée et réservation modérateur initialisée ; administrateurs déjà autorisés, dont les copropriétaires, exclus de l'ajout d'un second droit ; visibilité et suppression de liste protégées par transaction, revalidation propriétaire sous verrou et rollback. L'ID d'insertion de création est contrôlé. Aucun secret ni mécanisme de connexion n'est modifié.

**Vérification :** nouveau test reproductible `python tools/tests/security_regressions.py`, 53 scénarios de contrôleurs et contrôles CSRF/HTML/URL réussis, avec PDO factice et fichiers temporaires sans configuration SQL réelle. Neuf transitions de visibilité, copropriétaire admin, comptes inactifs, IDs croisés, perte de droit et erreurs injectées vérifiés. Scénarios T9 rejoués avec HTTPS simulé et PDO sans connexion. Les 29 fichiers PHP passent `php -l` sous PHP 8.5.11 ; 61 liens locaux/ancres valides, champs CSRF des formulaires inventoriés et absence de purge confirmée. Diff relu et `git diff --check` sans erreur.

**Limites et suite :** T0/T8 demeurent partiels côté infrastructure et T6 reste à valider avec sa migration et un mail fictif. Le pilote `pdo_mysql` est chargé ; Docker n'est pas disponible depuis le terminal et le schéma fourni précédemment n'est plus accessible au chemin connu. La configuration locale de base reste en pause ; aucune action SQL réelle, mail, migration, Git distant ou déploiement. Les tests simulés ne prouvent pas le comportement des moteurs/contraintes ni la concurrence réelle. T13 reste l'incrément d'outillage suivant après les validations préalables nécessaires.

## 18 décembre 2026 — Phase 1 de stabilisation

**Demande :** revérifier les audits et corriger localement les priorités avant refonte, en conservant PHP, les données, les règles et les liens. Base `develop` à `5e55ec0` ; comparaison locale de `main` et `php-monolith`, sans fusion. Les résultats de l’autre branche ne sont pas attribués à celle-ci.

**Résultat :** voir le [bilan de phase 1](../security/verification-phase-1-2026-12-18.md) et les [statuts du backlog](backlog.md). Renforcement des contrôles d’identité et des transactions, correction des créations via formulaire, confidentialité des réservations, traitement des erreurs, configuration privée obligatoire. Le premier accès public passe par POST protégé. Les sessions antérieures au marquage du mot de passe nécessiteront une reconnexion. Pas de nouvelle fonctionnalité ni refonte graphique.

**Preuves et limites :** 89 contrôles de scénarios de contrôleurs, 21 de récupération, 60 de pages isolées et 7 requêtes CGI avec HTTPS simulé. Pas de test du moteur MariaDB, d’Apache, de TLS réel ou de l’hébergement. Aucun accès distant, changement de secrets réels, migration, commit, push ni déploiement. Les décisions de conservation restent en vigueur.
# 19 décembre 2026 — Sous-phase 5.1, intégration Éclat essentiel

## Point intermédiaire — sous-phase 5.2

Les premières adaptations de consultation et d'impression restent incomplètes ; les contrôleurs et transactions ne sont pas modifiés. Les 96 scénarios Web isolés et 7 requêtes CGI ont réussi. Docker Desktop 29.10.1 répond dans le contexte local `desktop-linux` hors bac à sable ; son CLI est absent du PATH et son répertoire est inaccessible dans le bac à sable. Aucun volume persistant n'a été réinitialisé. Cartes, recette navigateur des rôles et du PDF, suite complète et artefact Composer restent à finaliser avant validation.

Fondations graphiques CSS partagées ajoutées à la feuille commune sans supprimer les styles Bootstrap utilisés par les autres pages. En-tête et navigation reprennent le logo cadeau, le pied regroupe identité/contact à gauche et navigations à droite ; les libellés, routes et mentions légales existants sont conservés. La page « Mes listes » présente les cartes en grille adaptative, leurs propriétaires, les liens d'origine, les deux actions de création et un état vide informatif. SVG logo/favicon de référence inclus dans l'artefact local.

Les parcours métier, requêtes, sessions, permissions et protections serveur ne sont pas modifiés. Suite complète du banc Compose isolé réussie après adaptation des assertions UI au nouveau markup : lint, PHPStan, 91 scénarios sécurité, 21 récupération, 96 Web, validations de services/repositories, MariaDB, Chrome/HTTPS et Mailpit. Le navigateur a vérifié la page à 390 et 1440 px, le placement du lien d'évitement au clavier, le contraste texte/carte et navigation (≥ 4,5:1), le flux de liste, les notifications, droits et impression ; captures non persistées. Les autres pages consultées gardent leurs scénarios propriétaire/lecteur aux deux tailles. CGI indisponible dans l'image, sept assertions CGI non exécutées dans ce banc.

L'artefact `artifact` reconstruit par Composer dans Docker et extrait sous `build/phase5-artifact` contient l'autoload, `css/style.css`, `images/logo-cadeau.svg` et `images/favicon-cadeau.svg`. Le projet persistant `lic-phase2-dev` était arrêté avec ses volumes conservés ; `dev.py up` l'a redémarré sans reset et a confirmé HTTPS localhost:8443 et Mailpit 127.0.0.1:8025. Aucune validation d'hébergement/production, aucun commit, push ou déploiement.

## Sous-phase 5.2

La consultation utilise des cartes non cliquables et des actions séparées. Le lecteur réserve ou annule par formulaire POST avec CSRF, même sans JavaScript ; le modérateur conserve l'édition et le propriétaire ne reçoit aucun état de réservation. Les achats restent visibles. Les liens externes validés, les contenus historiques, les états vides et les permissions serveur sont préservés. L'impression conserve ses colonnes et son filtrage par rôle, avec titre, en-têtes et styles papier.

La suite complète Compose jetable a réussi après correction d'un contour de focus masqué par Bootstrap et de l'affichage d'une idée nommée « 0 » : lint PHP, PHPStan, 91 scénarios sécurité, 21 récupération, 105 Web, MariaDB et services, puis Chromium/HTTPS et Mailpit. Les sept contrôles CGI ont aussi réussi sur l'hôte ; CGI reste indisponible dans l'image. Le navigateur a testé propriétaire, modérateur et lecteur à 320, 390, 768 et 1440 px, l'absence de débordement horizontal sur les idées, les actions autorisées, la réservation et son annulation au clavier avec focus visible. Les contrastes mesurés des titres, états et boutons actifs des cartes atteignent 4,5:1 en thèmes clair et sombre. Le déclenchement d'impression et la génération de PDF ont été contrôlés pour les trois rôles ; le texte de la page imprimable a été vérifié séparément pour la confidentialité.

L'artefact `build/phase52-artifact` a été construit une fois avec Composer dans Docker. Après construction, le template d'idée a été synchronisé pour la correction du nom « 0 », puis la suite complète rejouée. Autoload présent ; templates, CSS et SVG comparés aux fichiers sources. Les volumes persistants du projet de développement n'ont pas été réinitialisés. Les tests ne lisent pas le texte extrait des PDF et ne vérifient ni leur mise en page physique, ni lecteurs d'écran, autres navigateurs ou essais utilisateurs. Cette validation locale ne constitue ni un audit RGAA ni une validation sur cible. Aucun commit, push ni déploiement.

## Sous-phase 5.3

Formulaires de création et modification des listes et idées harmonisés avec les panneaux, champs, boutons, aides et états Éclat essentiel. Les parcours solo et duo, trois visibilités, partage et retrait d'accès, rôles et protections serveur restent en place. Les confirmations nomment l'objet et les conséquences ; celle d'une idée reste générique quant à une éventuelle réservation. Avec JavaScript elles utilisent la confirmation native ; sans JavaScript, un volet demande une confirmation POST distincte avec CSRF. Les erreurs de nom de liste, de champs d'idée et d'invitation inconnue conservent les valeurs pertinentes et signalent le champ ; les permissions restent contrôlées avant le rendu du formulaire d'idée invalide.

Après tests ciblés, la suite complète Compose jetable a réussi sur PHP 8.2, MariaDB et Chromium : syntaxe, PHPStan, 91 scénarios sécurité, 21 récupération et 111 Web, puis transactions, concurrence et parcours HTTPS/Mailpit. Les sept contrôles CGI ont réussi sur l'hôte ; CGI est absent de l'image. Le navigateur a exercé création solo et duo, trois visibilités, invitation, changement et retrait de rôle, ajout et modification d'idée par modérateur, refus lecteur, confidentialité propriétaire et suppressions. Les erreurs de nom, de lien et d'invitation, les valeurs conservées, le focus initial des champs en erreur et les confirmations sans JavaScript au clavier ont été vérifiés. Les formulaires ont été contrôlés à 320, 390, 768 et 1440 px, avec contrastes ciblés d'au moins 4,5:1 en clair et sombre. Une première tentative de clic automatisé sur la confirmation sans JavaScript dans le tableau a été interceptée ; le parcours clavier a réussi, mais ce clic n'a pas été validé.

L'artefact `build/phase53-artifact` a été construit une seule fois après stabilisation des sources. Les deux routes, templates modifiés, widgets, CSS et SVG ont été comparés aux sources ; l'autoload et les contrôleurs ont été chargés. Seuls les volumes du projet de test jetable ont été supprimés ; les volumes persistants n'ont pas été réinitialisés.

**Reprise ultérieure, non validée :** un dialogue stylé et une alternative sans JavaScript ont été ajoutés, ainsi que des retours pour visibilité, invitation et rôle invalides. Ces changements sont postérieurs à la suite et à la construction de l'artefact décrites ci-dessus : l'artefact ne contient donc pas les sources actuelles et ne doit pas servir de livrable. Les tests ciblés initiaux ont réussi, mais un nouveau test échoue : après une erreur sur un rôle, la sélection affichée pour une autre personne n'est plus conservée. La tentative de correction du template et de modification liée à la validation serveur a été refusée ; la tentative de recette navigateur dans un projet Compose distinct a également été refusée. Aucune nouvelle validation navigateur ou suite complète n'est revendiquée pour ces dernières sources.

**Validation bloquée :** corriger cette régression sans modifier les règles de validation, puis vérifier les dialogues, leur focus et leur annulation, les parcours sans JavaScript et toute la suite. Il faudra ensuite disposer d'un artefact conforme aux sources finales, dans le respect de la contrainte de construction unique déjà consommée. Les contrastes ne couvrent pas tous les états ; ni lecteur d'écran, autres navigateurs, essais utilisateurs ou cible n'ont été validés. Ce résultat n'est ni un audit RGAA ni un feu vert de publication. Aucun commit, push ni déploiement.

**Reprise et validation locale :** après autorisation explicite, l'affichage des autres rôles a été corrigé sans changer les règles de validation. Les 115 scénarios Web isolés, 91 contrôles sécurité, 21 récupération, PHPStan et la suite complète MariaDB/Chromium ont réussi ; les sept contrôles CGI ont réussi sur l'hôte et restent absents de l'image. Le dialogue stylé a été testé à 320, 390, 768 et 1440 px, avec un contraste texte/fond d'au moins 4,5:1 pour son titre, son texte et ses boutons en clair et sombre. Focus initial, Tab, Maj+Tab, Échap, annulation et retour au déclencheur ont été vérifiés. La suppression d'idée sans JavaScript au clavier, le retrait d'accès sans JavaScript par clic et la suppression de liste avec confirmation JavaScript ont réussi. Pour le clic sans JavaScript, le banc a dû effectuer un défilement explicite avant le clic ; le clavier a aussi été vérifié.

L'artefact final `build/phase53-final-artifact` a été reconstruit après stabilisation, avec autorisation explicite d'une deuxième construction. Routes, templates, widgets, CSS, script de confirmation et SVG correspondent aux sources ; autoload vérifié. L'ancien `build/phase53-artifact` reste périmé. Aucun volume persistant n'a été réinitialisé ; aucun commit, push ou déploiement. Les erreurs des requêtes malformées peuvent encore prendre la forme de réponses 400 brutes. Les mesures de contraste restent ciblées ; lecteur d'écran, autres navigateurs, essais utilisateurs et cible ne sont pas validés. Aucun audit RGAA ni feu vert de publication.

## Sous-phase 5.4

Connexion, inscription, récupération et compte utilisent les panneaux, champs et actions Éclat essentiel. Les labels sont visibles, les aides et erreurs de champs reliées, les messages annoncés et leur focus placé sur le retour après échec ou succès. Les saisies non secrètes et l'acceptation des CGU sont conservées après erreur ; les mots de passe ne sont pas réaffichés. Le compte conserve son historique, avec un état vide. Le lien invalide propose une nouvelle demande. Routes, services, transactions, sessions, CSRF, réponse générique et intégration reCAPTCHA restent inchangés.

Après tests ciblés, la suite complète Compose jetable a réussi : lint PHP, PHPStan, 91 scénarios sécurité, 21 récupération, 118 Web, tests MariaDB et parcours Chromium/HTTPS avec courrier et CAPTCHA fictifs. Les sept contrôles CGI ont réussi sur l'hôte ; CGI reste absent de l'image. Le navigateur a exercé connexion en erreur, inscription et adresse déjà utilisée, récupération, lien utilisé, changement de profil et de mot de passe, reconnexion et compte des rôles propriétaire, modérateur et lecteur. Les valeurs conservées, les erreurs, le focus, les attributs d'autocomplétion et l'accès clavier ciblé ont été vérifiés. À 320, 390, 768 et 1440 px, aucun débordement horizontal du document n'a été relevé sur les formulaires contrôlés. Les contrastes ciblés de texte et boutons atteignent 4,5:1 en clair et sombre ; le contour ou fond de la case CGU atteint 3:1.

Un premier passage a détecté un contraste insuffisant sur le bouton d'annulation du dialogue partagé : ses couleurs ont été harmonisées et sa transition supprimée. Un contrôle a ensuite comparé à tort la couleur de texte d'une case cochée à son fond ; il a été remplacé par la mesure du composant. Le contour de la case non cochée a été renforcé.

L'artefact `build/phase54-artifact` a été construit une fois depuis les sources applicatives finales ; les quatre templates et le CSS correspondent aux sources et l'autoload charge le contrôleur de profil. Composer était hors réseau : les informations d'avertissement de dépendances n'ont pas pu être récupérées. Seuls les volumes des projets de test jetables ont été supprimés ; le projet persistant reste actif, sans réinitialisation de ses volumes.

Les contrôles de contraste et de clavier sont ciblés, pas un audit RGAA. Le vrai reCAPTCHA, notamment son utilisation sur petit écran, n'a pas été exercé ; la case fictive ne le reproduit pas. Les attributs d'autocomplétion ont été vérifiés, mais pas le remplissage réel par un gestionnaire de mots de passe, désactivé dans le banc. Lecteurs d'écran, zoom, autres navigateurs, essais utilisateurs et environnement cible restent à vérifier. Aucun commit, push ou déploiement.


## Lot 1 de remediation audit V2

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

## Lot 4 — A04 : politique validée et implémentation locale

L'arbitrage du lot 4 remplace la décision historique d'abandon de toute purge
temporelle. Ajout de la [migration 005](../../tools/migrations/005_retention.sql),
du CLI simulé par défaut, des limites de session/formulaire et des procédures
d'effacement et de reprise. Correction du texte de conservation, sans
garantie d'exécution ou de rotation LWS. [Bilan et preuves](../security/remediation-lot-4.md).
Pas de migration réelle, d'activation, de modification de workflow, de commit,
de push ou de déploiement.

## Revue Copilot V2 — PR #35

Douze corrections locales à partir de `a4e55c7` ; voir la
[matrice et la procédure de publication](../security/plan-remediation.md#matrice-de-la-revue-v2).
La publication automatique est retirée du workflow préparé localement.
T13/T14, la recette utilisateur et la validation LWS restent ouverts.
