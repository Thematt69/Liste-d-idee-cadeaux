# Historique des audits, décisions et validations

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

## 4 novembre 2026 — T13, outillage et route pilote PSR-4

**Autorisation et référence :** demande de passer au correctif suivant selon le backlog ; HEAD `5e55ec0`, arbre de travail propre. Préparation locale de T13 ; les prérequis T8 restent requis avant publication.

**Implémentation :** manifeste/verrou Composer avec résolution PHP 8.2.35, classe CSRF PSR-4 utilisée par la déconnexion, tests PHPUnit, PHPStan niveau 8 et style PSR-12 sur le nouveau code. Le helper historique et la classe refusent un jeton vide et sont testés en parité. Ajout de contrôles lint et de construction d'un artefact neuf par chemins autorisés, avec autoload Composer `--no-dev` généré hors réseau et sans plugins/scripts. Tests sur une application fictive sans configuration SQL réelle.

**CI et publication :** contrôles sur PHP 8.2.35, actions épinglées à leurs commits officiels vérifiés, Composer 2.11.1 et Python 3.12. Le job de publication prépare `dist/release/` et utilise FTPS avec certificat strict. Il exige `main`, le succès de validation, l'environnement `production` et la variable `T13_DEPLOY_READY=true`. Les règles distantes et la variable n'ont pas été configurées ici ; T0/T8/R8 doivent être validés avant activation.

**Outillage local :** Composer 2.11.1 téléchargé depuis sa source officielle et SHA-256 vérifié ; 29 dépendances de développement verrouillées, plugins et scripts désactivés à l'installation. Des DLL PHP déjà présentes ont été activées uniquement pour les processus d'outillage via un dossier INI/cache ignoré ; aucun `php.ini` général modifié. Pas d'installation globale. Composer n'a signalé aucun avis de vulnérabilité lors de la résolution.

**Vérifications :** `composer validate --strict`, `composer check` et exigences de plateforme runtime passent sous PHP 8.5.11 ; 34 fichiers PHP, 9 tests PHPUnit/18 assertions, 53 scénarios contrôleurs, artefact fictif sans dépendances de développement et essais HTTP de déconnexion avec autoload de production. PHPStan et style ciblé sans erreur. YAML, liens et diff vérifiés lors de la finalisation du 5 novembre (voir le bilan suivant). Aucun SQL réel, mail, copie de configuration réelle vers un artefact, migration ou déploiement. Les requêtes réseau ont concerné uniquement les métadonnées officielles et dépendances d'outillage.

**Reprise :** commandes et conditions de publication dans [T13](../security/outillage-t13.md). Livrer route/classe/chargeur/vendor comme un ensemble ; ne pas retirer l'autoload seul. Toute bascule ou retour arrière sur l'hébergement suit une validation distincte tenant compte des données et de T8.

## 5 novembre 2026 — Plan validé, environnement, configuration privée, T14 et T15

**Autorisation et référence :** validation explicite du plan par étapes, reprise Docker, schéma confirmé inchangé, listes publiques toujours énumérées pour les comptes connectés, amélioration de Bootstrap existant. HEAD `5e55ec0`, changements T13 existants conservés. Autorisation de corrections/tests locaux avec données fictives, sans action distante, rotation réelle, migration de production, commit ou push.

**Correctifs :** T13 finalisé ; SQL/CAPTCHA externalisés vers un JSON privé hors application/document root, mail configurable avec capture sans repli natif et procédure de bascule. Profil : entrées malformées et collisions sur comptes supprimés traitées, erreurs SQL publiques génériques. Création d’idée : parent actif, compte et droit verrouillés jusqu’à l’insertion. Récupération : résultat d’écriture contrôlé, rollback sans faux succès, exceptions génériques. Helpers de sortie extraits sans SQL. T14 : repository partagé et templates ; T15 : composants, tokens complémentaires, état vide et page « Mes listes » responsive, anciennes URL et copropriétaires conservés.

**Environnement et preuves :** Docker retrouvé dans le profil utilisateur, MariaDB 10.11.19 démarré en loopback depuis le Compose existant ; image de tests PHP 8.2.35 construite sans application ni secrets dans son contexte. Configuration locale uniquement hors dépôt. Chaîne Composer passée sous PHP 8.5.11 et 8.2.35 : 55 fichiers PHP, 33 tests PHPUnit/125 assertions, 53 scénarios de sécurité, 14 de récupération, PHPStan et style. Vrais tests SQL sur nouvelles bases synthétiques : droits, homonymes, transactions, neuf transitions de visibilité et concurrence réservations/création/récupération. Artefact final `--no-dev` testé sous TLS local : cookies, sessions, AJAX/CSRF, connexion historique, confidentialité, déconnexion/rejeu, révocation et suppression de compte. Cinq configurations navigateur avec rendu fictif et requêtes externes bloquées ; captures inspectées. Voir le [bilan complet](../security/verification-backlog-2026-11-05.md) et les [commandes](../security/environnement-local.md).

**Incident et limites :** une recherche a affiché une ligne contenant le secret d’intégration de récupération ; exposition signalée sans recopier la valeur. L’externalisation locale n’annule pas les expositions ni les secrets de l’historique. Rotation et capacités LWS restent à traiter avec le responsable. La restauration T0, les anciens cron/copies T7, FTPS/GitHub et rollback distant T8 ne sont pas validés. T16 attend les choix produit déjà demandés avant rédaction des spécifications concernées. Aucune purge, donnée de production, migration distante ou publication ; les bases fictives sont conservées, sans nettoyage automatique.

**Décisions complémentaires T16 :** réponses obtenues dans l’échange et intégrées aux spécifications : archives logiques inaccessibles par les anciens liens, restauration uniquement par le développeur sur demande, puis effacement après six mois calendaires limité à la liste archivée, ses idées/droits/réservations et images non réutilisées. Comptes et historiques généraux exclus ; anciennes suppressions non éligibles automatiquement. Images via picker/photo Android/copie importée depuis une URL ; signalement d’une idée uniquement ; PWA installable sans hors ligne ni Push. Il s’agit de spécifications, sans migration d’archives ni moteur d’effacement. La durée n’est pas présentée comme une obligation générale du RGPD.

**Demande supplémentaire T17 :** diagnostic privé puis Sentry, projet hébergé existant mais région encore à confirmer. Socle local : fichier privé borné sans troncature, identifiants corrélés, regroupement et rapport CLI ; SDK officiel Sentry 4.35.0 verrouillé et adaptateur désactivé par défaut. Transport exclusivement fictif dans les tests ; événements reconstruits après enrichissement SDK pour ne conserver que les métadonnées autorisées. Panne distante simulée sans perte du journal local. Dix paquets runtime ajoutés, caches préchargés puis production installée dans un projet propre sans réseau, plugins/scripts ni repli vers les sources ; les 29 paquets de développement ne sont pas publiés. CI préparée pour ce cache et cURL/zip. Aucun événement envoyé au projet Sentry, aucun DSN réel fourni.

**Validation finale :** 55 fichiers PHP, 33 tests PHPUnit/125 assertions, 53 scénarios de sécurité et 14 de récupération, PHPStan/style ; chaîne passée sous PHP 8.2.35 hors réseau et PHP 8.5.11 local. Cache de production vide refusé ; artefact `dist/release-20261105-sentry` testé sous TLS local avec diagnostic corrélé et Sentry désactivé. Dernière base synthétique de la matrice SQL : `lic_security_b434e87f86eb`. Les [preuves](../security/verification-backlog-2026-11-05.md) distinguent toujours code local, recette réelle sur fixtures et opérations distantes restantes.
