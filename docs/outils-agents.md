# Outils et contexte des agents

Évaluation locale du 18 décembre 2026 sur `develop`. Le dépôt contenait déjà
des changements non commités ; ils ont été conservés. Aucun résultat ne
constitue une validation de production.

## Utilisation

Le socle partagé est [AGENTS.md](../AGENTS.md). Copilot et Codex peuvent le
charger ; vérifier sa découverte dans le client utilisé. Cline reconnaît aussi
`AGENTS.md` : vérifier que cette règle est activée dans son panneau. Les
consignes ciblées Copilot restent dans `.github/instructions/`. Une instruction
guide l'agent mais ne remplace pas un contrôle technique.

Ripgrep 15.0.0 était déjà disponible localement. Depuis la racine, préciser
autant que possible le dossier, le type et le motif :

```powershell
rg --ignore-file .github\agent-search.ignore -n -F "lic_autorisation" pages scripts src
rg --ignore-file .github\agent-search.ignore -l -F "csrf_token" pages scripts widgets
```

Le fichier [agent-search.ignore](../.github/agent-search.ignore) exclut le
graphe, les dépendances, les caches, les fichiers minifiés et certains noms de
secrets ou exports. Il doit être indiqué à chaque commande : il n'est pas
chargé automatiquement par tous les clients ou outils de recherche. Les règles
`.gitignore` restent actives. Les fichiers cachés sont omis par défaut ; pour
chercher une consigne connue, indiquer son chemin explicitement et contrôler
les résultats. Pour un fichier exclu nécessaire, rechercher son chemin précis
avec `rg -n -F "motif" chemin` sans l'option `--ignore-file`, après vérification
de sa sensibilité. Ne pas utiliser `-uuu` comme recherche générale : il
désactive les protections de filtrage.

Ces exclusions ne détectent pas tous les secrets et ne sont pas une frontière
de sécurité. Ne pas transmettre au service de recherche ou à un outil externe
des extraits sensibles, même si le filtre est actif. Utiliser uniquement des
questions générales pour les documentations distantes.

## Choix et limites

