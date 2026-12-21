# Lot 3 — confidentialité A08 et étude A04

20 décembre 2026. Lots 1/2 préservés, aucune opération de production, commit,
push, modification du workflow ou déploiement. Aucune purge ajoutée.

## A08 — décision et parcours

- Suppression de `coOwnerCandidates` et de son appel, pas simplement masquage
  CSS : le formulaire duo n'interroge plus l'annuaire. Pas de select/datalist,
  API d'autocomplétion, suggestion ou recherche partielle.
- Le champ historique `Co-propriétaire` reçoit désormais une **adresse email**,
  jamais un ID choisi dans un annuaire. Les POST anciens/forgés contenant un
  nombre sont refusés ; les droits déjà stockés ne sont pas migrés ni altérés.
- Le service résout l'adresse par la requête préparée exacte existante (`IN`
  de deux valeurs liées : brute et encodage historique), avec filtre actif,
  limite à deux résultats et verrou dans la transaction de création. Pas de
  LIKE. La collation et la compatibilité des adresses historiques sont conservées.
  Une ambiguïté brute/encodée est refusée, jamais résolue arbitrairement.
- Absence, suppression, compte propre ou ambiguïté : même erreur de champ,
  aucune liste/droit orphelin et conservation des saisies. Succès : création
  duo normale avec les bons propriétaires et attributions administratives
  historiques sans écraser un propriétaire.
- Partage limité : même confirmation et même statut pour compte absent,
  supprimé, déjà autorisé ou nouvellement ajouté. Les vérifications propriétaire,
  liste/POST, visibilité, CSRF, transactions, verrous et interdiction de retrait
  des propriétaires sont préservées. Retrait/changement d'un droit existant ne
  demandent pas de recherche email et ne consomment pas le quota de recherche.
- Tableau des droits : **prénom/nom et numéro du droit** pour distinguer les
  homonymes, plus d'email dans requête de lecture, HTML, labels, confirmations
  ou attributs d'action. Les relations restent visibles au propriétaire dans
  ce contexte autorisé, pas comme un annuaire global.
- Administration : annuaire de destinataires conservé uniquement dans la route
  administrative ; session/rôle actif et verrou administrateur réévalués selon
  les contrôles existants. Un admin global n'obtient pas d'accès à une liste privée.
- Inscription : erreur de création moins explicite sur l'existence de l'adresse,
  avec limitation des demandes valides avant consultation d'un compte.

Les champs gardent labels, aide reliée, erreur/focus et styles Éclat essentiel.
Les erreurs syntaxiques conservent leur précision : elles ne révèlent pas
l'existence d'un compte. Les secrets ne sont pas réaffichés.

## Quotas et limites résiduelles

Réutilisation du compteur SQL atomique du lot 1 : **5 tentatives de recherche
par compte et par source réseau en 15 minutes**, cumulées duo/partage, même
si la cible est invalide/absente. Les deux budgets sont consommés avant toute
résolution ; changer de session/IP ne remet pas à zéro le budget du compte.
L'IP provient de REMOTE_ADDR, pas des en-têtes proxy du client ; IPv4 mappée et
IPv6 /64 sont normalisées comme au lot 1. Inscription : 5 demandes valides par
source/15 minutes. Refus : 429, Retry-After 900 et formulaire récupérable.
Les quotas login/recovery et leurs compteurs existants restent inchangés.

Aucun email recherché ni historique de recherches n'est ajouté au stockage.
Les nouveaux compteurs identifient un compte ou une source réseau : ce ne sont
pas des données anonymes. Comme auparavant, l'expiration recycle un compteur à
la prochaine demande, sans supprimer les lignes dormantes. Voir l'[étude A04](politique-conservation-proposition.md).

**Limitation, pas preuve d'impossibilité d'énumération :** créer un véritable
duo ou constater un accès dans sa propre liste prouve un résultat relationnel.
Le propriétaire connaît déjà l'adresse qu'il saisit ; un accusé générique ne
peut cacher l'effet métier tout en laissant gérer les droits. Les réponses et
timings ne sont pas garantis indistinguables. Attaques distribuées, comptes
multiples, IP partagées/NAT, collations historiques, messages de collision lors
d'une modification d'email de son propre profil restent des limites. L'absence
de vérification de possession de l'adresse à l'inscription n'est pas corrigée
par ce lot ; aucun dispositif d'invitations/confirmation supplémentaire n'est
introduit implicitement. Les groupes et la révision du privilège administratif
par défaut des listes partagées restent hors périmètre.

## Migration et retour arrière

La [migration 004](../../tools/migrations/004_privacy_limits.sql) étend seulement
l'enum des finalités de `lic_auth_limit`. L'appliquer après 001/002/003 et avant
activation du code sur une cible séparément autorisée. Vérifier version/mode
strict, moteur, schéma et sauvegarde/restauration selon la procédure existante.
DDL avec commit implicite : vérifier le schéma après interruption, ne pas
relancer aveuglément. Aucun SQL n'a été exécuté sur une base réelle.

