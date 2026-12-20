# Lot 1 — A02, A03, A07, A13 — 20 décembre 2026

## Dépendances et décisions

Le constat initial reste dans [l’audit](../audit-global-v2.md), sans réécriture de
ses preuves historiques. Ce lot ne qualifie pas la production et ne l’autorise pas.

1. A13 précède la généralisation de A02 : distinguer le format d’entrée du hash
   évite de considérer une variante HTML comme un nouveau secret légitime.
2. A02 s’applique à l’inscription, au changement de profil et à la récupération,
   dans les validations HTTP **et** les services. Minimum : 15 points de code
   Unicode, UTF-8 valide, maximum 72 octets (limite bcrypt), sans NUL. Pas de
   trim, normalisation Unicode, encodage HTML ni règle arbitraire de composition.
   Espaces, accents, emoji et entités littérales restent exacts. L’aide explique
   caractères et octets. Les anciens secrets faibles restent utilisables.
3. A03 est un préalable SQL aux transactions d’inscription/connexion IPv6.
   On élargit `adresse_ip_v4` à 45 caractères, sans renommer la colonne ni
   transformer l’historique, y compris « Introuvable ». Le nom historique est
   volontairement conservé pour les lecteurs existants.
4. A07 limite les requêtes **avant** vérification du secret, lookup de compte ou
   appel CAPTCHA. Il complète A02 sans imposer sa politique aux anciens comptes.

## Formats et migration des secrets

[Migration 002](../../tools/migrations/002_identity_security.sql) : ajout de
`password_format`, défaut `legacy-unknown`. Aucune déduction depuis un hash ni
conversion de masse. Les nouveaux comptes et tous les changements explicites
écrivent atomiquement `raw-v1` avec le hash. Ce format n’accepte que l’entrée
brute exacte, y compris la limite de 72 octets lors de sa vérification.

Pour `legacy-unknown`, conserver brut puis `htmlentities` avec options explicites
PHP 8 (UTF-8, ENT_QUOTES, ENT_SUBSTITUTE, ENT_HTML401). **Ne plus rehasher au
premier succès** : même un succès brut ne permet pas de déduire le secret initial.
L’ambiguïté intrinsèque des anciens comptes, y compris ceux créés avant ce lot
avec le code récent, ne peut être éliminée sans provenance fiable ou choix
explicite du titulaire. Le changement de mot de passe / lien de récupération
fait cette transition sûre ; pas de déconnexion massive, pas de réinitialisation
forcée ni de secret communiqué. Le profil utilise le même vérificateur.
La session reste liée au hash ; le verrou revalide hash **et** format.

## Limitation et absence de verrouillage de compte

`lic_auth_limit` contient un compteur mutable par finalité et source, indexé par
clé primaire. Fenêtre de 15 minutes depuis la première admission : 30 requêtes
de connexion, 5 demandes de récupération. Toute requête est comptée, succès
compris ; pas de remise à zéro exploitable après succès, pas de prolongation de
la fenêtre sur refus. UPSERT et lecture sous verrou dans une même transaction :
les admissions concurrentes ne dépassent pas le quota. Saturation du compteur
pour éviter un débordement. En panne SQL : refus générique 503, pas de contournement.

Seul REMOTE_ADDR compte, jamais X-Forwarded-For fourni par le client. IPv4 et
IPv4 mappée partagent une source ; IPv6 est regroupée en /64. Adresse absente ou
invalide : source commune de repli, pas une clé arbitraire. Réponse 429 et
Retry-After 900 (borne supérieure). Les messages ne dépendent pas du compte.
Un changement de cookie/session ne réinitialise pas le compteur persistant.

Aucun échec n’incrémente un verrou de compte : une autre source reste utilisable.
Un NAT partagé peut atteindre son quota ; le rétablissement est automatique à
l’échéance. Le CAPTCHA reste requis en récupération. Sous verrou du compte,
une nouvelle émission est supprimée si un lien a été émis depuis moins d’une
minute, réponse générique identique ; les liens existants restent valides jusqu’à
expiration/consommation. Cela borne aussi les courriels depuis plusieurs sources,
sans bloquer la connexion ou invalider le lien envoyé au titulaire.

Les quotas ne sont pas un système anti-DDoS ni une protection absolue contre
des sources distribuées ; la supervision et le dimensionnement de cible restent
opérationnels. Pas de nouvelle journalisation d’emails, mots de passe ou jetons.
La table est un état technique, sans purge automatique ; aucune purge métier
ou d’historique n’est introduite. Sa capacité doit être suivie sur cible.

## Application SQL et retour arrière

Exécution réelle **non autorisée et non effectuée**. Avant intervention séparée :
inventorier schéma/version/moteurs, absence de colonnes homonymes, index et
volumétrie, sauvegarde vérifiée et fenêtre de maintenance. Appliquer 001 si
nécessaire puis 002 **une seule fois**, avant activation du nouvel artefact.
Le banc applique 002 à chaque base neuve ; les volumes existants ne sont pas
migrés automatiquement par Compose. Ne pas utiliser `reset` pour les migrer.

