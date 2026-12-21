# Audit global indépendant — Modernisation PHP V2

**Référence auditée :** `v2/modernisation-php`, `a015ed3c82fa28b33d683abb51ff87cf14561a19`. **Date :** 20 décembre 2026. **Statut : audit terminé dans le périmètre local autorisé**, avec limites externes explicites, sans certification d'absence de défauts.

Les liens vers les sources ouvrent les fichiers locaux. Les numéros de ligne indiqués renvoient à la révision auditée : pour relire ces passages, utiliser `git show a015ed3:<chemin>`.

## 1. Conclusion et conditions de recette

**GO pour démarrer une recette utilisateur encadrée**, sur le banc HTTPS isolé, avec comptes et contenus exclusivement fictifs, accès IPv4 et mots de passe fictifs robustes. Les anomalies connues doivent figurer dans le suivi de recette ; leurs scénarios négatifs ne sont pas des succès attendus de la version. Les rôles propriétaire/copropriétaire, modérateur, lecteur et administrateur sont suffisamment vérifiés pour exercer leurs parcours. **Pas de GO sans réserve pour une recette incluant IPv6 : connexion et inscription y échouent sur le schéma strict du banc.**

**NO GO pour publication.** L'artefact local existe et son contenu est reproductible, mais le workflow ne le construit ni ne le transfère comme unité validée. Secrets historiques, conformité du texte de conservation, accessibilité déclarée, configuration et protections LWS, migration, sauvegardes restaurables et retour arrière restent à traiter. Les anomalies d'authentification A02/A07/A13 doivent aussi être traitées avant une ouverture réelle. Cette conclusion est une appréciation technique, **pas une autorisation de production**.

La revue et les vérifications locales restantes ont été achevées ; les éléments impossibles ici sont identifiés, et non reportés comme une nouvelle tranche d'audit local. Aucun correctif applicatif, workflow, commit, push, déploiement ou accès de production. Les trois volumes `lic-phase2-dev` ont conservé leurs noms avant/après les sondes ; les commandes n'ont ciblé que de nouveaux projets jetables, sans montage des volumes persistants dans ces projets.

## 2. Périmètre, méthode et preuves

Lecture des chemins applicatifs de bout en bout : entrées HTTP, bootstrap, identité, SQL, transactions, courrier et rendu ; revue des contrôleurs, repositories, services, templates et composants partagés, des styles/scripts propres, des tests, du packaging et des documents de référence. Inventaire de **71 fichiers PHP applicatifs, 96 fichiers applicatifs au total**. Comparaison depuis `614eb9c` : **149 fichiers modifiés**, y compris documentation/outillage ; comparaison ciblée avec l'état procédural `45bfc3f`, puis les extractions et l'intégration UI. Le graphe d'octobre est antérieur : aucun fait de sécurité n'en est déduit. Les bilans antérieurs ont fourni les objectifs, jamais une preuve suffisante de réussite.

### Registre des preuves

| ID | Vérification et résultat | Code / provenance |
|---|---|---|
| E01 | Hôte : 91 scénarios sécurité + helpers, 21 récupération, 118 Web et 7 CGI. Résultats déjà établis dans cette conversation, non rejoués. | 0 pour les trois suites ; PHP 8.5, PDO/CAPTCHA/mail factices, HTTPS simulé. |
| E02 | Suite complète initiale sur `lic-phase2-test-2ef23afeec7a` : PHP 8.2.35, lint, PHPStan, 91/21/118, tests MariaDB, Chromium HTTPS, Mailpit, formulaires, rôles, concurrence et PDF A4 des trois rôles. | **0**, réponse finale `write_stdin`, chunk `7f92d9`. Rectification du premier rapport : le code final était bien présent dans cette réponse ; aucune relance complète n'était nécessaire. CGI absent de l'image, couvert seulement par E01. |
| E03 | Sonde MariaDB indépendante : IPv6 strict/non strict, rollback inscription, contrôle IPv4, mot de passe court, priorité des droits, accès public explicite, édition/réservation et limites SQL. | **0**, projet `lic-v2-audit-63c43f9e79`, [journal](../build/audit-global-v2/php-probe.log), [première exécution](../build/audit-global-v2/execution-first.json). |
| E04 | Sonde navigateur indépendante : 13 pages/états, structure DOM, couleurs forcées 320 px, repli sans JS, tentatives de connexion bornées et protections HTTP. | **0**, projet `lic-v2-audit-e8316897a7`, [résultats](../build/audit-global-v2/ui/results.json), [codes](../build/audit-global-v2/execution-main.json). |
| E05 | Deux constructions de la cible `artifact`, étape `package` réexécutée avec `--no-cache-filter package`, installation Composer sans scripts/plugins/réseau dans cette étape. | **0 / 0**, [construction A](../build/audit-global-v2/artifact-A.log), [construction B](../build/audit-global-v2/artifact-B.log). |
| E06 | Comparaison indépendante : **109 fichiers identiques**, **97** comparés aux sources autorisées, **12** générés par Composer, aucun manque/écart et aucun dossier outils/docs/Git dans l'artefact. Recherche historique expurgée des secrets et du lien. | **0**, [résultats statiques](../build/audit-global-v2/static-results.json). Manifeste SHA-256 : `b268b568f050c0dfbd5a288b640a97e1f3a884880159c6d2bc97bb175cdc0605`. |
| E07 | Cas limites indépendants MariaDB : nouveau compte à mot de passe contenant une entité HTML, deux liens de récupération, répétition d'une notification administrative. | **0**, projet `lic-v2-audit-6810518fba`, [journal](../build/audit-global-v2/supplement.log), [codes et nettoyage](../build/audit-global-v2/execution.json). |

E03–E07 ont été exécutés à partir de sondes d'audit dans le répertoire ignoré [build/audit-global-v2](../build/audit-global-v2/), sans modifier les sources du banc. Les preuves locales ne sont pas à déployer ; leurs conclusions essentielles sont reprises ici. Le premier passage de E04 a eu le code **1** : la sonde tentait de cliquer un bouton masqué par le repli sans JS. Après adaptation de **la sonde uniquement**, E04 a réussi ; [journal initial](../build/audit-global-v2/ui-probe-first.log) conservé. Ce n'était pas un défaut applicatif. Nettoyages des projets jetables : code **0**, volumes de développement inchangés.