Le test MariaDB copie un schéma de quota historique peuplé et vérifie que
l'extension préserve la valeur existante. Pas de modification des relations
compte/liste/idée ni transformation des adresses stockées. Le banc neuf charge
004 au démarrage ; les volumes persistants ne sont pas migrés par cette tâche.

Retour technique : conserver l'enum élargi et les lignes, sans DELETE ni
réduction d'enum. L'ancien code peut utiliser login/recovery mais réexposerait
l'annuaire et ses emails : préférer un correctif ciblé ou suspendre le parcours
duo plutôt que restaurer cette exposition. La syntaxe du champ duo est un
changement intentionnel du formulaire, pas une migration des relations.

## A04 — livrable et statut

La [proposition de conservation](politique-conservation-proposition.md) inventorie
comptes, listes, idées, réservations, permissions, connexions, jetons, quotas,
notifications, outbox, clés admin, courriels externes, journaux, sauvegardes,
sessions et traitements transitoires. Pour chacun : finalité/champs, état
actuel, durée proposée motivée, déclencheur, sort final, dépendances/risques et
arbitrages humains. Sources officielles CNIL/RGPD consultées et liées.

**Étude réalisée ; A04 reste ouvert pour validation humaine**, cohérence des
engagements publics et éventuelle implémentation future. Aucune modification
des mentions légales ni de la décision actuelle de conservation. T13/T14 et
les autres anomalies ne sont pas clos ; le NO GO de publication demeure.

## Validation

Tests ciblés : contrôleurs de sécurité/Web et CGI sur hôte ; MariaDB pour
recherche exacte, joker littéral, comptes absent/supprimé/propre, rollback,
droits, feedback uniforme, 12 processus concurrents, rotation IP et migration.
La suite Docker complète et l'artefact final sont consignés ci-dessous après
leur exécution. La recette humaine et la qualification de cible restent distinctes.


### Résultats finaux

Le 20 décembre 2026, projet `lic-phase2-test-lot3-verified-1797804292663`,
suite complète **sortie 0** :

| Contrôle | Résultat et portée |
| --- | --- |
| Syntaxe/PHPStan | Lint de tous les PHP du banc, PHPStan niveau 1 sans erreur ; relecture du diff et git diff --check sans erreur |
| Tests historiques | 91 scénarios sécurité, 21 récupération, 118 Web réussis ; suites partiellement recouvrantes, pas un taux de couverture |
| CGI | 7 requêtes sur hôte réussies ; php-cgi absent du conteneur, explicitement ignoré dans Docker |
| Lots précédents | MariaDB lot 1 (migration peuplée, identité/quota et 12 workers), lots 2 (Unicode, idempotence, concurrence, refus/reprise/ambiguïté transport), repositories/services : OK |
| MariaDB lot 3 | Adresse exacte, rejet partiel/joker, absent/supprimé/propre sans création orpheline, feedback uniforme, droits/propriétaires, absence d'email dans modèle de droits : OK |
| Anti-abus | 12 processus avec adresses distinctes, exactement 5 admissions par compte ; rotation IP sans remise à zéro ; budget réseau et inscription ; extension d'enum préservant un compteur historique : OK |
| HTTPS/Chromium | Aucun annuaire/email tiers dans duo, champ email sans suggestions ; partage, nom+ID dans droits/confirmations, erreurs/saisies/focus, duo et suppression : OK |
| HTTP quota partage | 429 + Retry-After 900, formulaire présent, en-tête X-Forwarded-For sans effet : OK |
| Régression UI/confidentialité | Rôles, responsive, contrastes ciblés, clavier, CAPTCHA/Mailpit, courriels sans copie de réservation et Bcc admin, concurrence réservation, PDF A4 confidentiels : OK |
| Catalogue | 72 identifiants uniques conservés, JSON valide ; recette humaine toujours non exécutée |
| Artefact | Cible artifact reconstruite après le passage complet, Composer/autoload généré ; 99 fichiers sources identiques octet par octet ; migration 004 et suppression de l'annuaire vérifiées |
| Volumes | Projets jetables de ce lot retirés ; trois volumes lic-phase2-dev et volume préexistant de l'autre projet MariaDB conservés |

Artefact local : `build/remediation-lot3-artifact/`. Composer a indiqué que
sa liste de filtrage distante était inaccessible en mode réseau désactivé :
installation/autoload réussis, aucune preuve d'audit de dépendances déduite.
Aucun PHP applicatif n'a été changé après ce passage complet.

Les essais ciblés ont nécessité la mise à jour des contrats des PDO factices
et ont révélé un ancien texte de champ d'inscription encore explicite sur
l'existence d'une adresse. Il a été remplacé et testé avant le passage final ;
les premiers essais ne sont pas comptés comme validations.

**A08 : correction locale validée**, activation soumise à migration 004 et
qualification de cible séparément autorisées, avec les limites résiduelles
ci-dessus. **A04 : étude livrée, arbitrage toujours ouvert** ; conservation
actuelle et mentions légales inchangées. Aucun mécanisme de purge ajouté.
