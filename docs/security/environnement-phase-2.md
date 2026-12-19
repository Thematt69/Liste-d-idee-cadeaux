# Phase 2 — développement et vérification locale

**Statut final : banc opérationnel.** Suite complète terminée avec code 0 dans un projet neuf, puis arrêt/redémarrage du projet de développement et contrôle des deux URL depuis Windows (certificat TLS vérifié). Environnement de développement laissé démarré ; projet de tests retiré. La phase 3 peut commencer localement, par extractions testées, sans feu vert de publication.

## Utiliser le banc

Prérequis : Git, Python 3.9+ et Docker Compose v2 récent avec conteneurs Linux. Sous Windows, démarrer Docker Desktop (contexte `desktop-linux`), sous Linux utiliser le socket local du contexte `default`. Les constructions initiales téléchargent les images publiques, les paquets Debian et PHPStan ; les parcours applicatifs n'en dépendent pas. Depuis la racine :

| Commande | Effet |
|---|---|
| `python tools/local/dev.py config` | Valide la configuration Compose de développement sans afficher les paramètres. |
| `python tools/local/dev.py init` ou `up` | Construit la copie courante et attend le démarrage. À rejouer après modification du PHP ou des assets. Ne repeuple pas une base existante. |
| `python tools/local/dev.py logs` | Dernières requêtes Apache (chemin sans query string), erreurs PHP génériques. |
| `python tools/local/dev.py stop` | Arrête et retire les conteneurs, conserve la base et la configuration. Les messages Mailpit sont temporaires. |
| `python tools/local/dev.py reset` | **Efface uniquement les volumes du projet de développement lic-phase2-dev**, régénère ses clés, le certificat, les tables et les fixtures. |
| `python tools/local/dev.py test` | Construit un projet jetable distinct sans port hôte, vérifie la version exacte, lance le lint, PHPStan, les trois suites de phase 1 puis Chromium avec MariaDB ; retire les volumes de ce test, y compris en cas d'échec. |

