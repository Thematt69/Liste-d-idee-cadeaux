# Configuration privée et bascule R8

Préparé le 5 novembre 2026. Le plan validé autorise le correctif local et les tests fictifs ; aucune installation LWS ni rotation réelle n’a été effectuée.

## Contrat applicatif

`LIC_CONFIG_FILE` contient le chemin du JSON privé. Le fichier doit exister hors du dépôt applicatif et du document root effectif ; les chemins résolus sont contrôlés, y compris les liens symboliques. `config/application.example.json` contient uniquement des valeurs fictives et ne constitue pas une configuration utilisable en production.

- `database` : `host`, `port` entier, `name`, `user`, `password`. Le PDO partagé utilise `utf8mb4` et la connexion `utf8mb4_unicode_ci`, avec exceptions SQL. Aucun second PDO n’est créé dans les pages.
- `recaptcha` : `site_key` et `secret_key`. Le secret n’est jamais rendu ; la clé publique est échappée dans le formulaire. La vérification reste effectuée auprès de Google dans le parcours réel.
- `mail.transport` : `native` en hébergement si validé ; `capture` dans les tests. La capture exige `mail.capture_directory`, existant et accessible en écriture hors application/document root. Aucun repli vers le courrier réel en cas d’erreur.
- `observability` : répertoire de diagnostic privé optionnel et intégration Sentry désactivée par défaut ; voir [T17](observabilite.md). Aucun DSN réel n’est présent dans l’exemple ni dans la configuration de test.

Une configuration absente/invalide ou une connexion indisponible produit un HTTP 503 générique, sans exception technique publique. La déconnexion reste indépendante de SQL. Ne pas déployer le nouveau bootstrap seul sans installer et vérifier la configuration privée et l’autoload.

## Bascule à faire valider sur LWS

1. Confirmer espace privé hors document root, chemin, droits de lecture de PHP et mécanisme serveur permettant de fournir `LIC_CONFIG_FILE`. La possibilité d’injecter cette variable n’est pas encore établie.
2. Vérifier T0 : sauvegardes restaurables, version déployée et artefact précédent cohérent. Préparer une préproduction isolée et son courrier capturé.
3. Inventorier les accès SQL et reCAPTCHA exposés. Pendant la revue du 5 novembre, une recherche a aussi affiché une ligne contenant le secret d’intégration de la récupération ; aucune valeur n’est consignée ici. Les suppressions locales n’effacent ni cette exposition ni l’historique Git.
4. Avec le responsable, préparer les nouveaux accès minimaux, le fichier privé et les restrictions de droits. Ne pas transférer les valeurs par un commit, une issue ou un journal CI. Pour les accès ne permettant pas une période de coexistence, fixer explicitement la fenêtre de bascule.
5. Tester configuration, authentification historique, récupération, courrier et échec contrôlé en préproduction. Basculer le code/configuration comme un ensemble, puis révoquer les anciens accès selon l’ordre validé.
6. En cas d’échec, conserver la protection des secrets : rétablir un artefact compatible avec la configuration privée ou suspendre le service. Ne pas réintroduire les secrets dans le code pour rétablir l’ancienne version. Aucune restauration de données automatique.

Ne pas réécrire l’historique Git sans décision distincte. La rotation FTP et la vérification FTPS/certificat relèvent également de T8 et exigent leur autorisation propre.

## Preuves locales et limites

Les tests vérifient chargement externe, refus du document root, JSON invalide, paramètres SQL malformés, transport inconnu, capture et absence de copie cachée sur le courrier sensible. Des scénarios utilisent le vrai PDO/MariaDB et le vrai transport de capture sur données fictives. L’intégration Google réelle, les droits de fichiers LWS, l’acheminement du courrier natif et la rotation restent ouverts.