Le réseau Compose est interne, la destination SQL est vérifiée dans les sondes (`db`, base fictive, utilisateur fictif), le SMTP reste Mailpit. Les constructions peuvent contacter registres et dépôts de paquets ; aucun service applicatif de production n'a été sollicité. Les URL absolues et le CAPTCHA sont remplacés **dans la copie conteneur** par [snapshot.py](../tools/local/snapshot.py "Ligne 16 à la révision auditée"), ce qui borne la portée des résultats.

## 3. Anomalies et caractère bloquant

Gravité : élevée = impact important sur sécurité/disponibilité ; moyenne = impact borné ou décision produit/exploitation nécessaire ; faible = gêne ou dérive documentaire. « Bloquant publication » désigne la recommandation issue de cet audit, pas un changement d'autorisation. Aucun constat critique d'exploitation généralisée n'a été démontré.

| ID | Gravité / état | Recette fictive encadrée | Publication |
|---|---|---|---|
| A01 | Élevée, confirmé — workflow sans autoload | Non, utiliser le banc construit | **Bloquant** |
| A02 | Élevée, confirmé — politique de mot de passe insuffisante | Non, mots de passe fictifs robustes | **Bloquant** |
| A03 | Élevée, reproduit — IPv6 et colonne de 15 caractères | **Bloquant pour les parcours IPv6**, pas IPv4 | **Bloquant si IPv6 possible**, à qualifier sur cible |
| A07 | Élevée en combinaison avec A02, confirmé localement — absence de frein applicatif aux tentatives | Non, essais bornés uniquement | **Bloquant**, protection de cible éventuelle non démontrée |
| A13 | Moyenne, reproduit — compatibilité HTML appliquée aux nouveaux mots de passe | Non, compte fictif dédié | **Bloquant pour garantir l'exactitude du secret saisi** |
| A04 | Moyenne, confirmé — conservation contradictoire | Non, pas de données réelles | **Bloquant jusqu'à arbitrage du texte et du traitement** |
| A05 | Moyenne, confirmé — déclaration RGAA antérieure à V2 | Non, recette accessibilité nécessaire | **Bloquant pour revendiquer le taux actuel** ; audit et déclaration à actualiser |
| A06 | Moyenne, confirmé — CI limitée au lint | Non | **Bloquant pour une livraison validée T13** |
| A08 | Moyenne, confirmé — annuaire et énumération | Non, annuaire entièrement fictif | Arbitrage de confidentialité requis avant ouverture |
| A09 | Moyenne, reproduit — limites de longueur/charset non anticipées | Cas longs/emoji à consigner comme KO connus | À corriger ou borner explicitement avant publication |
| A10 | Moyenne, confirmé — erreur admin sans formulaire ni contexte | Non, contournement par retour navigateur | Non bloquant seul ; correction recommandée |
| A11 | Moyenne, reproduit — double soumission administrative | Non, ne pas répéter les envois hors scénario dédié | Non bloquant seul ; maîtrise des doublons requise |
| A12 | Moyenne, confirmé par le code — échec mail de réservation invisible pour l'auteur | Non, Mailpit et suivi des erreurs | Risque de fiabilité à accepter/traiter explicitement |

### A01 — Artefact non intégré au workflow

[scripts/verif/index.php:3](../scripts/verif/index.php "Ligne 3 à la révision auditée") exige l'autoload défini par [composer.json:14](../composer.json "Ligne 14 à la révision auditée"), alors que [Git ignore le build](../.gitignore "Ligne 282 à la révision auditée") et que le [workflow:17](../.github/workflows/deploy.yml "Ligne 17 à la révision auditée") ne fait que le lint avant [transfert FTP:46](../.github/workflows/deploy.yml "Ligne 46 à la révision auditée"). Un checkout propre ne fournit pas cet autoload. Une ancienne copie serveur ne garantit pas sa compatibilité. E05/E06 prouvent le packaging local, **pas sa livraison**. Construire, contrôler et transférer un artefact complet dans une intervention de livraison distincte. **T13 et T8 ouverts.**

### A02 — Politique de mot de passe

[Validation::newPassword:19](../src/Support/Validation.php "Ligne 19 à la révision auditée") impose seulement non vide, absence de NUL et maximum 72 octets. Un caractère et un espace sont acceptés ; création et connexion réelles avec un caractère réussissent en E03. La même règle couvre inscription, profil et réinitialisation via [RequestValidation:15](../src/Http/RequestValidation.php "Ligne 15 à la révision auditée"). Le test [validation.php:22](../tools/local/validation.php "Ligne 22 à la révision auditée") exige même l'acceptation de `x` : un test vert caractérise ici une politique faible, pas sa sécurité. Définir une longueur minimale et une politique de secrets compromis adaptée ; conserver séparément la compatibilité des comptes historiques. Ne pas imposer arbitrairement une composition complexe ni modifier les comptes existants dans cet audit.

### A03 — IPv6, erreur 1406 ou troncature

[connection_address:56](../scripts/auth/index.php "Ligne 56 à la révision auditée") accepte une IPv6 complète ; [recordConnection:109](../src/Repository/AuthenticationRepository.php "Ligne 109 à la révision auditée") l'écrit dans la [colonne varchar(15):24](../tools/local/schema.sql "Ligne 24 à la révision auditée"). E03 reproduit sur **MariaDB 10.11.19** : avec une IPv6 synthétique de plus de 15 caractères et le mode strict du banc, connexion et inscription lèvent **1406**, sans historique ni compte partiellement créé ; les services annulent leurs transactions. Avec `sql_mode=''` dans la seule session de sonde, la connexion réussit et stocke les 15 premiers caractères. Le contrôle IPv4 réussit. La route transforme l'exception en 503 générique par le [gestionnaire:6](../scripts/session/index.php "Ligne 6 à la révision auditée"). Prévoir une migration additive compatible et un contrat d'adresse ; schéma et mode SQL **réels** non vérifiés.

### A04 — Conservation et mentions légales

[Mentions légales:82](../pages/mentions-legales/index.php "Ligne 82 à la révision auditée") : purge dans les trois ans ; [décision:7](security/conservation-donnees.md "Ligne 7 à la révision auditée") : conservation sans purge d'ancienneté. Le code courant ne réintroduit pas de purge métier. Le responsable doit déterminer traitements effectifs, durées par finalité et traitement des demandes de droits, puis valider le texte. Les anciens cron et copies distantes restent inconnus. Aucun avis de licéité d'une durée n'est déduit du logiciel.

