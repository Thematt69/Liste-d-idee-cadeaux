# Lot 4 — A04 : conservation, effacement et reprise

## Migration et dépendances

[005](../../tools/migrations/005_retention.sql) s'applique après 001–004. Elle
ajoute des colonnes nullables, des index et trois déclencheurs. Elle ne modifie
ni les lignes historiques ni leur collation, ni les durées des jetons/quotas.
Vérifier sur copie autorisée : moteur InnoDB, inventaire réel des FK et
déclencheurs (y compris les ajouts hors dépôt), accès DDL/TRIGGER, taille des
tables et fuseaux. Les marques de suppression des listes et idées sont
écrites par PHP : régler le même fuseau PHP en Web et en CLI. Connexions,
notifications et file utilisent le fuseau d'écriture SQL ; jetons et quotas,
l'heure UTC. Ne pas changer de convention de fuseau sans vérifier les dates
existantes. L'enregistrement
d'une authentification et les requêtes authentifiées (écriture au plus
horaire) alimentent la dernière activité observée ; pas de déduction depuis
la date d'inscription ou un ancien historique.

- Les FK de l'autorisation et de l'idée pointent vers la liste. Une liste
  supprimée n'est effacée qu'après ses idées et s'il ne reste aucun droit. Un
  droit historique inattendu déclenche une revue ; les idées encore actives
  du parent concerné restent en place. Une idée supprimée plus récemment que
  sa liste conserve ses 30 jours. Les contenus actifs ne sont pas nettoyés.
- Les permissions, connexions, notifications et réservations pointent vers le
  compte. Les jetons et clés admin n'ont pas de FK ; le quota de partage
  identifie le compte sous forme binaire. L'effacement retire ces liens, mais
  délie plutôt que supprime les témoins anti-doublons encore valides. Une
  réservation résolue ne laisse que l'horodatage, pas son ancien titulaire ;
  les anciens liens sur idées/listes supprimées disparaissent au nettoyage
  ou au traitement explicite du compte.
- Les nouveaux courriels sont reliés au destinataire par son ID, même après
  changement d'adresse ; les anciens ne peuvent être rapprochés que par une
  adresse connue. Les notifications et courriels dérivés n'ont historiquement
  pas d'identifiant d'idée ou de liste : leur durée propre s'applique, et les
  copies concernées par une demande individuelle nécessitent une revue. Ne
  jamais relier des lignes par un nom d'idée, un prénom ou une correspondance
  approximative. Les courriels, PDF et liens déjà diffusés ne sont pas rappelés
  par la suppression en base.

Les commits DDL sont implicites. En cas d'échec, inspecter colonnes, index et
déclencheurs avant de reprendre seulement les opérations manquantes. Pour
revenir en arrière, suspendre les tâches et laisser le schéma additif en
place. Ne pas rétablir l'ancienne route admin sans expiration serveur si des
clés ont déjà été retirées. Un retour de code ne restaure aucune donnée.

## Exécution CLI (non activée)

Avec l'artefact Composer et la configuration privée approuvée hors Web :

```sh
php /chemin/prive/tools/maintenance/retention.php
php /chemin/prive/tools/maintenance/retention.php --expirations
php /chemin/prive/tools/maintenance/retention.php --erase=ID
php /chemin/prive/tools/maintenance/retention.php --after-replay
```

Sans `--apply`, transaction en lecture seule et comptages, sans envoi de mail
ni écriture SQL. Avec `--apply`, transaction unique : une erreur annule le lot.
Le verrou SQL non bloquant est partagé par toutes les commandes du lot sur la
même base. Un refus de verrou ou une erreur a un code non nul ; une demande
d'effacement bloquée sort à 3. Logs : horodatage UTC, mode, compteurs, classe
d'erreur ; jamais de contenu, destinataire ou identifiant. Le journal de suivi
des droits est distinct et d'accès restreint. Examiner les volumes et les
durées sur copie : une transaction volumineuse n'est pas à lancer sous une
limite d'exécution incompatible. Les coupures doivent être alertées et le
résultat contrôlé après reconnexion, pas supposé.

