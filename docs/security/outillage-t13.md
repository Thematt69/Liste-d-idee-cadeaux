# Outillage et autoload — T13

Préparé le 4 novembre 2026 à partir de `5e55ec0`. Ce document complète le [backlog](../architecture/backlog.md#t13--ajouter-ci-et-autoload) et le [suivi P0](plan-remediation.md). La validation d'hébergement T8 reste nécessaire avant publication.

**Complément du 5 novembre :** T13 finalisé localement ; voir le [bilan actualisé](verification-backlog-2026-11-05.md). La chaîne est maintenant vérifiée aussi sous PHP 8.2.35 Docker sans réseau, avec suites MariaDB et HTTPS distinctes, explicitement déclenchées sur données fictives.

## Installation et contrôles locaux

Composer 2.11.1 et Python 3.12+ sont utilisés en CI. Le manifeste résout les dépendances pour PHP 8.2.35, version déclarée de production ; `composer.lock` doit être versionné. `vendor/`, les caches et le PHAR Composer restent ignorés. Les plugins Composer sont interdits ; l'installation CI désactive aussi les scripts, puis appelle explicitement les contrôles relus.

Les outils verrouillés sont PHPUnit 11.5.57, PHPStan 2.3.5 et PHP_CodeSniffer 4.0.4. [PHPUnit 11 requiert PHP 8.2](https://docs.phpunit.de/en/11.5/installation.html). Installer Composer depuis sa [source officielle](https://getcomposer.org/download/), puis :

```text
composer install --no-interaction --prefer-dist --no-plugins --no-scripts
composer validate --strict
composer check
```

Avec un PHAR local, remplacer `composer` par `php composer.phar`. Pour le PHAR 2.11.1 téléchargé lors de cet incrément, le SHA-256 officiel vérifié était `6f1b891e1d4927d62740276c540fb490e47689e19e102c49e8da849794882f8c`. Aucun Composer global n'a été installé.

Le CLI local doit charger les extensions déclarées dans le manifeste et celles requises par les outils : notamment PDO MySQL, mbstring, DOM/XML, SimpleXML, XMLWriter et tokenizer. OpenSSL permet les téléchargements HTTPS ; curl et zip sont utiles à Composer. Lors de cette intervention, des DLL déjà installées ont été activées uniquement pour les processus d'outillage via `PHP_INI_SCAN_DIR` pointant vers `.cache/php/tooling.ini` :

```ini
extension=openssl
extension=mbstring
extension=curl
extension=zip
```

Le `php.ini` général et les fichiers de configuration du serveur n'ont pas été modifiés. Vérifier `php -m` et `composer check-platform-reqs` dans le même environnement que les commandes de contrôle. La [politique opérationnelle](politique-agents.md) reste applicable avant tout lancement de l'application.

## Périmètre progressif

- `composer lint` vérifie les fichiers applicatifs, `src/`, tests et outils PHP sans les exécuter ; `vendor/` est exclu.
- `composer test:unit` teste le validateur CSRF PSR-4 et sa parité avec les helpers des pages historiques. Un jeton de session vide est désormais refusé par les deux implémentations.
- `composer test:controllers` conserve les 53 scénarios à PDO factice.
- `composer test:release` construit une application fictive sans configuration SQL réelle, puis teste l'autoload de production et la déconnexion sur un serveur temporaire avec HTTPS simulé.
- `composer test:reset` vérifie 14 scénarios du contrôleur de récupération, avec frontières PDO/CAPTCHA/mail factices. `composer test:ui`, distinct de `composer check`, utilise Chrome/Edge et des données synthétiques ; les vrais tests SQL/HTTPS suivent les [commandes dédiées](environnement-local.md).
- `composer analyse` applique PHPStan niveau 8 au nouveau code `src/` et aux tests unitaires. `composer style` applique PSR-12 à `src/`, `tests/` et aux outils PHP de CI. Aucun reformatage global ni baseline masquant les erreurs existantes.

L'autoload `App\` pointe sur `src/`. La déconnexion est la route pilote et utilise `App\Security\CsrfTokenValidator`. Les autres parcours gardent leurs helpers procéduraux pendant cette transition ; les tests de parité couvrent formulaires, en-têtes AJAX, champs absents/malformés et priorité du POST. Le chargeur de la route pilote refuse la requête en 503 si le dossier `vendor/` n'a pas été livré.

## Artefact de production

`tools/ci/build_release.py` construit un répertoire neuf depuis une liste de chemins autorisés : entrée, `.htaccess`, licence, pages/scripts/widgets PHP, `src/`, templates et ressources publiques aux extensions prévues. Il installe séparément les dépendances verrouillées avec `--no-dev --prefer-dist --classmap-authoritative --no-plugins --no-scripts`, réseau désactivé et sans repli vers les sources. Depuis T17, 10 paquets runtime, dont Sentry 4.35.0, sont nécessaires ; les 29 paquets de développement restent exclus. Les extensions de production incluent désormais cURL.

Précharger le cache par `composer install --no-interaction --prefer-dist --no-plugins --no-scripts` (ou `--no-dev` pour la préparation de publication). Cette étape télécharge les paquets publics autorisés ; le constructeur réutilise ensuite le cache, avec un `COMPOSER_HOME` temporaire vide et sans authentification ni réseau. Un cache manquant provoque un échec. Le job de publication prépare ce cache avant la construction ; les fixtures vérifient aussi le refus d’un cache vide.

Le constructeur refuse un répertoire de destination existant, les liens symboliques et les chemins source sortant du projet. Tests, documentation, outils et métadonnées du projet, fichiers d’environnement, SQL, source maps et dépendances de développement sont exclus. Le `vendor/` de production est installé proprement avec les fichiers distribués et licences de ses paquets ; il est protégé des accès HTTP. Aucune dépendance n’est copiée depuis le `vendor/` de travail.

Exemple de construction locale, une fois les secrets externalisés (T8 reste requis avant publication) :

```text
python tools/ci/build_release.py --output dist/release --composer-phar composer.phar
```

Le constructeur avait initialement été testé uniquement sur un arbre fictif. Depuis le 5 novembre, le bootstrap charge une configuration privée hors application/document root ; les artefacts réels, sans fichier privé ni paquet de développement, sont testés sous HTTPS local avec leurs classes/templates et autoload de production. L’artefact courant est `dist/release-20261105-sentry`, intégration Sentry désactivée. `vendor/.htaccess` en interdit l’accès HTTP sur Apache lorsque les règles sont appliquées. Les protections effectives, la rotation et la gestion LWS restent à valider selon R8/T8 avant activation de la publication.

## CI et publication

Le contrôle existant `Validate PHP syntax` conserve son nom pour les règles GitHub existantes, mais exécute désormais la chaîne complète sur PHP 8.2.35, avec contrôle explicite de version. Les actions sont épinglées à des commits complets vérifiés auprès des dépôts officiels. Le verrou Composer est installé, le manifeste est validé, les tests/analyses passent avant toute publication, puis les avis de dépendances sont interrogés.

Le job `Deploy web` exige `main`, le succès des contrôles et la variable de dépôt `T13_DEPLOY_READY` égale à la chaîne `true`. Il référence l'environnement `production` et publie uniquement `dist/release/`. En l'absence de cette variable, les pushes vers `main` lancent les contrôles sans publier. Le transport préparé est FTPS explicite avec validation stricte du certificat, sur le port par défaut 21 de l'action ; aucun essai LWS n'a été exécuté.

Avant de définir cette variable, faire valider par le responsable T0/T8/R8 : sauvegardes/restauration, FTPS/port/certificat, configuration privée, versions/extensions PHP, règles de revue de `production`, restrictions de branche, secrets minimaux et retour arrière. Un nom d'environnement dans le YAML ne crée pas ces protections à lui seul. Vérifier le plan des changements FTP lors d'une intervention autorisée : le passage à l'artefact peut retirer des fichiers suivis par l'ancien état de synchronisation ; les exclusions conservées ne suppriment pas les anciennes copies internes exclues.

Ces paramètres distants n'ont pas été lus ni modifiés. Ne pas activer le job pour contourner un contrôle manquant. Aucun commit, push, migration ou déploiement n'est réalisé par cet incrément.

## Validation et retour arrière

Sur PHP CLI 8.5.11 local et PHP 8.2.35 Docker, les contrôles Composer, 33 tests PHPUnit/125 assertions, 53 scénarios de sécurité, 14 scénarios de récupération, le paquet fictif avec autoload `--no-dev` et refus de cache vide, PHPStan et PSR-12 passent. Les exigences de plateforme runtime sont satisfaites. Les vrais contrôleurs sous PHP 8.2.35/MariaDB 10.11.19, puis l’artefact final sous TLS local, ont aussi été vérifiés selon le bilan. Composer n’a signalé aucun avis lors de l’installation des dépendances Sentry ; aucune nouvelle exécution GitHub n’est confirmée ici.

Pour revenir au code précédent, préparer un patch ou artefact complet cohérent : route de déconnexion, chargeur et classe doivent être livrés ensemble. Ne pas retirer `vendor/` seul tant que la route l'utilise. Une ancienne version du helper acceptait un jeton vide ; conserver son refus lors d'un correctif ciblé. Une restauration du code ne restaure pas les données.