### A05 — Déclaration d'accessibilité non qualifiée pour V2

[Déclaration:42](../pages/accessibilite/index.php "Ligne 42 à la révision auditée") : 73 % RGAA 4.1.2, [datés du 4 avril 2025:46](../pages/accessibilite/index.php "Ligne 46 à la révision auditée"). Le pourcentage ne couvre pas démontrablement V2 ; l'échantillon d'origine n'est pas un audit de ces nouveaux rendus. Les assertions navigateur qui vérifient la présence de « 73% » ne valident pas ce taux. Effectuer un audit dédié et actualiser la déclaration selon ses résultats ; ne pas remplacer ce nombre par un score inventé.

### A06 — Qualité non garantie par la CI

[Workflow:17](../.github/workflows/deploy.yml "Ligne 17 à la révision auditée") : seul `php -l`. Ni tests, ni PHPStan, ni vérification d'artefact. [PHPStan:2](../tools/local/phpstan.neon "Ligne 2 à la révision auditée") est au niveau 1 sur helpers et `src`, pas sur toutes les routes/templates. Composer n'installe ni PHPUnit ni outil de style. Les scripts actuels sont utiles, mais le critère CI de T13 n'est pas rempli. Préparer séparément une évolution du workflow, sans la réaliser ici.

### A07 — Tentatives répétées

Le [parcours de connexion](../pages/connexion/index.php "Ligne 15 à la révision auditée") et [AuthenticationService:18](../src/Service/AuthenticationService.php "Ligne 18 à la révision auditée") ne comptent ni ne ralentissent les échecs ; seuls les succès sont historisés. E04 : **8 mots de passe volontairement faux** dans la même session, **8 réponses 200** avec message générique, durées locales **0,097–0,104 s**, puis connexion valide immédiate. Cela confirme l'absence de frein sur ce cas local, pas un test de charge ni une mesure de capacité d'attaque. La récupération a un CAPTCHA, contrairement à connexion/inscription, et aucun quota applicatif de demandes n'est visible. Établir des limites par compte/origine et une surveillance sans verrouillage abusif ; vérifier une éventuelle protection externe avant de la compter comme preuve.

### A08 — Énumération et annuaire

L'[inscription:22](../pages/inscription/index.php "Ligne 22 à la révision auditée") distingue l'adresse déjà utilisée. De plus, [coOwnerCandidates:58](../src/Repository/ListManagementRepository.php "Ligne 58 à la révision auditée") retourne noms et adresses de tous les autres comptes actifs à tout membre créant une liste en duo, sans groupe ni relation préalable ; E04 observe les adresses fictives dans la sélection. C'est une exposition fonctionnelle réelle, pas seulement une hypothèse de timing. L'invitation distingue également compte absent et déjà autorisé. Décider explicitement la visibilité de cet annuaire et l'acceptabilité des messages ; ne pas affirmer que le lien de liste est la seule frontière de confidentialité. Le retour précoce avant `password_verify()` pour un compte absent est aussi observable dans le code ; une exploitation temporelle n'a pas été mesurée ni démontrée.

### A09 — Longueur/charset : erreur technique au lieu de validation utilisateur

[Validation::text:13](../src/Support/Validation.php "Ligne 13 à la révision auditée") n'impose pas de longueur maximale ; les champs métier du [schéma:9](../tools/local/schema.sql "Ligne 9 à la révision auditée") sont souvent `varchar(255)` en **utf8mb3**, malgré la connexion PDO utf8mb4. E03 : nom de liste de 256 caractères → **1406**, prénom comportant un emoji → **1366**. Rollback effectif, mais erreur 503 générique et absence d'erreur de champ récupérable. Il faut définir limites de longueur **après encodage historique si conservé** et prise en charge Unicode, puis tester tailles proches des bornes. Ne pas étendre silencieusement le schéma ni convertir les données réelles ici. Incompatibilité héritée, pas preuve d'une régression introduite par l'extraction.

### A10 — Formulaire administratif invalide

[pages/admin:22](../pages/admin/index.php "Ligne 22 à la révision auditée") sort immédiatement avec un texte HTTP 400, sans template. E04 confirme absence de `<main>` et de formulaire. Le mélange « tous » + comptes individuels, possible dans le select multiple, suit ce même refus. La règle de destinataires est sûre mais le retour perd le contexte et les saisies ; contraire au contrat de récupération d'erreur de phase 4. Afficher l'erreur dans le formulaire, conserver les valeurs non secrètes et gérer le focus.

### A11 — Double envoi administratif

[Service:29](../src/Service/AdminNotificationService.php "Ligne 29 à la révision auditée") insère les notifications à chaque appel ; [route:40](../pages/admin/index.php "Ligne 40 à la révision auditée") rend le résultat sans redirection PRG et sans clé d'idempotence. E07 : deux soumissions identiques valides créent **deux notifications**. Les courriels sont ensuite envoyés à chaque soumission dans la route. Rafraîchissement/rejeu après succès ou erreur partielle peut doubler notifications et courriels. Un PRG réduit le rafraîchissement accidentel ; une stratégie d'idempotence doit traiter les répétitions réelles sans empêcher deux messages volontairement identiques.

### A12 — Livraison d'un mail de réservation non récupérable depuis l'UI

[pages/modif-idees:48](../pages/modif-idees/index.php "Ligne 48 à la révision auditée") journalise l'échec d'envoi après commit puis redirige normalement ; pas de retour à l'auteur ni de file de reprise. L'achat/suppression reste correctement validé, mais le réservataire peut ne pas être averti. Le test mail vérifie le booléen du transport ; il ne prouve pas une reprise durable. Définir un état d'envoi/reprise et un message distinguant action métier réussie et courrier non envoyé. La récupération supprime au contraire le seul nouveau jeton si `mail()` échoue ; l'administration annonce son échec partiel : ne pas confondre ces trois contrats.

### A13 — Ambiguïté du format historique des mots de passe