Sous Windows, `py -3` peut remplacer `python`. Ouvrir [le site local](https://localhost:8443/pages/connexion/) et [Mailpit](http://127.0.0.1:8025/). Le certificat est autosigné pour localhost, sans installation d'une autorité système. Réserver l'exception navigateur à ce site ; Chromium automatisé épingle la clé du certificat généré.

Pour se connecter sans afficher un secret, utiliser le parcours « mot de passe oublié » et la boîte Mailpit. Adresses fictives : `owner@example.invalid`, `reader@example.invalid`, `second@example.invalid`, `moderator@example.invalid`, `admin@example.invalid`, `visitor@example.invalid`. Le septième compte est supprimé logiquement. Cocher le CAPTCHA local, suivre le lien capturé et choisir un mot de passe exclusivement local. Les listes limitée, publique et privée et les idées libres/réservées sont dans le [jeu initial](../../tools/local/seed.php).

## Architecture et frontières

PHP/Apache 8.2.35 utilise PDO MySQL et le bootstrap procédural de la copie de travail. [Le manifeste de construction](../../tools/local/Dockerfile.dockerignore) énumère les fichiers publiables ; y ajouter explicitement les nouveaux fichiers applicatifs. Aucun montage du dépôt entier, de configuration hôte ou de socket Docker. La [préparation](../../tools/local/snapshot.py) adapte les origines absolues uniquement dans la copie conteneur. Le fichier privé et la clé TLS sont générés hors racine Web dans un volume ; les clés DB sont dans un volume séparé non monté par Apache. Aucun paramètre de simulation n'est ajouté au code déployable.

MariaDB 10.11.19, Mailpit, le serveur reCAPTCHA factice, PHP et le navigateur restent sur un réseau interne. Seule la [passerelle de développement](../../tools/local/dev.yaml) relaie deux ports loopback vers deux destinations fixes. Pas de publication SQL ni SMTP. PHP utilise toujours `mail()` : msmtp ne livre qu'à Mailpit. Les clés et réponses du simulateur ne sont pas des clés Google. Ne pas utiliser de données personnelles ; les processus de l'utilisateur local peuvent lire la boîte de test.

Le [DDL](../../tools/local/schema.sql) provient exclusivement des CREATE/ALTER des six tables du schéma local de référence ; moteurs InnoDB, index non uniques des droits et colonnes historiques utf8mb3 conservés. [La migration de récupération](../../tools/migrations/001_password_reset_tokens.sql) est montée sans duplication après ce DDL sur volume vierge. Une évolution du schéma nécessite une nouvelle initialisation du banc pour la vérifier. Aucun export de lignes ni opération sur une base préexistante.

## Journal de vérification — 18 décembre 2026

- Phase 1 préservée dans la copie de travail. Étude en lecture de `php-monolith` : cible PHP, schéma de référence et principe de deux sessions concurrentes repris ; ni contrôleurs refactorisés, ni fixtures contournant la session, ni aperçu navigateur synthétique importés.
- Hôte PHP 8.5.11 : suites réussies (89 scénarios contrôleurs et helpers, 21 récupération, 60 Web et 7 CGI). Ce ne sont pas des tests SQL. Docker Desktop était arrêté ; après démarrage, MariaDB et Apache ont passé leurs sondes, sur une base neuve. Le premier montage réseau ne rendait pas les ports internes accessibles depuis Windows : passerelle loopback ajoutée.
- Périmètre de l'analyse statique : niveau 1 sur les helpers auth, configuration, CSRF, mail et sortie. Cela ne qualifie pas l'ensemble des pages historiques. Les versions de PHP et MariaDB sont ciblées ; les paquets Debian de Chromium peuvent évoluer (reproductibilité fonctionnelle, pas bit à bit).
- Les tests locaux ne prouvent ni le schéma effectivement déployé, ni les certificats publics, ni la livraison Internet, ni le comportement du service Google, ni la restauration des sauvegardes. Aucun feu vert de déploiement.
- Point intermédiaire : après correction de la passerelle, les deux ports répondent HTTP 200 depuis Windows. Le lint dans PHP 8.2.35 passe. La première analyse PHPStan a atteint la limite PHP de 128 Mio ; le lanceur réserve désormais 512 Mio à cet outil, sans modifier la configuration PHP de l'application.
- Point suivant : PHPStan et les suites 89/21/60 passent sous PHP 8.2.35 ; pas de binaire CGI dans cette image Apache (les 7 contrôles CGI passent sur Windows). Chromium confirme sur HTTPS réel la rotation de session, les attributs du cookie, la lecture persistante de notification et l'impression PDF sans révéler la réservation au propriétaire.
- Contrôles supplémentaires réussis : trois modes de partage, réservation simultanée par deux lecteurs (un succès, un conflit, gagnant relu), isolation des lectures, verrou et rollback InnoDB. Le parcours de récupération complet valide le courriel capturé, l'usage unique et le rejet de l'ancienne session. Le contrôle administrateur a rencontré un clic intercepté dans le petit viewport Chromium ; le test utilise maintenant une fenêtre de bureau explicite.
- Dernière exécution : le modérateur accède à l'édition de l'idée mais pas au panneau admin. L'achat d'une idée réservée entraîne un message au seul réservataire ; la notification administrative ciblée arrive au destinataire avec copie cachée au webmaster fictif. Vérifications sur messages réellement capturés, sans recopier de jeton. L'assertion de destinataire sélectionne explicitement un compte à la place de l'option « tous » présélectionnée.

## Points restant ouverts

- Le navigateur vérifie le déclenchement de l'impression, la production d'un PDF et la confidentialité du contenu ; pas la qualité typographique de toutes les pages papier ni la compatibilité Safari/Firefox/mobile.
- Aucun test de charge prolongée, ni preuve d'absence de toute course ; les vérifications couvrent les conflits et transactions décrits ci-dessus. La colonne historique d'adresse IP fait 15 caractères : le test IPv4 local ne démontre pas la compatibilité IPv6.
- Initialisation à blanc rejouée sur plusieurs volumes jetables et redémarrage avec volumes conservés vérifié. La commande destructive `reset` n'a pas été appliquée au projet de développement final. Le schéma de référence n'est pas une lecture récente du serveur.
- Phase 3 : lancer `test` avant et après chaque extraction, en commençant par une lecture (par exemple les listes accessibles). Garder identiques les droits, la forme des résultats et les cas historiques ; élargir PHPStan et les assertions au code extrait.