MariaDB DDL a des commits implicites : l’ensemble n’est pas une transaction.
Après chaque instruction contrôler le schéma ; sur échec partiel ne pas rejouer
aveuglément le fichier. Achever les seules instructions manquantes après revue.
Contrôler conservation des comptes/hashes/historiques, longueur IP 45, InnoDB et
index primaire des compteurs. Vérifier les accès HTTP internes et PHP/extensions
sur la cible, séparément des résultats locaux.

Retour arrière **non destructif recommandé** : conserver les ajouts SQL et les
marqueurs, mettre l’authentification en maintenance et corriger/revenir à un
artefact qui respecte `raw-v1`. Ne pas revenir à l’ancien fallback universel :
il réintroduirait A13 sur les nouveaux secrets. Ne pas remettre les marqueurs à
`legacy-unknown`, ne pas recalculer les hashes, ne pas rétrécir à VARCHAR(15)
(les IPv6 seraient perdues), ne pas supprimer la table de compteurs. Le schéma
élargi reste compatible en lecture. Une restauration de sauvegarde ou un retrait
physique de colonnes est une autre opération, destructive, qui exige une
autorisation et la prise en compte des écritures intervenues depuis.

## Vérification reproductible

- Suites ciblées : `security_regressions.py`, `reset_regressions.py`,
  `web_regressions.py` : fixtures, aucun SQL réel ni transport externe.
- [Tests MariaDB](../../tools/local/identity-security.php) : migration sur tables
  peuplées, conservation des hashes/IP, IPv6, formats brut/historique, profil,
  reset faible/refus/rejeu, cooldown sans révocation, expiration et douze
  processus concurrents (exactement cinq admissions récupération).
- [Tests HTTPS](../../tools/local/identity-http.py) : quotas connexion et
  récupération, 429/Retry-After et en-tête proxy non fiable.
- `tools/local/dev.py test` : projet Compose aléatoire, réseau interne,
  MariaDB 10.11.19, PHP 8.2.35, Mailpit, CAPTCHA factice, Chromium/PDF ; lint,
  PHPStan niveau 1, suites et intégrations existantes. Seuls ses volumes jetables
  sont nettoyés ; volumes persistants inchangés.
- Cible Docker `artifact` : Composer sans scripts/plugins/réseau lors de
  l’installation, comparaison des sources et vérification des nouvelles classes.
  Les migrations sont un livrable d’administration séparé, pas une route Web.

Les résultats finaux sont consignés ci-dessous après exécution. Aucun commit,
push, workflow modifié, SQL réel ou déploiement.

## Résultats finaux

Le 20 décembre 2026, projet jetable `lic-phase2-test-ff27ff48bfd3`, sortie 0 :

| Vérification | Résultat et portée |
| --- | --- |
| Lint PHP et PHPStan | Tous les fichiers du banc syntaxiquement valides ; niveau 1 sans erreur |
| Contrôleurs / récupération / Web | 91 / 21 / 118 scénarios réussis, suites partiellement recouvrantes |
| MariaDB lot 1 | Migration sur tables peuplées, secrets, IPv6, récupération, quotas et 12 processus : OK |
| Intégrations existantes | Transactions, repositories, mail, validation et services : OK |
| Navigateur | Chromium HTTPS, rôles, responsive, clavier, formulaires, récupération Mailpit, concurrence réservation, PDF A4 confidentiels : OK |
| Quotas HTTP | Connexion et récupération : refus 429 et Retry-After ; en-tête proxy sans effet : OK |
| CGI | 7 requêtes réussies sur hôte ; php-cgi absent de l’image Docker, explicitement ignoré dans celle-ci |
| Artefact | Construction cible `artifact` réussie, Composer/autoload et classes de sécurité vérifiés ; 92 fichiers applicatifs présents identiques octet par octet aux sources |
| Diff | `git diff --check` sans erreur |

Artefact exporté localement dans `build/remediation-lot1-artifact/`. L’installation
Composer a signalé que sa liste de filtrage distante ne pouvait être téléchargée
avec réseau désactivé ; installation/autoload réussis, pas une preuve d’audit
de vulnérabilités des dépendances.

Les premiers passages ont révélé des erreurs de quoting SQL, des fins de ligne
shell et une fixture Unicode à corriger ; ils ne sont pas comptés comme des
validations. Le passage final couvre leurs corrections. Les volumes des projets
de test ont été supprimés par le lanceur ; aucun volume persistant n’a été visé.
Le test de validation a ensuite été rejoué après nettoyage de ses seules fins
de ligne ; aucune modification applicative après le passage complet.

**Statut des anomalies :** A02 corrigée localement ; A03 corrigée localement sous
réserve de migration de cible ; A07 corrigée localement avec les limites réseau
décrites ; A13 corrigée pour tous les nouveaux secrets et changements explicites,
compatibilité historique ambiguë isolée et documentée jusqu’au choix du titulaire.
La recette humaine reste non exécutée, les autres anomalies et T13/T14 ne sont
pas clos. Le NO GO de publication demeure.