[AuthenticationService:26](../src/Service/AuthenticationService.php "Ligne 26 à la révision auditée") essaie le mot de passe brut puis sa forme `htmlentities()` pour **tous** les comptes, sans marqueur de format. E07 crée un **nouveau** compte avec un secret fictif contenant une entité HTML littérale, puis réussit une connexion avec sa variante décodée, différente. Le hash est alors migré comme si le compte était historique. [ProfileService:29](../src/Service/ProfileService.php "Ligne 29 à la révision auditée") accepte la même alternative pour vérifier le mot de passe actuel. Ce n'est pas une faiblesse de bcrypt : c'est une ambiguïté du contrat de normalisation. Définir une migration avec identification fiable des formats et tests des deux sens, sans invalider arbitrairement les comptes historiques. Le risque était mentionné dans la documentation de phase 1 ; sa portée aux comptes nouveaux est maintenant reproduite indépendamment.

## 4. Matrice objectifs → preuve, constat ou limite

La numérotation ci-dessous suit les phases locales 1–5, pas le tableau historique 0–7 du [plan initial](architecture/plan-migration.md "Ligne 23 à la révision auditée"). « Réalisé localement » ne signifie pas livré. Les exigences opérationnelles non vérifiables restent ouvertes, même si les sources sont présentes.

| Objectif | État vérifié / preuve et limite |
|---|---|
| P1.1 — profil, identité du compte et collision d'adresse | [ProfileService](../src/Service/ProfileService.php "Ligne 27 à la révision auditée"), verrou du compte, mot de passe, collision globale et rollback ; E01/E02. A13 sur normalisation. |
| P1.2 — mutations de listes et IDs croisés | [Route](../pages/modif-listes/index.php "Ligne 36 à la révision auditée"), [service](../src/Service/ListUpdateService.php "Ligne 126 à la révision auditée"), propriétaire revérifié sous verrou et cible identique ; E01, E02, E03. |
| P1.3 — réservation atomique et annulation | [UPDATE conditionnel](../src/Repository/ReservationRepository.php "Ligne 17 à la révision auditée"), actif/visibilité/rôle/achat/réservataire ; E01/E02 (deux lecteurs concurrents), E03 (rôles prioritaires). |
| P1.4 — édition, homonymes, suppression d'idée | [Repository](../src/Repository/IdeaEditRepository.php "Ligne 26 à la révision auditée"), ID exact, parent et compte actifs, propriétaire prioritaire, suppression propriétaire seul ; E01/E02/E03. |
| P1.5 — récupération sécurisée | [Service](../src/Service/PasswordResetService.php "Ligne 20 à la révision auditée"), [repository](../src/Repository/PasswordResetRepository.php "Ligne 26 à la révision auditée"), 30 minutes UTC, hash seul, compte actif, usage unique et transaction ; E01/E02/E07. A02 et vrai CAPTCHA non qualifié. |
| P1.6 — conservation sans purge | Suppression de `scripts/clean` dans l'historique, pas de purge métier courante ; seuls droits/jetons sont retirés selon leur parcours. A04 ; anciens lanceurs distants inconnus. |
| P1.7 — configuration, secrets et erreurs | [Configuration](../scripts/config/index.php "Ligne 4 à la révision auditée") hors dépôt/Web par realpath, refus sans repli ; exception générique 503. E01 et E06 ; rotation des secrets non établie. |
| P1.8 — session, rôle actif, révocation | [Bootstrap](../scripts/verif/index.php "Ligne 28 à la révision auditée"), [auth](../scripts/auth/index.php "Ligne 8 à la révision auditée"), cookies sécurisés et ID renouvelé, empreinte du hash ; E01/E02. Durées effectives d'inactivité/absolue sur cible non établies. |
| P1.9 — CSRF, XSS, SQL et accès public | [CSRF](../scripts/csrf/index.php "Ligne 19 à la révision auditée"), SQL paramétré, fragments SQL fixes, [sorties](../scripts/output/index.php "Ligne 4 à la révision auditée"), URL HTTP(S), accès public par POST/303 ; E01/E02/E03. Aucun fetch serveur d'URL d'idée : pas de flux SSRF identifié dans ce parcours. |
| P1.10 — confidentialité réservations/courrier | [Lecture SQL](../src/Repository/IdeaViewRepository.php "Ligne 15 à la révision auditée") retire `buy_from` du modèle de consultation propriétaire ; template d'édition propriétaire ne le rend pas. Courriers récupération/réservation sans copie, admin avec Bcc ; E01/E02/E03. A12 sur fiabilité. |
| P2.1 — PHP/MariaDB et schéma isolé | PHP 8.2.35/MariaDB 10.11.19, InnoDB et migration à blanc ; E02/E03. Le DDL est une référence historique, pas le schéma actuel de LWS. |
| P2.2 — HTTPS, SMTP, CAPTCHA et réseau | [Compose](../tools/local/compose.yaml "Ligne 68 à la révision auditée"), réseau interne, certificat généré, SMTP Mailpit, CAPTCHA factice ; E02/E04. TLS public, SMTP Internet et Google réels hors preuve. |
| P2.3 — préservation et redémarrage | Projets de test nommés séparément ; [lanceur](../tools/local/dev.py "Ligne 33 à la révision auditée") et E03/E04/E07 : retrait des seuls volumes jetables, trois volumes persistants conservés. Le redémarrage existant documenté n'a pas été rejoué inutilement. |
| P2.4 — reproductibilité | E05/E06 : artefact identique à sources/verrou/images résolues identiques. Tags Composer/base et paquets Debian non intégralement figés : pas de garantie bit à bit d'une future reconstruction ni des horodatages. |
| P2.5 — documentation d'utilisation | [Guide du banc](security/environnement-phase-2.md) correspond au lanceur : `test` jetable, `reset` destructif sur dev, `stop` conserve la base. Aucun `reset` exécuté. |
| P3.1 — Composer/PSR-4 et packaging | [composer.json](../composer.json), aucune dépendance tierce PHP de production déclarée ; E05/E06, chargement de classes dans les étapes Docker. T13 non clos, extensions nécessaires à contrôler séparément sur cible. |
| P3.2 — repositories et injection PDO | Une seule création PDO applicative, [bootstrap:21](../scripts/verif/index.php "Ligne 21 à la révision auditée") ; SQL dans repositories, PDO injecté. E06 inventorie le constructeur ; lecture des requêtes et E01/E02/E03. |
| P3.3 — services et validations | Transactions dans services, validation HTTP centralisée et helpers de permissions ; envoi mail après commit. Pas de nouvelle connexion par page ; A09/A13/A12 restent réels malgré la séparation. |
| P3.4 — lecture des listes | [Route](../pages/listes/index.php "Ligne 9 à la révision auditée"), [contrôleur](../src/Controller/ListIndexController.php "Ligne 13 à la révision auditée"), [repository](../src/Repository/AccessibleListRepository.php "Ligne 15 à la révision auditée"), [vue](../templates/listes/index.php) ; E01/E02. T14 local réalisé, validation historique sur cible ouverte. |
| P3.5a — consultation et impression | Contrôleur de données commun et templates séparés ; E01/E02, confidentialité du PDF pour trois rôles. Papier multipage/physique non établi. |
| P3.5b — gestion listes/idées | Routes conservées, [ListFormController](../src/Controller/ListFormController.php "Ligne 15 à la révision auditée") et [IdeaFormController](../src/Controller/IdeaFormController.php "Ligne 9 à la révision auditée"), validations et transactions conservées ; E01/E02/E03. |
| P3.5c — identité | Connexion/inscription/profil/récupération : décision HTTP dans routes, services et vues séparées, [ProfileController](../src/Controller/ProfileController.php "Ligne 13 à la révision auditée"). E01/E02/E07. |
| P3.6 — administration et composants | Repository/service admin, templates, helpers communs ; E01/E02/E04/E07. Widgets de notifications gardent une lecture PDO et les routes une orchestration : architecture transitoire assumée, pas MVC pur. A10/A11. |
| P4.1 — audit UX et variantes | [Audit de conception](ui-ux/audit.md) et variantes présentes dans l'historique ; constat documentaire, pas preuve d'efficacité utilisateur. |
| P4.2 — référence retenue | [Éclat essentiel](ui-ux/eclat-essentiel.md), palettes et logo, cartes-liens/listes et actions d'idées distinctes ; vérification code et E04. |
| P4.3 — contrat des composants et écrans | [Spécification](ui-ux/phase-4-3.md) confrontée aux vrais templates : boutons, champs, états, confirmation, navigation, pied et impression. A10 ; onde de carte non portée, écart documentaire ci-dessous. |
| P5.1 — navigation et Mes listes | Lien d'évitement, navigation selon rôle, état courant, cartes natives, états vides, pied ; E01/E02/E04, clavier et repli CSS sans JS. |
| P5.2 — idées et impression | Cartes d'idées non cliquables, actions séparées, rôle/état explicite, noms/prix/liens échappés, PDF protégé ; E01/E02 et capture indépendante E04. |
| P5.3 — formulaires de gestion | Labels, valeurs conservées pour erreurs prévues, confirmation nommant l'objet, annulation et retour du focus, fallback `<details>` ; E01/E02. A09 sur limites non gérées. |
| P5.4 — identité | Autocomplétion adaptée, pas de mot de passe réaffiché, erreurs et focus, récupération distincte ; E01/E02. A02/A03/A13 et limites AT. |
| P5.5 — admin, notifications, statique et erreurs | Notifications dans le flux, pas d'autohide, confirmation serveur avant retrait et réessai ; E01/E02/E04. Contenus statiques et vidéos à la demande ; A04/A05/A10/A11/A12. |
| P5.6 — revue, responsive, thèmes et artefact | E02 contrôles ciblés 320/390/768/1440, thèmes, clavier, focus, contrastes et PDF ; E04 DOM/couleurs forcées/captures ; E05/E06 artefact. Pas de matrice exhaustive page × taille × thème × rôle × état ni d'audit RGAA complet. |

