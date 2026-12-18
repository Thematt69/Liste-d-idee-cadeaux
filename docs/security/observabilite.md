# T17 — Diagnostic privé, puis Sentry

Décision du 5 novembre 2026 : distinguer le signalement d’une idée des erreurs techniques ; socle local privé puis Sentry. Le SDK officiel 4.35.0 et l’adaptateur sont préparés, désactivés par défaut et testés avec transport fictif. L’utilisateur dispose d’un projet hébergé, dont la région reste à confirmer. Aucun service externe ni DSN réel n’est activé ici.

## Socle local

`observability.log_directory` du JSON privé désigne un dossier existant, accessible en écriture hors application/document root. Les événements JSON Lines sont écrits dans `events.jsonl`, sous verrou ; permissions 0600 demandées lorsque la plateforme les applique. Les ACL et la confidentialité effectives doivent être vérifiées sur LWS. En l’absence de ce paramètre optionnel, seuls les événements filtrés sont envoyés au journal PHP ; son emplacement doit également être validé avant hébergement.

L’application rapporte les erreurs du bootstrap et des parcours corrigés (profil, listes, création d’idée et récupération). Les exceptions non interceptées passent par un gestionnaire commun : réponse 503 générique, sans affichage de trace, et identifiant opaque dans `X-Error-Id`. Une panne du diagnostic ne doit pas provoquer de faux succès ni modifier une opération déjà engagée. Les avertissements PHP natifs restent un flux serveur distinct ; leur transmission brute vers un prestataire n’est pas autorisée par cette préparation.

La liste des champs est fermée : identifiant, date UTC, niveau, code de parcours, classe d’exception normalisée, fichier relatif au code, ligne et empreinte de regroupement. Jamais de message brut d’exception, requête SQL/paramètres, corps GET/POST, URL de récupération, cookies, session, e-mail, identité, configuration ou arguments de trace. Les classes anonymes et chemins extérieurs ne divulguent pas leur emplacement privé.

Rapport CLI en lecture seule, sans SQL ni mail :

```powershell
$env:LIC_CONFIG_FILE = 'F:\matth1371558-db-test\application.local.json'
php tools/ci/error-report.php
```

Le rapport affiche les comptes par code et les lignes invalides, sans recopier les événements. Le répertoire local `F:\matth1371558-db-test\logs` est configuré hors dépôt. Aucun nettoyage de logs par âge/nombre n’a été ajouté ; leur finalité, accès et conservation doivent être arrêtés avant exploitation distante, séparément de la politique des archives métier.

Le fichier privé est borné à 5 Mio par défaut : à saturation, aucun événement existant n’est tronqué ou supprimé ; seul un avis avec identifiant est émis dans le journal PHP. Il faut alors traiter l’état du stockage selon une procédure validée. Ce plafond ne remplace pas la politique de conservation ni la gestion des journaux PHP de l’hébergement.

## Intégration Sentry suivante

Avant activation : confirmer projet, hébergement/région, responsables d’accès, conservation, disponibilité du transport HTTPS sur LWS et consentement au flux précis d’événements techniques. Le DSN et les accès éventuels restent dans la configuration privée ; ne pas les placer dans un JavaScript public ou une issue.

Utiliser une configuration PHP explicite sans PII par défaut, puis un filtrage par liste de champs avant tout envoi. Ce réglage seul ne remplace pas le filtrage : l’adaptateur ne doit pas transmettre directement le `Throwable`, ses messages ou les données automatiques de requête. Les options `send_default_pii` et `before_send` existent dans le [SDK PHP officiel](https://github.com/getsentry/sentry-php/blob/master/src/Options.php). La [documentation d’activation](https://docs.sentry.io/platforms/php/configuration/options/) reste à consulter avec la version verrouillée lors de cet incrément.

Le SDK `sentry/sentry` 4.35.0 et ses dépendances sont verrouillés pour PHP 8.2.35. Le constructeur installe désormais les paquets de production dans un projet temporaire propre, hors réseau, depuis un cache préchargé ; aucun `vendor/` de développement n’est recopié. Un cache vide doit provoquer un refus sans produire d’artefact. cURL est requis, et sa présence doit être confirmée sur LWS avant publication.

`observability.sentry` est optionnel et retourne `enabled: false` par défaut, y compris si `SENTRY_DSN` existe dans l’environnement. L’exemple garde uniquement ce booléen à `false`. Après validation de la région, du projet et de l’autorisation d’envoi, le responsable peut préparer dans le fichier privé `enabled: true`, `dsn` et `environment` (`local`, `staging` ou `production`). Seuls des DSN HTTPS du service Sentry hébergé, sans mot de passe/query/fragment et sur port 443, sont acceptés. Aucun de ces paramètres réels n’a été renseigné pendant ce travail.

L’adaptateur construit un événement depuis les métadonnées filtrées, sans appel à `captureException()`. Il reconstruit l’événement dans `before_send` après les enrichissements du SDK : ni requête, utilisateur, contexte, pièces jointes, breadcrumbs, pile brute ou nom d’hôte réel ne sont conservés. Intégrations automatiques, traces, profils, logs SDK et rapports clients sont désactivés. Les timeouts préparés sont 0,5 seconde à la connexion et 1 seconde au total, avec vérification TLS ; une panne garde le journal privé et une référence générique.

Le premier périmètre reste erreurs/regroupement/corrélation, sans relecture de session, profilage, suivi utilisateur, traces HTTP complètes ni Push. Tester panne réseau, timeout et désactivation : le service métier et le journal privé doivent rester utilisables. Une recette externe n’est exécutée qu’avec événement fictif et autorisation de la destination ; aucune donnée réelle ne sert de test.

## Validation locale

Tests unitaires : message contenant de faux secrets absent du journal, champs autorisés uniquement, regroupement stable, références distinctes, classe anonyme et code invalide neutralisés, panne d’écriture sans fuite ni propagation. La suite HTTPS teste une exception fictive sous le vrai bootstrap : réponse générique, identifiant corrélé et absence de message, cookie ou jeton dans le fichier privé. Ces tests ne valident pas la configuration future de Sentry.
