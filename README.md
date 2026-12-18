# Liste d'idee cadeaux

## Sécurité et Mises à jour

Le [suivi de remédiation P0](docs/security/plan-remediation.md) distingue les correctifs présents dans le dépôt, les tests restant à exécuter et les opérations d'hébergement. Les mécanismes décrits ci-dessous ne constituent pas une validation de la version déployée ni une garantie de couverture de tous les parcours.

### Version des composants

- **Bootstrap:** v5.3.8
- **jQuery:** v3.7.1

### Améliorations de sécurité implémentées

#### Configuration des sessions

- Cookies sécurisés avec `httponly`, `secure`, et `SameSite=Strict`
- Mode strict pour les sessions
- Régénération des IDs de session lors du changement de mot de passe
- Vérification du compte actif et rechargement du rôle avant les actions via le bootstrap partagé ; régénération de session après connexion et inscription

#### En-têtes de sécurité HTTP (.htaccess)

- `X-Frame-Options: SAMEORIGIN` - Protection contre le clickjacking
- `X-Content-Type-Options: nosniff` - Prévention du MIME-sniffing
- `Strict-Transport-Security` - Demande au navigateur de privilégier HTTPS
- `Referrer-Policy: strict-origin-when-cross-origin` - Contrôle des informations de référence
- `Permissions-Policy` - Restriction des API sensibles

#### Protection contre les attaques

- **Sorties HTML :** helper `safe_output()` avec échappement des guillemets et prise en charge des entités historiques ; couverture à vérifier par contexte
- **IP Spoofing:** Priorisation de `REMOTE_ADDR` dans la fonction `getIp()`
- **Tokens de réinitialisation:** Utilisation de `random_bytes()` au lieu de `md5(rand())`
- **Validation des entrées :** contrôles GET/POST par parcours ; validation HTTP(S) des liens d'idées
- **Résultats SQL :** vérifier chaque résultat de `fetch()` avant utilisation ; la présence de contrôles dans certains parcours ne prouve pas leur couverture globale

### Bonnes pratiques

- Les mots de passe sont hashés avec `password_hash()` (bcrypt par défaut)
- Les requêtes SQL utilisent des requêtes préparées (protection contre les injections SQL)
- Les suppressions sont "soft" (champ `deleted_to`)
- Les données et historiques sont conservés sans purge automatique ou manuelle ; voir la [décision de conservation](docs/security/conservation-donnees.md)
- HTTPS est requis pour toutes les connexions

### Notes pour les développeurs

L'[outillage T13](docs/security/outillage-t13.md) introduit Composer, PHPUnit, PHPStan et le style progressif. Après installation des dépendances et extensions nécessaires, `composer check` exécute les contrôles sans base réelle. La déconnexion utilise désormais l'autoload PSR-4 ; publier un artefact complet avec son `vendor/` de production, selon les prérequis T8.

- **Configuration privée :** fournir `LIC_CONFIG_FILE` vers un JSON hors application et document root ; exemple fictif dans `config/application.example.json`. Sans configuration valide, les pages utilisant SQL répondent 503. Les anciens secrets de l’historique nécessitent encore une rotation coordonnée. Voir la [procédure de configuration](docs/security/configuration-privee.md).
- **CSRF :** jeton de session vérifié pour les POST, champs de formulaires et en-tête AJAX ; déconnexion par formulaire POST avec contrôle du jeton, destruction de session et expiration du cookie
- **Tests locaux :** voir [AGENTS.md](AGENTS.md) et la [politique opérationnelle](docs/security/politique-agents.md) ; isoler SQL et mail avant d'exécuter l'application
- **Base et HTTPS de test :** [commandes reproductibles](docs/security/environnement-local.md) pour PHP 8.2.35, MariaDB 10.11.19, données fictives et courrier capturé. Les vérifications distantes restent indépendantes.
- **Diagnostic :** journal privé et rapport CLI ; adaptateur Sentry préparé et désactivé par défaut, sans données de requête ni message d’exception brut. Voir [T17](docs/security/observabilite.md) avant toute activation.