## 5. Parité historique et permissions

### Parcours et différences intentionnelles

Les URL, paramètres d'identification, types de partage, opérations métier et rôles sont conservés. La parité retenue est celle des **usages légitimes**, pas celle des vulnérabilités corrigées depuis `614eb9c`. L'état procédural `45bfc3f` sert de comparaison pour les extractions ; les requêtes ont été rapprochées des repositories actuels et des assertions de caractérisation, puis les cas sensibles complétés par E03/E07.

| Parcours historique | Parité et exceptions explicites |
|---|---|
| Accueil, connexion, inscription, compte | Redirections et données personnelles/historique des dix connexions conservés ; mot de passe brut pour nouveaux comptes, fallback historique et session liée au hash. A03/A13 empêchent une conformité sans réserve. |
| Mes listes | Listes privées du propriétaire, limitées autorisées et **toutes les publiques** pour les membres ; tri par nom, propriétaires actifs, dédoublonnage par UNION. Plus de deux propriétaires historiques gérés par résumé. Pas de nouvelle recherche fonctionnelle. |
| Création solo/duo | Dernier ID sur même PDO, propriétaire et copropriétaire actifs, attribution admin sans écraser un propriétaire existant, compatibilité du bouton historique `save=0`. Annuaire duo inchangé mais risqué : A08. |
| Renommer, visibilité, partager, retirer/changer un rôle | Correspondance liste affichée/POST, propriétaire revérifié en transaction ; invitation seulement en limité, propriétaires protégés. Passer en privé retire les non-propriétaires ; retour vers un mode partagé réattribue les admins manquants. |
| Premier accès public | L'ancien GET écrivait automatiquement le droit. V2 conserve le résultat mais passe par POST CSRF puis 303, bouton sans JS et auto-soumission seulement dans les contextes prévus. **Changement de sécurité intentionnel**, pas parité des effets GET. |
| Réserver/annuler | Même intention métier ; propriétaire ou modérateur avec ancien droit lecteur superposé ne peut plus utiliser l'endpoint lecteur. Contrôle prioritaire ajouté ; E02/E03. |
| Ajouter/modifier/supprimer une idée | Même ID et parent, homonymes distingués ; propriétaire achat/suppression, modérateur édition/réservation personnelle uniquement, données tierces inchangées. État acheté bloque la réservation. |
| Suppression de liste/idée | Suppression logique conservée ; retrait des autorisations lié au parcours de liste, pas purge des historiques. Les parents supprimés ne donnent plus accès. |
| Impression | Même contenu métier et droits ; présentation A4 modernisée. Propriétaire ne reçoit pas les réservations ; lecteur/modérateur les voient. E02 vérifie PDF, pas seulement CSS. |
| Admin et notifications | Notification persistée puis mail ; ciblage actifs, pas de purge administrative ; lecture limitée au compte et CSRF AJAX. A10/A11/A12 qualifient les limites restantes. |
| Pages publiques/erreurs | Routes et textes conservés, hormis l'ancien lien retiré ; A04/A05 sur textes à mettre en cohérence. La vidéo distante d'origine n'est pas qualifiée par sa copie locale. |