La revue des comptes distingue activité datée arrivée à 36 mois et activité
inconnue. Même chose pour les lectures sans date : ne pas leur appliquer le
seuil qui concerne les notifications non lues. L'opérateur consulte les cas
dans un espace autorisé, pas dans les logs cron. Les tâches de courriel non
remises sont à revoir à 7 jours depuis leur création ; les `pending` devenues
anciennes ne sont plus éligibles aux reprises ordinaires. Pour `sending` ou
`uncertain`, rapprocher avec le transport et documenter le sort final ; ne
jamais les remettre mécaniquement en `pending`. `sent` atteste une remise au
transport, pas une livraison dans la boîte.

## Demandes et exceptions

1. Consigner réception, identité vérifiée de manière proportionnée, périmètre,
   échéance de réponse et résultat dans un registre privé. Limiter les pièces
   justificatives, appliquer les modalités de la
   [proposition](politique-conservation-proposition.md#2-cadre-officiel-et-méthode)
   et traiter les exceptions motivées (incident, litige, données de tiers).
2. Examiner les copropriétés et décider avec les titulaires d'un transfert ou
   de la fermeture des listes d'un propriétaire unique. Le CLI refuse
   l'effacement tant que la liste n'a pas d'autre propriétaire actif, ou
   si le compte est le dernier administrateur actif sans relais. Il préserve
   les listes, idées et droits des autres ; il ne rend visible à aucun
   propriétaire l'identité ni les coordonnées d'un réservataire.
3. Vérifier les textes libres et copies (anciennes adresses connues,
   notifications à autrui, files ambiguës, SMTP, webmaster, PDF, journaux,
   exports). Rapprocher les transports en cours et traiter les copies
   contrôlées conformément à la décision humaine. Pour un gel motivé, isoler
   d'abord la preuve dans un espace restreint avec réexamen daté ou suspendre
   le nettoyage concerné ; aucune table n'est un archivage probatoire.
4. Simuler puis, sur autorisation distincte, traiter l'ID vérifié pendant
   une fenêtre sans écritures Web ni processus de courriel. L'effacement
   retire l'identité exploitable et les liens recensés, dont les réservations
   sans notifier les propriétaires. Il peut être rejoué sans effet si le
   compte est absent. Vérifier les données restantes et communiquer le
   résultat et les limites au demandeur par un canal confidentiel.

## Restauration : ne pas remettre une copie ancienne en service

Avant le premier nettoyage réel, mettre en place une sauvegarde cohérente
avec son point de reprise et un rejeu transactionnel continu (p. ex. binlogs
en format ROW, protégés et stockés indépendamment de la copie à restaurer).
Les écritures métier, permissions, résolutions, changements de secret,
consommations de jetons, effacements et états de file doivent tous être
couverts. Vérifier également la conservation des décisions d'effacement
dans le registre séparé. Limiter l'accès et la rétention de ces journaux de
reprise, qui peuvent eux-mêmes contenir des données personnelles.

1. Isoler complètement l'instance restaurée (Web, cron, PHP sessions et SMTP).
   Restaurer en zone privée, appliquer les migrations/rejouer les transactions
   jusqu'au point fiable choisi **sans omettre aucune décision d'effacement
   ou révocation ultérieure**. Ne pas exposer une copie restaurée même pour un
   test de navigation hors de cette isolation.
2. Vérifier la continuité du rejeu et rapprocher avec le registre et les états
   connus : comptes/objets absents, droits retirés, réservations résolues et
   courriels déjà transmis. **Si la continuité ou ces invariants ne sont pas
   démontrables, maintenir le service hors ligne.** Un nettoyage par date ne
   remplace pas un delta ; le CLI ne peut pas attester un rejeu externe.
3. Après ce contrôle, simuler puis exécuter `--after-replay --apply` sur la
   copie : invalide tous les jetons de récupération et isole les courriels
   `pending/sending` en `uncertain`, sans effacer les preuves ni renvoyer.
   Conserver les clés anti-doublons ; ne restaurer aucune session PHP et
   repartir avec un stockage de sessions vierge. Simuler le nettoyage
   ordinaire et traiter les échéances sous autorisation.
4. Vérifier les tests de confidentialité et l'absence de reprise SMTP ; ne
   rouvrir qu'après décision explicite. Le banc fictif ne vérifie ni la
   disponibilité de binlogs chez LWS ni la restauration d'une sauvegarde LWS.

## Préparation LWS, sans intervention

- Vérifier l'offre et le [planificateur LWS](https://aide.lws.fr/base/Hebergement-web-mutualise/Outils-web/Comment-creer-une-tache-cron-LWS-Panel)
  : PHP CLI compatible, possibilité de passer les arguments et de référencer
  une configuration hors Web, fréquence minimale, limite de temps et alertes.
  Ne pas remplacer le CLI par un script appelé via HTTP. Vérifier l'absence
  d'ancien lanceur de purge, puis envisager `--expirations --apply` chaque
  heure (pour tenir 24 h malgré des interruptions) et `--apply` une fois par
  jour ; revue des comptes et des courriels distincte. Un échec de fréquence,
  d'accès CLI ou de sauvegarde n'autorise pas une activation partielle tacite.
- Vérifier [la politique LWS](https://aide.lws.fr/base/Hebergement-web-mutualise/politique-sauvegarde/politique-sauvegarde-mutualise)
  et l'offre effective : contenu, accès, journaux de reprise, restauration
  isolable et rotation envisagée (30 à 90 jours), RPO/RTO, copie privée et
  distribution des responsabilités. La restauration en un clic ne prouve
  pas le rejeu requis.
- Séparer les journaux techniques (30 jours) et de sécurité (6 mois).
  Inventorier Apache/proxy/SMTP, masquer paramètres sensibles à la collecte,
  exclure corps et identifiants inutiles, vérifier rotation et accès. Les
  durées s'appliquent aussi aux copies sous contrôle du site. La suppression
  physique des sessions dépend de la collecte du gestionnaire PHP de la
  cible ; configurer un répertoire privé dédié, vérifier le GC hébergeur et
  les limites réelles de 24 h/30 j. Aucune de ces tâches n'a été activée.

## Validation locale

- Hôte : 91 scénarios sécurité, 21 récupération, 120 Web et 7 requêtes CGI ;
  les suites de contrôleurs n'utilisent ni SQL réel, ni CAPTCHA ou mail
  externe. Le CGI, testé sur hôte, est absent de l'image Docker.
- Ciblage `tools/local/dev.py test --suite retention`, projet jetable
  `lic-phase2-test-bd180f8df28a` : simulation CLI, seuils et changements
  d'état à la seconde, fuseaux PHP/SQL distincts, verrou de maintenance,
  rollback sur FK, transfert requis, confidentialité et quarantaine après
  rejeu. Aucun compte n'est supprimé par simple ancienneté.
- [Sonde MariaDB isolée](../../tools/local/retention-migration.sh), conteneur
  sans réseau et datadir tmpfs : migration 005 appliquée après peuplement du
  schéma 004, projection des données identique et dates inconnues à NULL.
  Restauration réelle d'un **dump fictif**, vérification de l'état ancien,
  rejeu d'un segment binlog ROW et comparaison exacte avec l'état attendu
  après révocation et effacement. Ce test n'établit pas l'accès aux binlogs,
  la rétention des copies ou les conditions de restauration chez LWS.
- Le [catalogue](../recette-utilisateur-v2.json) garde les 72 identifiants
  existants et ajoute deux scénarios de conservation. Le constat IPv6
  historique est conservé séparément du correctif local et de la recette à
  effectuer. Aucun scénario n'est marqué exécuté manuellement.
- Suite Docker complète, projet jetable `lic-phase2-test-ecf84fa0ebe5` :
  **sortie 0**. Lint PHP, PHPStan sur le périmètre du banc, lots 1 à 4,
  MariaDB et concurrence, parcours HTTPS/Chromium, confidentialité des
  réservations et des PDF, CAPTCHA et Mailpit fictifs. Lint de tous les
  PHP modifiés ou ajoutés et `git diff --check` également réussis sur hôte.
- Artefact Composer local non versionn? (`build/remediation-lot4-artifact/`) reconstruit
  après la suite avec l'étape `package` sans cache et sans réseau. Autoload
  et CLI chargés/vérifiés ; 110 sources identiques octet pour octet, 122
  fichiers au total, avec la migration 005 et sans banc ni configuration
  privée. Identifiant local du manifeste : SHA-256
  `9308269a4dedfbb726ae5f7f40411b1b5aeef6ae1ffc654fc2b586d26ba17321`
  (lignes `sha256  chemin/relatif` triées par chemin, UTF-8/LF, autoload
  inclus). L'installation hors réseau n'est pas un audit de dépendances.
- Volumes jetables retirés ; les trois volumes `lic-phase2-dev` sont
  toujours présents. Aucune opération sur les données réelles, aucune
  tâche distante, modification de workflow, publication ou recette sur cible.
