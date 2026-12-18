# Environnement local isolé

État du 5 novembre 2026 : Docker Desktop répond ; le CLI est installé dans le profil utilisateur et n’était pas dans le PATH de ce terminal. Le projet existant `F:\matth1371558-db-test` contient Compose, son `.env` privé et `schema-only.sql`. L’utilisateur a confirmé que cette structure est inchangée par rapport à la production.

## Base et configuration

MariaDB 10.11.19 est démarré par le Compose existant, uniquement sur `127.0.0.1:3307`. Le volume et le schéma initial sont conservés. `application.local.json` et `mail-capture/` ont été créés dans ce dossier hors dépôt ; ils réutilisent uniquement les accès fictifs Docker. Ne pas afficher leur contenu.

Le schéma déclare les six tables métier InnoDB, des clés étrangères et une unicité globale du mail, y compris pour les comptes supprimés. Plusieurs colonnes historiques restent en `utf8mb3` : le charset du serveur ne prouve pas qu’elles sont en `utf8mb4`. Aucun moteur, index, encodage ou enregistrement de production n’a été modifié.

Exemples PowerShell depuis le dépôt, après vérification des destinations :

```powershell
$taskDocker = Join-Path $env:LOCALAPPDATA 'Programs\DockerDesktop\resources\bin\docker.exe'
& $taskDocker compose --project-directory 'F:\matth1371558-db-test' up -d db
& $taskDocker build --file tools/local/Dockerfile.php-test --tag lic-php-test:8.2.35 tools/local
& $taskDocker run --rm --network none --env COMPOSER_CACHE_DIR=/workspace/.cache/composer-cache --mount "type=bind,source=$PWD,target=/workspace" lic-php-test:8.2.35 php composer.phar check
```

Si Docker est installé autrement, utiliser son chemin réel. La construction télécharge l’image PHP et des paquets publics ; les tests Composer de cette image sont ensuite exécutés sans réseau. L’image inclut unzip pour extraire les archives de dépendances. L’image est un outil de développement, pas un artefact de déploiement. Le `vendor/`, le cache de paquets et le PHAR Composer doivent avoir été installés et vérifiés selon [T13](outillage-t13.md). Le chemin de cache ci-dessus correspond à l’installation isolée réalisée ici ; adapter explicitement si l’installation utilise un autre cache.

## Suites explicites MariaDB et HTTPS

Un réseau interne `lic-security-tests` a été créé, et le conteneur `cadeaux-db-test` y a été rattaché avec l’alias `db`. Pour un nouvel environnement, inspecter le réseau avant de le créer/rattacher ; ne pas remplacer un réseau existant au nom identique sans vérifier son usage.

```powershell
python tools/tests/mariadb_regressions.py --database-directory 'F:\matth1371558-db-test' --docker "$taskDocker" --php-image lic-php-test:8.2.35
```

La suite refuse une image MariaDB différente, un port publié ailleurs que le loopback et un export contenant des INSERT/REPLACE. Elle crée une nouvelle base `lic_security_<identifiant>` à chaque exécution, importe uniquement les CREATE/ALTER du schéma puis la migration additive T6 et insère ses fixtures. Les contrôleurs utilisent le vrai bootstrap et PDO sous PHP 8.2.35, dans le réseau interne ; seule l’entrée/sortie CAPTCHA de la demande de récupération est remplacée par une réponse fictive. Les transactions, contraintes et verrous restent réels.

Les bases générées sont conservées pour inspection ; aucun DROP DATABASE ni nettoyage automatique n’est exécuté. Les noms des bases réussies et les limites figurent dans le [bilan](verification-backlog-2026-11-05.md). La base initiale `cadeaux_test` n’est pas utilisée pour les fixtures.

```powershell
python tools/tests/local_https_checks.py --docker "$taskDocker" --database-directory 'F:\matth1371558-db-test' --database NOM_LIC_SECURITY_AFFICHE_PAR_LA_SUITE
```

Cette seconde suite réutilise uniquement une base synthétique générée. Elle crée un certificat local éphémère, approuvé uniquement par son client de test, et un conteneur PHP temporaire. Aucun certificat n’est installé dans Windows. Le proxy TLS n’accède qu’au backend loopback et ne suit aucune redirection. Le routeur du test reconnaît uniquement son proxy par un jeton éphémère ; aucune protection HTTPS du code partagé n’est désactivée.

Pour vérifier le paquet réellement construit, ajouter `--application-root dist/release-20261105-sentry` : ce paquet est monté en lecture seule, contient le SDK requis mais désactivé et exclut les dépendances de développement. Le scénario couvre aussi la connexion historique avec caractères spéciaux, le masquage des réservataires aux propriétaires (consultation/impression) et le diagnostic privé d’une exception fictive.

Pour permettre les ports publiés sur Docker Desktop, ce conteneur est aussi rattaché au bridge local existant. Il n’est donc pas techniquement privé de toute connectivité réseau : ses flux URL PHP et le mail natif sont désactivés, SQL cible exclusivement `db`, le transport est `capture` et le client ne contacte aucune URL de production. Le conteneur est arrêté/supprimé et ses fichiers privés temporaires sont retirés en fin de test. Les révocations de rôle et suppressions de compte testées ne concernent que les fixtures.

## Interface et limites

`composer test:ui` utilise Chrome/Edge installé et un Node.js fournissant `fetch`/`WebSocket` globaux (Node 24.14.0 utilisé ici), une page PHP synthétique et les CSS locaux ; aucun bootstrap SQL/mail. Les requêtes de page externes sont bloquées. Les captures sont dans `.cache/ui/`, ignorées par Git. Le test couvre bureau/mobile, largeur 320 px, thèmes, texte 200 %, navigation clavier et contraste des principaux liens/actions. Il ne constitue pas un audit RGAA ni un test de lecteur d’écran.

Les versions PHP/MariaDB et le schéma correspondent aux références déclarées, mais cet environnement ne reproduit pas LWS à l’identique : distribution système, SQL mode de production, fuseau, extensions exactes, proxy, Apache et transport mail natif restent à comparer. Une base synthétique ne valide pas la restauration T0 d’une sauvegarde réelle.

Pour arrêter la base sans effacer le volume : `docker compose --project-directory F:\matth1371558-db-test stop db`. Aucune suppression de volume n’est prévue.