### Matrice des rôles effectifs

| Action | Anonyme / compte supprimé | Propriétaire ou copropriétaire | Modérateur de liste | Lecteur | Membre non invité | Administrateur global |
|---|---|---|---|---|---|---|
| Voir Mes listes | Connexion requise | Oui | Oui, listes autorisées + publiques | Idem | Publiques | Selon ses droits + publiques |
| Liste privée | Non | Oui | Non, même droit historique résiduel | Non | Non | **Pas de passe-droit privé** |
| Liste limitée | Non | Oui | Oui | Oui | Non | Seulement si droit attribué |
| Liste publique | Compte requis | Oui | Oui | Oui | Accès lecteur via POST | Pas de passe-droit de gestion de liste |
| Gérer/supprimer liste et droits | Non | Oui | Non | Non | Non | Seulement s'il est propriétaire |
| Ajouter/modifier idée | Non | Oui | Oui sur partagé | Non | Non | Selon son droit de liste |
| Supprimer idée / déclarer achat propriétaire | Non | Oui | Non | Non | Non | Seulement s'il est propriétaire |
| Réserver | Non | Non | Dans le formulaire d'édition, sa réservation seulement | Endpoint lecteur, sa réservation seulement | Après accès public seulement | Selon son droit de liste |
| Voir réservation à l'écran/PDF | Non | **Non**, y compris copropriétaire | Oui | Oui | Après accès autorisé | Selon son droit de liste |
| Panel/envoi admin | Non | Seulement si admin global | Non | Non | Non | Oui, rôle actif revalidé et verrouillé |

E01/E02 couvrent sessions supprimées/rôle périmé/IDs croisés ; E03 complète priorité propriétaire/lecteur, modérateur et absence de privilège admin sur privé. Les droits restent dans SQL et le service, pas seulement dans les boutons. Un administrateur supprimé/reclassé peut conserver un **droit de liste** acquis auparavant : le rôle global et le rôle de liste sont distincts ; aucune révocation automatique générale ne doit être supposée.

La parité sur les fixtures est établie pour les usages ci-dessus ; cela ne prouve pas la compatibilité de chaque donnée de production inconnue. T14 reste ouvert pour cette recette sur cible autorisée, sans invalider son extraction locale réellement réalisée.

## 6. Couverture réelle et lacunes des tests

Les comptes 91/21/118 sont des **scénarios de suites partiellement recouvrants**, pas 230 parcours uniques, ni un taux de couverture. Aucun rapport de couverture lignes/branches ou mutation testing n'est produit. Il n'est donc pas possible d'annoncer un pourcentage sérieux.

| Niveau | Ce qu'il prouve | Ce qu'il ne prouve pas |
|---|---|---|
| [security_regressions](../tools/tests/security_regressions.py) | Contrôleurs, cibles croisées, transitions, pannes injectées/rollback, CSRF/helpers, homonymes. | Source de route réécrite/tronquée avant rendu ; PDO factice interprète des fragments SQL : ni syntaxe moteur ni toutes les jointures/concurrences. |
| [reset_regressions](../tools/tests/reset_regressions.py) | Expiration, compte absent/supprimé, CAPTCHA/mail en échec, rejeu, absence d'effet, atomicité demandée. | Appels externes remplacés, transport et PDO factices ; pas de vrai Google ni de course simultanée de deux complétions. |
| [web_regressions](../tools/tests/web_regressions.py) | Bootstrap/session réels dans copie temporaire, validation, rendu, erreurs, CSRF, cookies CGI. | PDO remplacé, HTTPS simulé, routes copiées ; pas navigateur ou moteur SQL. |
| [tests MariaDB](../tools/local/checks.sh "Ligne 9 à la révision auditée") | InnoDB, verrou, rollback, lectures filtrées/droits superposés, notifications et services. | Pas toutes les combinaisons de panne à chaque statement ni tous les ordres d'interblocage. |
| [browser.py](../tools/local/browser.py) | Parcours HTTPS/MariaDB/Mailpit, rôles, double réservation concurrente, formulaires, clavier, contrastes ciblés, PDF réel. | Un scénario ordonné peut dépendre de l'état laissé par les précédents ; `assert` doit rester actif, comme dans le lanceur. Chromium seul, snapshot modifié, pas AT ni charge. Un raster généré n'est pas une inspection humaine de tous les PDF possibles. |
| E03/E04/E07 | Cas indépendants hors scénario principal : IPv6, limites, alias de mot de passe, répétitions, DOM/HTTP et artefacts. | Sondes ponctuelles, pas couverture exhaustive ni nouvelle suite pérenne intégrée à la CI. |

**Lacunes ayant révélé un défaut :** IPv6 strict/non strict (A03), limites/emoji (A09), politique faible testée comme comportement normal (A02), répétition des tentatives (A07), nouveaux comptes à secret avec entité (A13), réponse admin invalide (A10), double envoi (A11). Elles étaient absentes de la protection automatisée courante ; les sondes les documentent sans les corriger.

**Scénarios encore manquants dans les suites pérennes, à prioriser :** deux inscriptions simultanées/collision d'email, réinitialisations simultanées et interblocages, changement de rôle/visibilité pendant édition/réservation, échec SMTP après commit/reprise, perte de réponse après commit et rejeu, volumes élevés (listes, idées, propriétaires, notifications), dates historiques invalides, noms encodés à la borne SQL, réservataire supprimé/droit retiré, notifications sans JS et déjà lues dans un autre onglet, erreurs sur sélection admin multiple, Safari/Firefox/iOS, zoom natif et lecteur d'écran, impression multipage longue. L'index email unique et les verrous réduisent plusieurs de ces risques, sans les rendre testés. Les scénarios manuels correspondants sont dans le [catalogue](recette-utilisateur-v2.json).

## 7. Revue indépendante UI/UX et accessibilité

