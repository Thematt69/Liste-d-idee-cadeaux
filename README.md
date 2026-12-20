# Liste d'idee cadeaux

[Environnement local de phase 2 : installation, démarrage, comptes fictifs, tests et résultats](docs/security/environnement-phase-2.md).

**Phase 3 terminée localement :** Composer génère l'autoload PSR-4 dans `build/phase3-vendor/`. Les routes et composants historiques restent en place, avec leurs responsabilités documentées. La phase 4 UI/UX peut être préparée localement ; T13 et T14 restent ouverts pour la livraison et la validation sur cible. Le workflow actuel ne construit pas l'autoload : ne pas publier cet état. Voir l'[architecture](docs/architecture/architecture-cible.md) et le [bilan](docs/architecture/historique.md#sous-phase-36).

## Sécurité et Mises à jour

**18 décembre 2026 — stabilisation locale de `develop`.** Voir le [bilan, les tests et les prérequis](docs/security/verification-phase-1-2026-12-18.md). Pas de mise en production validée. Les sessions antérieures au nouveau contrôle nécessiteront une reconnexion.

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
- Le lot 4 définit les durées et un CLI de maintenance en simulation par défaut. Voir la [décision de conservation](docs/security/conservation-donnees.md) et le [mode opératoire](docs/security/remediation-lot-4.md) ; aucune activation sur cible n'est attestée.
- HTTPS est requis pour toutes les connexions

### Notes pour les développeurs

- **Configuration privée :** `LIC_CONFIG_FILE` désigne un JSON hors dépôt et racine Web (SQL, reCAPTCHA, courrier). En son absence, le bootstrap refuse la requête. La table de [récupération](tools/migrations/001_password_reset_tokens.sql) est aussi requise lors des changements d’adresse ou de mot de passe. Ne pas déployer le code seul.
- **CSRF :** jeton de session vérifié pour les POST, champs de formulaires et en-tête AJAX ; déconnexion par formulaire POST avec contrôle du jeton, destruction de session et expiration du cookie
- **Tests isolés :** `python -B tools/tests/security_regressions.py`, `python -B tools/tests/reset_regressions.py` et `python -B tools/tests/web_regressions.py`. PHP CLI, PHP-CGI facultatif ; aucun moteur SQL, appel Google ou courriel réel.
- **Exécution locale :** voir [AGENTS.md](AGENTS.md) et la [politique opérationnelle](docs/security/politique-agents.md) ; isoler SQL et mail avant d'exécuter l'application