| Solution | Décision | Utilité et limites |
| --- | --- | --- |
| [ripgrep](https://github.com/BurntSushi/ripgrep) | Retenu, déjà installé | Recherche locale rapide et filtre explicite ; textuelle, pas d'analyse des droits ni des relations dynamiques. Une recherche filtrée peut manquer un fichier pertinent. |
| [Graphify](https://github.com/Graphify-Labs/graphify) | Candidat local testé, publication suspendue | Le graphe du dépôt reste daté du 24 octobre 2026. Le nouveau candidat conserve les liens JSON multiples mais contient des appels erronés et reste partiel. Voir les résultats ci-dessous ; vérifier les sources. |
| [Serena](https://github.com/oraios/serena) | Expérience temporaire seulement | Références plus précises que `rg` sur une fixture, mais initialisation et dépendances supplémentaires ; tentatives réseau bloquées pendant le test. Ne pas connecter au dépôt sans isolation réseau vérifiée. |
| [ast-grep](https://ast-grep.github.io/reference/languages.html) | Option ponctuelle, installation non permanente | Recherche structurelle PHP utile sur la fixture ; sortie JSON et démarrage plus coûteux. Ne prouve ni flux ni autorisation. |
| [RTK](https://github.com/rtk-ai/rtk) | Non activé | `err` a masqué un contexte d'erreur sur la fixture ; `bypass` a restitué les deux flux et le code. Éviter la compression automatique des diagnostics. |
| [Playwright CLI et MCP](https://github.com/microsoft/playwright-cli) | CLI et skill testés temporairement ; MCP à la demande | Parcours fictif hors ligne réussi. Le banc existant utilise Selenium/Chromium ; aucun bénéfice comparatif sur lui n'est établi. Captures et profils peuvent contenir des données sensibles. |
| [Context7](https://context7.com/) | MCP existant à la demande | Documentation actuelle ; les requêtes partent vers un service externe. Ne fournir ni code sensible ni secret ; vérifier la version et les sources officielles. |
| [GitHub MCP](https://github.com/github/github-mcp-server) | MCP existant à la demande | Doublonne partiellement `gh` et un second serveur GitHub visible dans cette session. Garder un seul serveur actif si possible, avec les seuls outils nécessaires et lecture seule par défaut ; ne pas changer les accès distants sans autorisation. |
| [PHPStan](https://phpstan.org/), `php -l`, tests isolés | Existant | PHPStan 2.1.33 est épinglé dans l'image locale ; niveau 1 sur un sous-ensemble décrit dans `tools/local/phpstan.neon`. Le lint vérifie la syntaxe ; les PDO factices ne prouvent ni SQL réel ni concurrence. |

Les versions externes et la disponibilité évoluent : vérifier les notes
officielles et les licences avant installation ou mise à jour. Un skill
spécifique et le skill officiel Playwright ont été essayés dans des espaces
temporaires, sans installation dans le dépôt. Ne pas multiplier les serveurs
MCP ; l'activation dépend du client.

## Tests

Avant d'exécuter un script, lire ses effets, ses destinations et ses fichiers
temporaires conformément à la [politique](security/politique-agents.md). Après
une modification PHP, lancer `php -l` sur les fichiers concernés et les tests
adaptés. Les suites suivantes utilisent des fixtures et des limites factices :

```powershell
python -B tools\tests\security_regressions.py
python -B tools\tests\reset_regressions.py
python -B tools\tests\web_regressions.py
git diff --check
```

Pour MariaDB, transactions et navigateur, voir le
[banc isolé](security/environnement-phase-2.md) et inspecter ses scripts avant
usage. `python tools\local\dev.py test` crée un projet Compose jetable et
supprime ses volumes ; sa construction peut télécharger des dépendances. Ne
pas confondre avec `reset`, qui efface les volumes du projet de développement.
Aucun test ne doit utiliser la configuration SQL ou le mail de production.

## Mesures et limites

Mesures locales sur un instantané avant l'ajout de ce guide, avec `rg 15.0.0` :

| Mesure | Avant | Après |
| --- | ---: | ---: |
| `rg --files`, fichiers visibles | 120 | 105 |
| Taille cumulée de ces fichiers | 3 670 766 octets | 2 084 310 octets |
| Règles Cline, octets UTF-8 | 2 969 | 1 104 |
| Fichiers applicatifs correspondants : `safe_output`, `lic_autorisation`, `csrf_token`, `beginTransaction` | 14 / 7 / 5 / 12 | 14 / 7 / 5 / 12 |

Le filtre réduit ici de 15 fichiers et 1 586 456 octets le corpus visible,
pas nécessairement le contexte envoyé au modèle. Les quatre recherches sont
limitées à `pages`, `scripts`, `widgets`, `src` et `tools/tests` : mêmes
ensembles de fichiers avant et après. Une recherche globale de `session`
retournait 44 fichiers sans filtre et 40 avec filtre ; une seule mesure donnait
59 ms et 46 ms respectivement. Ce temps n'est pas un benchmark reproductible.

Trois suites ont été rejouées après modification : 91 scénarios contrôleurs
et helpers, 21 de récupération, 65 Web et 7 requêtes CGI. Les données, PDO,
CAPTCHA et mail sont fictifs ; aucun moteur SQL ou navigateur réel testé ici.
Les modifications concernent les instructions et le filtre, pas le PHP.
Un test de filtrage sur fichiers fictifs a conservé deux sources, dont une
migration SQL, et exclu huit fichiers ou répertoires visés.

Les tâches architecture, recherche, diagnostic, modification PHP, revue de
sécurité et sélection des tests **n'ont pas été rejouées en paires avant/après
par des agents indépendants**. Tokens, appels, précision métier, erreurs et
temps de résolution ne sont donc pas mesurés. Pour une comparaison future :
mêmes six énoncés et état du dépôt, sessions neuves et même modèle ; noter
tokens réellement fournis par le client, appels, temps, fichiers pertinents
retrouvés/manqués et tests exécutés. Ne pas inclure de données réelles.

## Maintenance

- Revoir les exclusions lors de l'ajout d'une dépendance ou d'un fichier
  généré ; tester aussi une recherche ciblée des sources qui doivent rester
  visibles. Ne pas exclure les migrations SQL du périmètre d'une revue SQL.
- Vérifier la fraîcheur du graphe avant usage. Toute reconstruction exige
  l'inspection préalable de son périmètre, de ses écritures et du réseau ; ne
  jamais envoyer le dépôt ou une clé à un service externe par défaut.
- Tester la découverte des instructions dans une nouvelle session de chaque
  client après modification. Garder les contraintes communes dans `AGENTS.md`
  et réserver les règles spécifiques à leur outil ou leur contexte.
- Réévaluer les outils différés uniquement sur un besoin concret, avec versions,
  permissions, sortie complète et bénéfices mesurés. Aucun commit, push ni
  déploiement n'a été effectué.

## Expériences complémentaires du 18 décembre 2026

Toutes les installations ci-dessous étaient temporaires. Pas de hook, proxy,
installation globale, commit ni déploiement. Les temps sont des mesures locales,
pas des mesures de tokens ni des garanties de performance. Les contenus
temporaires ont été supprimés ; deux dossiers vides restent verrouillés par
un processus de l'environnement partagé.

### Graphe candidat et blocage

Graphify **0.9.129** a traité localement une copie bornée de **51 fichiers
PHP/JS**, sans documentation ni configuration privée, sans extraction
sémantique ni appel à un modèle : **0 token d'extraction**. La construction
structurale et l'extracteur PHP existant ont produit 210 nœuds et 559 liens.
Une requête exacte sur `ListManagementRepository` retrouve le symbole ; une
requête « authentification » ne trouve aucun nœud. L'AST n'a pas trouvé de
symbole dans 21 fichiers, notamment des pages procédurales.

Le diagnostic sur l'extraction brute signale **7 boucles et 16 paires de
relations fusionnées**, dont des lectures et écritures entre les mêmes nœuds ;
une absence de lien n'est donc pas une preuve. Il ne signale aucun lien dont
l'extrémité manque. Le candidat ne contient plus l'ancien script de purge.
Après la copie, quatre fichiers source ont divergé : `scripts/auth/index.php`,
`scripts/verif/index.php`, `src/Service/AuthenticationService.php` et
`src/Service/RegistrationService.php`. La cause n'a pas été établie.

Par prudence, le candidat n'a **pas** remplacé le graphe existant. Il faudrait
un instantané stable, une gestion validée des relations multiples et une
vérification de toutes les sorties avant publication locale. L'ancien rapport,
ses vues HTML et son manifeste restent périmés. L'extracteur et ses résultats
sont des aides de navigation, jamais une preuve de sécurité.

#### Reprise après stabilisation

Une seconde copie isolée contient **53 fichiers PHP/JS**, sans configuration
privée. Leurs empreintes correspondent aux sources avant et après copie,
après extraction et lors d'une nouvelle vérification. Extraction locale
uniquement : **227 nœuds, 611 liens bruts**, sans extrémité manquante ;
21 fichiers restent sans symbole AST. Le JSON exporté avec `original_links`
contient les 611 liens ; leur relecture NetworkX conserve les relations
parallèles. Une fixture indépendante confirme la conservation d'une lecture
et d'une écriture entre les mêmes nœuds. Ce résultat ne valide pas les
relations elles-mêmes ni toutes les vues.

Le diagnostic signale sept appels réflexifs. Au moins deux sont faux :
[`ListCreationService::create`](../src/Service/ListCreationService.php) appelle
le dépôt, non lui-même, et
[`ListManagementRepository::prepare`](../src/Repository/ListManagementRepository.php)
appelle PDO, non lui-même. La requête exacte sur `ListManagementRepository`
fonctionne ; « authentification » ne trouve toujours aucun nœud. Le candidat
omet aussi les nœuds documentaires et d'image de l'ancien graphe. Les vues et
le manifeste n'ont pas été reconstruits ni validés ensemble. Leur remplacement
reste donc suspendu : corriger ou contourner de façon vérifiée les erreurs
d'extraction avant de publier un graphe cohérent.

L'export HTML testé référence une bibliothèque sur `unpkg.com` ; la vue HTML
existante fait aussi cette requête à l'ouverture. Ne pas l'ouvrir sans avoir
évalué cet accès réseau. Le JSON candidat reste une expérience, pas une preuve
des appels ou des autorisations.

### Comparaisons ciblées

| Outil | Expérience et résultat | Limite |
| --- | --- | --- |
| ast-grep **0.51.4** et rg **15.0.0** | Sur une fixture PHP à deux appels `header`, dont un multiligne, ast-grep trouve les deux sans prendre le commentaire ni la chaîne. Le motif rg testé trouve un appel, deux faux positifs et manque l'appel multiligne. Sur les dossiers PHP du dépôt, les deux trouvent 14 fichiers contenant un appel `header` ; ast-grep trouve 39 occurrences. | Sur la fixture, sortie JSON compacte : 905 octets contre 104 pour rg ; cinq démarrages environ 100–110 ms contre 21–31 ms. Motifs et formats différents ; pas de benchmark agent ni validation de tous les résultats du dépôt. |
| Serena **2.1.0**, Intelephense **1.14.4** | Deux fichiers PHP fictifs : une définition et deux références pertinentes retrouvées ; rg renvoie six lignes dont deux références pertinentes. `find_symbol` : 3 ms ; références : 3,013 s puis 1,009 s. | Deux connexions HTTP/HTTPS ont été bloquées par une garde Node lors du dernier essai ; destination et contenu inconnus, aucune surveillance réseau système. Aucun code du dépôt utilisé. Examiner aussi la licence du serveur PHP avant adoption. |
| RTK OSS **1.4.0** | Fixture avec erreur et sortie multiligne : sortie brute 20 080 octets ; `rtk err` 19 octets et code 7 conservé, mais contexte d'erreur perdu ; `rtk bypass` restitue exactement stdout, stderr et code. | Mesures uniques : 30 / 61 / 56 ms. Télémétrie désactivée par variable ; trafic réseau non surveillé. Aucun gain de tokens du modèle mesuré. |
| Playwright CLI **0.1.27**, Node **24.14.0** | Chromium existant, contexte hors ligne et page `data:` fictive : ouverture, recherche, clic et résultat vérifiés en 2 998 ms ; session nommée fermée. | Pas de comparaison MCP ou Selenium sur une tâche identique. Le mode hors ligne navigateur n'est pas un pare-feu système. |

Pour reproduire une installation temporaire sans scripts npm ni téléchargement
automatique de navigateur, depuis un dossier de test dédié :

```powershell
$env:PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD = '1'
npm install --prefix .\playwright-eval --ignore-scripts --no-audit --no-fund --save-exact '@playwright/cli@0.1.27'
npm install --prefix .\astgrep-eval --ignore-scripts --no-audit --no-fund --save-exact '@ast-grep/cli@0.51.4'
```

Utiliser une configuration Playwright avec contexte `offline`, navigateur
isolé et page synthétique ; fermer uniquement la session créée. Ces commandes
téléchargent des paquets publics ; inspecter leurs mises à jour et les scripts
avant de changer de version. Les commandes complètes non filtrées restent
nécessaires pour les erreurs et les revues de sécurité.

### Skills, clients et benchmarks

Le skill officiel `playwright-cli` de la version 0.1.27 a été installé dans un
espace temporaire avec `install --skills=agents`, téléchargement de navigateur
désactivé. Dans une nouvelle conversation Copilot, l'appel `skill` l'a chargé
et l'agent a décrit le parcours demandé sans lancer de commande. Un prototype
temporaire `lic-tests` a aussi été découvert et chargé ; il a sélectionné les
suites récupération et Web attendues. Ce test prouve la découverte et
l'application sur cette question, pas un gain par rapport à la documentation.
Il n'est pas installé dans le dépôt.

Une autre conversation Copilot a reçu le socle « Instructions pour les agents »
et a vu trois fichiers PHP/sécurité signalés par le client, sans pouvoir prouver
leur chargement intégral ni attribuer le socle à un fichier. Codex et Cline
n'ont pas été testés. Le binaire `copilot` visible est un lanceur qui indique
que Copilot CLI n'est pas installé.

Les six benchmarks en paires indépendantes sur le projet ne sont pas réalisés :
les conversations d'essai créées dans ce client restent rattachées à la
session et à plusieurs dossiers, dont le dépôt réel. Elles ne prouvent pas le
confinement nécessaire pour un test de modification ; l'environnement est
partagé et aucun bac à sable dédié n'est disponible. Les retours de contexte
consultés ne donnent pas de décompte de tokens par tâche. Les sessions de
découverte ci-dessus ne sont donc pas des benchmarks avant/après.

Il faut deux instantanés vérifiés sans toucher au dépôt courant, un environnement
isolé et des conversations neuves avec mêmes modèle, énoncés et permissions.
Relever les mesures réellement exposées par le client. Ne pas déduire une
économie de tokens du nombre d'octets ou des estimations des outils.