- **Cohérence visuelle :** tokens prune/crème/rose présents dans [style.css:1](../css/style.css "Ligne 1 à la révision auditée"), titres droits, cartes de listes entièrement liées et soulignées, cartes d'idées non liées, actions explicites, logo cadeau, pied à deux zones. [Capture propriétaire](../build/audit-global-v2/ui/owner-ideas-1440.png) inspectée : hiérarchie, boutons, cartes et notification non superposée au pied cohérents. Bootstrap 5 est conservé ; ce n'est pas une nouvelle migration Bootstrap.
- **Responsive/thèmes :** preuves E02 réutilisées aux quatre largeurs et deux thèmes ; E04 ajoute couleurs forcées, mouvement réduit et 320 px sur formulaire d'idée, sans débordement horizontal. [Capture couleurs forcées](../build/audit-global-v2/ui/forced-colors-320.png) inspectée : labels, contours et commandes visibles. Cela ne démontre pas toutes les combinaisons de contenus longs.
- **Structure :** E04 examine listes, idées, création duo, édition liste/idée, compte, quatre pages statiques et trois erreurs : un `main`, un H1 dans le contenu, pas d'ID dupliqué, de champ sans nom associé ou de référence `aria-describedby` cassée dans ces états. E01/E02 couvrent les formulaires d'identité et leurs erreurs ; A10 reste un contre-exemple sur réponse invalide admin.
- **Clavier et retours :** E02 vérifie Tab/Maj+Tab, menu/Échap, confirmation et restitution du focus, action de réservation explicite et notifications après réponse serveur. Repli sans JS confirmé par E04 : bouton du menu masqué, liens directement visibles via [CSS:298](../css/style.css "Ligne 298 à la révision auditée"). Suppressions disposent de `<details>` ; les notifications, en revanche, n'ont pas de formulaire HTML de marquage sans JS : amélioration progressive à compléter, scénario NOT-002.
- **Erreurs :** plusieurs formulaires gardent les valeurs non secrètes et associent leurs erreurs. A09/A10 montrent que cette qualité n'est pas uniforme. Un conflit 409 de réservation et un refus CSRF peuvent aussi rendre un texte seul sans navigation ; sécurité correcte, récupération UX à améliorer. Le prix est du texte libre, sans paiement : ne pas lui attribuer une validation monétaire qui n'existe pas.
- **Contrastes :** les mesures E02 portent sur paires calculées et états ciblés (texte 4,5:1 et case CGU 3:1 dans les tests), pas sur chaque combinaison. Les captures n'ont pas servi à inventer un ratio. Pas de taux RGAA extrapolé.
- **Impression :** E02 contrôle le texte, le format A4, le nombre de pages de la fixture et la confidentialité des trois PDF. Pas de rejeu inutile. La recette multipage, sur imprimante et avec noms/commentaires très longs reste humaine.

**Limite de conformité, non travail local restant caché :** aucun outil exposé ne pilote la restitution d'un lecteur d'écran ; NVDA/Firefox n'ont été trouvés ni dans le PATH, ni aux emplacements usuels vérifiés, ni parmi leurs processus. Le banc disponible fournit Chromium headless/Selenium, pas une combinaison AT auditive validée. Aucun outil n'a été installé ni réglage système changé. Safari/iOS, lecteur d'écran, zoom natif 200/400 %, gestionnaire de mots de passe, vrai reCAPTCHA et imprimante nécessitent un relais humain explicitement décrit dans le catalogue. **Conclusion RGAA suspendue** : pas de conformité globale ni de pourcentage calculé ; ce rapport est une revue d'accessibilité ciblée, pas un audit ARA exhaustif.

**Écarts de conception/documentation :** la spécification demande une onde sur cartes-liens ; l'application conserve volontairement des liens natifs sans onde/délai, comme le décrit le bilan, mais la spécification n'explicite pas cet abandon. Le menu utilise le seuil Bootstrap 768 px, pas celui de l'atelier 480 px ; les panneaux gardent aussi certaines dimensions Bootstrap. Écarts non bloquants, à ratifier et documenter, pas des régressions fonctionnelles. Recherche, images utilisateur, archivage/PWA et autres fonctions proposées dans les maquettes ne sont pas des fonctions PHP livrées ; elles ne sont pas promises dans le catalogue.

## 8. Livraison, risques résiduels et documentation

### Secrets historiques et ancien lien : constat indépendant sans valeur sensible

E06 vérifie en mémoire la connexion SQL littérale dans `614eb9c:scripts/verif/index.php:17`, l'affectation du secret reCAPTCHA dans `614eb9c:pages/reset-password/index.php:44`, et l'ancien lien dans `70201d9:pages/accessibilite/index.php:78`. **Aucune valeur n'a été affichée, copiée ou testée.** Deux catégories de valeurs historiques ont été recherchées dans les fichiers courants suivis : aucune occurrence retrouvée. Aucun ancien lien de liste dans la déclaration courante. Cela prouve le retrait courant de ces éléments connus, pas une recherche universelle de tous les secrets ni la neutralisation de l'historique et des copies.

**Publication conditionnée à une prise en charge humaine :** identifier en privé les accès/listes concernés, confirmer rotation/révocation et destinataires/copies de l'ancien lien, décider des mesures proportionnées. Les listes limitées/privées exigent des droits et un compte ; les publiques sont visibles dans le catalogue des membres. L'ancien lien ne doit donc être décrit ni comme un accès universel automatique ni comme sans impact. Pas de tentative sur cette valeur ni de révocation distante réalisée.

### Cible LWS et reprise

- Le code utilise des fonctionnalités compatibles avec PHP 8.2 et a tourné sous 8.2.35 dans le banc ; PDO MySQL et les extensions nécessaires doivent être vérifiés sur **la cible**. Composer ne déclare pas les exigences d'extensions : un `composer install` réussi ne suffit pas à les qualifier.
- Les [règles HTTP](../.htaccess "Ligne 2 à la révision auditée") refusent secrets, sources, templates, build et outils ; E02/E04 observent des **403** sur l'Apache local, dont `.git/HEAD`, autoload et schéma. `AllowOverride`, modules Apache, document root et anciennes copies LWS ne sont pas établis. Le fait que certaines protections soient sous `IfModule` rend ce contrôle de cible indispensable.
- Le [workflow](../.github/workflows/deploy.yml) ne démontre pas de protocole FTPS explicitement configuré, d'environnement protégé ou de règles de branche effectives. Son filtre d'exclusion ne constitue pas un artefact par liste blanche et ne nettoie pas nécessairement les anciennes copies distantes. Aucun essai FTP ou modification GitHub.
- La [migration de jetons](../tools/migrations/001_password_reset_tokens.sql "Ligne 3 à la révision auditée") est additive et chargée à blanc par le banc ; elle n'est pas un gestionnaire de migrations idempotent ni la preuve d'une application sur une base existante. Profil et récupération la requièrent. Vérifier schéma, index/moteurs, droits, sauvegarde et migration sur une cible autorisée avant activation.
- Aucune sauvegarde réelle/restauration ni retour arrière LWS exercé. Conserver un artefact précédent compatible ne suffit pas à revenir sur les données : tenir compte des écritures depuis la sauvegarde et ne pas supprimer automatiquement les ajouts de schéma. Restaurer des données serait une opération distincte, non autorisée ici.

### Maintenabilité et cohérence documentaire

L'extraction est réelle : un PDO applicatif, repositories SQL, services transactionnels, contrôleurs de préparation et templates. Pas de framework imposé ni abstractions qui retirent les verrous. Dette restante : orchestrations longues dans les routes de gestion, lectures de notifications dans le widget, petits helpers globaux et duplication de structures de formulaires ; ce sont des compromis transitoires, pas à eux seuls des défauts de sécurité. Les fermetures de curseurs sont généralement protégées par `finally` ; les fragments SQL dynamiques proviennent de choix fixes et de marqueurs préparés, pas de concaténation libre des entrées.

Le [backlog](architecture/backlog.md "Ligne 11 à la révision auditée") garde **T13/T14 ouverts**, ce qui correspond aux preuves : T14 réalisé localement, pas qualifié sur cible ; T13 packaging local réalisé, CI/livraison incomplètes. Le README et le socle agents mettent surtout en avant la fin de phase 3 et la préparation possible de phase 4, alors que le code et l'historique vont jusqu'à 5.6 : dérive de synthèse **faible**, à actualiser ultérieurement sans effacer l'histoire. Les anciens tableaux 0–7 et les états de novembre sont explicitement historiques : ne pas les lire comme statuts courants. A04 est une contradiction réelle du contenu publié, pas seulement une ancienne note documentaire.

## 9. Conditions de clôture et usage du catalogue

Le [catalogue JSON](recette-utilisateur-v2.json) définit **72 scénarios** stables avec rôle, prérequis, étapes, résultat attendu et risques, en conservant les 30 identifiants initiaux. **Leur présence ne prouve pas leur exécution manuelle.** Les preuves automatisées et les anomalies connues sont distinguées ; certains résultats cibles décrivent un comportement à obtenir après traitement d'une anomalie, pas celui que la référence garantit déjà.

Pour la recette encadrée : conserver les jeux fictifs, consigner navigateur/appareil/rôle/référence, résultats et anomalies ; exercer tous les P0 et les cas limites de confidentialité. Ne pas accepter les KO connus comme des validations du produit, ni les utiliser pour bloquer artificiellement tous les autres parcours. Traiter les relais AT, navigateurs et impression dans une campagne humaine dédiée.

Avant toute publication séparément autorisée : traiter A01/A02/A03/A07/A13, arbitrer confidentialité/conservation et déclaration d'accessibilité, clôturer les validations opérationnelles T8/T13/T14 sur preuves de cible, migrations, secrets, transport, sauvegarde/restauration et rollback. **Aucune clôture de ticket, correction ou opération distante n'a été faite par cet audit.**


## Suivi posterieur : lot 1 du 20 decembre 2026

A02, A03, A07 et A13 : corrections locales du lot 1, avec migration 002 obligatoire avant activation sur cible. Voir [choix, migrations, retour arriere et preuves](security/remediation-lot-1.md). Les constats et preuves historiques ci-dessus restent ceux de leur reference, pas les comportements attendus apres ce lot. Les comptes de format inconnu conservent leur compatibilite sans rehash ambigu ; leur transition exige un changement explicite du secret.

Aucune modification de base reelle, du workflow, aucun commit, push ou deploiement. T13/T14 et les autres anomalies restent ouverts selon leurs criteres propres ; la validation de cible et le NO GO de publication ne sont pas leves.


## Lot 2 de remédiation — 20 décembre 2026

A09/A10/A11/A12 traitées localement ; voir [décisions, migration, reprise et limites](security/remediation-lot-2.md).
Migration 003 requise avant activation. Aucune opération réelle, aucun commit/push/déploiement ni changement du workflow.
Les corrections du lot 1 sont conservées. T13/T14 et le NO GO de publication restent ouverts selon leurs critères de cible.


## Lot 3 — 20 décembre 2026 : A08 et A04

- **A08** : annuaire duo supprimé, copropriétaire par adresse exacte, partage sans retour d'existence spécifique, droits affichés sans emails, quotas compte/source. Administration légitime conservée avec ses contrôles. Migration 004 requise avant activation.
- **A04** : étude de conservation livrée ; arbitrage humain et incohérence des mentions légales **toujours ouverts**. Aucune purge et aucun engagement public modifiés.
- Voir [décisions, limites, migration et validation](security/remediation-lot-3.md). Lots précédents préservés ; T13/T14 et NO GO de publication inchangés. Aucun accès production, commit, push ni déploiement, aucun changement de workflow.

## Suivi lot 4 — après la référence auditée

- **A04** : [durées validées et mentions corrigées localement](security/conservation-donnees.md).
  [Lot 4](security/remediation-lot-4.md) : contrôles fictifs, aucune modification
  de données ni de planification en production. Reste ouvert pour qualification,
  migration et activation sur cible, incluant la preuve de non-résurrection.
- **A03** : la limitation IPv4 de l'audit reste un constat sur `a015ed3`.
  Le [lot 1](security/remediation-lot-1.md) a élargi et vérifié la colonne IPv6
  sur le banc. La future version de recette devra être identifiée par un
  artefact/une révision distincte et exécuter les parcours IPv6 ; le réseau et
  le schéma LWS ne sont pas qualifiés. Pas d'autorisation de publication.

## Version candidate à la recette

La révision candidate est `6e25e13f0185b9d748379e9a18082b60d4533ccc` (lots 1 à 4 et régressions).
La sauvegarde documentaire qui la référence ne modifie pas les sources exécutables.
Le [catalogue](recette-utilisateur-v2.json) rassemble désormais 74 scénarios,
tous non exécutés manuellement. Il identifie également le manifeste SHA-256
de l’artefact Composer local. La recette reste à mener sur le banc fictif
HTTPS, incluant IPv4 et IPv6 avec les migrations 001 à 005 ; aucun feu vert
de publication ni validation sur LWS n’en découle.
