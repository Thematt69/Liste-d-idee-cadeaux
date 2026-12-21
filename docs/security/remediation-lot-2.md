# Remédiation lot 2 — A09, A10, A11, A12

20 décembre 2026. Travail local uniquement ; lot 1 conservé. Aucun SQL réel,
workflow modifié, commit, push ni déploiement. Les constats de l'audit restent
des preuves historiques ; leurs identifiants et ceux de la recette sont conservés.

## A09 — analyse historique et décision

Le schéma de référence contient des colonnes métier `VARCHAR(255)` en utf8mb3,
une connexion utf8mb4, et un message administratif `TEXT` (65 535 octets).
Les repositories de comptes/listes et les routes d'idées encodent les textes
avec `htmlentities()` ; les notifications administratives stockent du texte brut.
Le rendu historique décode puis échappe. Une conversion générale des entités
changerait les données ambiguës (`&amp;lt;`, texte littéral ressemblant à une
entité) : **aucun décodage ni réparation automatique**. Les fixtures couvrent
texte accentué brut, entités simples/doubles, ASCII à la borne et emoji.
La conversion utf8mb3 vers utf8mb4 conserve leurs octets vérifiés sur MariaDB.

La migration [003](../../tools/migrations/003_unicode_delivery.sql) élargit
uniquement le charset des noms de comptes/listes et des textes d'idées. Elle
ne touche ni secrets, ni index/collation email, ni identifiants ni permissions.
Les emojis sont acceptés, mais la borne reste **255 caractères stockés** :
255 emojis, 51 esperluettes encodées `&amp;`, 31 `é` encodés `&eacute;`.
Le message administratif est borné en octets UTF-8 ; son titre en caractères
bruts. Les champs facultatifs d'idée ont les mêmes protections que le nom.
Les routes gardent les saisies et expliquent ces limites ; pas de troncature.
La borne n'est pas une limite en graphèmes : un caractère combiné peut compter
plusieurs points de code. Les noms historiques valides restent inchangés.

### Procédure de migration sur cible — non exécutée

1. Obtenir l'autorisation SQL, préparer une sauvegarde et une restauration
   vérifiées séparément. Arrêter les écritures pendant la bascule.
2. Sur copie autorisée, exécuter le [préflight](../../tools/migrations/003_preflight.sql) :
   version, mode strict, colonnes, encodages, longueurs, comptes d'entités.
   Comparer au schéma attendu et aux migrations 001/002 ; bloquer en cas d'écart.
   Examiner en privé un échantillon autorisé pour mojibake/doubles encodages :
   les agrégats ne suffisent pas à établir l'intention du texte historique.
3. Comparer nombres de lignes et empreintes des valeurs avant/après sur copie,
   valider Unicode et parcours, puis seulement appliquer sur cible autorisée.
   Ne pas afficher ni exporter des données personnelles dans les journaux.
4. Appliquer 003 une seule fois, puis code et artefact complets. Le DDL MariaDB
   a des commits implicites : pas de rollback transactionnel global, vérifier
   chaque étape en cas d'interruption ; ne pas relancer aveuglément le fichier.
5. Vérifier les refus HTTP des sources, outils CLI, migrations et autoload sur
   l'hébergement réel. T13/T14 restent ouverts, le NO GO n'est pas levé.

L'analyse porte sur le schéma et des données fictives, **pas sur les données
de production inconnues**. Les vérifications historiques de cible constituent
un prérequis d'activation, pas une opération autorisée par ce lot.

## A10 — récupération du formulaire

La route administrative rend ses erreurs 400/503 avec le template Éclat essentiel :
navigation, main, titre, formulaire, texte/titre échappés, sélection conservée,
aide et résumé d'erreur focalisable avec autofocus et rôle alert. Les erreurs
de droits et CSRF restent des refus, pas une permission implicite de conserver
un accès révoqué. Les mots de passe et secrets ne sont jamais réaffichés.

## A11 — intention distincte du contenu

Chaque affichage neuf génère une clé aléatoire de soumission. Les corrections
d'un formulaire invalide gardent cette clé. Dans la transaction existante, après
revalidation/verrou de l'administrateur actif : vérification durable de la clé,
verrou des destinataires, notifications, clé et courriels sont enregistrés
ensemble. Le verrou administrateur sérialise les soumissions concurrentes ;
la clé primaire protège aussi contre une collision. Un rejeu ne crée rien et
ne renvoie aucun courriel, même avec un contenu modifié. Une nouvelle clé permet
une notification identique volontaire. PRG 303 après succès. Pas de purge des clés.

## A12 — remise durable au transport et confidentialité

[MailOutbox](../../src/Service/MailOutbox.php) est une petite file SQL, pas un
nouveau framework. L'événement de réservation et son courriel sont créés dans
la transaction d'édition existante ; en cas de rollback aucun envoi ne subsiste.
Le changement métier est commité avant transport. La réservation annulée n'est
plus présente au rejeu : aucun nouvel événement. Les courriels administratifs
sont également mis en file pour ne pas recréer les notifications après un échec.

États : `pending` (à envoyer/refus confirmé), `sending` (prise en charge exclusive),
`sent` (accepté par mail(), **pas une preuve de réception**), `uncertain` (exception).
Une mise à jour conditionnelle en autocommit réserve chaque tâche avant envoi ;
deux workers concurrents ne peuvent transmettre la même tâche. `false` remet
en attente ; une exception ou un crash laisse un état ambigu sans renvoi automatique.
Un échec de mise à jour après acceptation ne rend jamais la tâche pending.

Le propriétaire reçoit **toujours le même message générique**, avec ou sans
réservation, succès ou panne mail. Aucun compteur, adresse, état ou lien de
reprise de réservation ne lui est donné. Le destinataire reste le réservataire
actif déterminé côté serveur ; les courriels de réservation sont sans copie.
L'administration reçoit un résultat d'action distinct du résultat de transport.

### Reprise et incidents

Après autorisation de la cible, exécuter en CLI hors exposition HTTP
`php tools/mail/retry.php` avec la configuration privée existante : au plus 100
tâches pending par invocation. Exécutions concurrentes sûres, aucun secret ni
destinataire dans la sortie. Aucun cron/configuration distante n'est installé.
Conserver le suivi des pending et des sending/uncertain via un opérateur autorisé.

Pour sending/uncertain : rapprocher en privé avec les journaux du relais avant
toute décision. Ne jamais les réarmer par ancienneté. Après preuve d'acceptation,
marquer sent ; après preuve certaine de non-acceptation, remettre pending via
une opération SQL distinctement autorisée. Sans preuve, garder l'ambiguïté.
`mail()` n'offre pas d'idempotence distante : livraison automatique exactement
une fois et reprise aveugle après crash sont incompatibles. Pas de garantie
de réception finale, traitement des bounces ni transport Internet testé.

La file contient des données de courrier : accès privé seulement, aucune purge
physique ; même politique de conservation que les autres données métier.

## Retours arrière

Arrêter les workers avant changement de version et inventorier les états sans
les divulguer. Garder colonnes utf8mb4, tables, clés et tâches : le code précédent
peut lire ces colonnes. **Ne pas réactiver ses anciens envois directs** tant que
les tâches ne sont pas rapprochées : risque de double courrier. Le retour au
code antérieur nécessite donc une fenêtre sans mutations de notification ou
un correctif gardant la file ; un simple retour d'artefact ne suffit pas.
Ne pas convertir vers utf8mb3 après saisie de caractères supplémentaires, ne
pas DROP les tables, ni restaurer une sauvegarde en écrasant les écritures récentes.
Sauvegarde/restauration et déploiement demeurent des actions séparément autorisées.

## Validation

Les résultats finaux sont consignés ci-dessous après exécution du banc. Les
tests à PDO factice ne prouvent pas la concurrence ; les tests MariaDB utilisent
des processus PHP indépendants. Recette humaine, lecteur d'écran, navigateurs
non disponibles et qualification LWS restent distincts des preuves locales.


### Résultats finaux

Passage complet du 20 décembre 2026, projet jetable
`lic-phase2-test-lot2-end-1797773596855`, **sortie 0** :

| Contrôle | Résultat et portée |
| --- | --- |
| PHP 8.2.35 et PHPStan | Lint de tous les PHP du banc, niveau 1 sans erreur ; outil CLI de reprise également linté sur hôte |
| Suites historiques | 91 sécurité, 21 récupération, 118 Web : OK, scénarios partiellement recouvrants |
| Lot 1 | Migration sur tables peuplées, IPv6, secrets, quotas et 12 workers concurrents : OK |
| MariaDB existant | Transactions, verrous, rollback, lectures filtrées, notifications, validation/services : OK |
| Lot 2 MariaDB | Conservation des octets historiques, métadonnées utf8mb4, bornes Unicode/entités/TEXT, soumissions concurrentes, nouvel envoi intentionnel, transport concurrent, refus/reprise, exception ambiguë et rollback de file : OK |
| Action métier + panne | Achat commité, réservation annulée et tâche pending malgré refus du transport ; rejeu sans nouveau courriel : OK |
| Chromium HTTPS/Mailpit | Rôles, réservations concurrentes, courriels sans copie, Bcc administratif, erreurs admin avec sélection et entités littérales conservées, focus, formulaires, responsive/contrastes/clavier, PDF A4 confidentiels : OK |
| Quotas HTTP lot 1 | 429, Retry-After, en-tête proxy sans effet : OK |
| CGI sur hôte | 7 requêtes et 118 scénarios Web réussis ; php-cgi absent du conteneur, explicitement ignoré par la suite Docker |
| Artefact final | Cible Docker artifact reconstruite après le passage complet ; Composer/autoload généré ; 98 fichiers sources exportés identiques octet par octet |
| Protection HTTP | Outil de reprise refusé 403 sur Apache isolé |
| Diff | Relecture des modifications ; git diff --check sans erreur |

Artefact local : `build/remediation-lot2-artifact/`, avec la file, l'outil CLI
et les migrations 001/002/003 et le préflight. Aucun contenu de configuration
privée n'a été ajouté. Composer a signalé sa liste de filtrage distante
inaccessible avec réseau désactivé : autoload réussi, pas une preuve d'audit
de vulnérabilités des dépendances.

Les essais intermédiaires ont identifié une image de tests périmée, des fins
de ligne/encodages Windows, une préparation de sélection multiple incorrecte,
et la priorité de focus à préserver. Ces essais ne sont pas comptés comme des
validations. Le passage complet ci-dessus couvre les corrections finales.
Aucun PHP applicatif n'a été modifié après celui-ci ; seul le packaging a été
complété pour embarquer toutes les migrations, puis construit et vérifié.

Tous les projets jetables de ce lot ont été retirés. Inventaire final : les
trois volumes `lic-phase2-dev` et le volume de l'autre projet MariaDB préexistant
restent présents ; aucun volume persistant supprimé ni réinitialisé.

A09/A10/A11/A12 sont **corrigées et validées localement**. Leur activation
sur cible reste soumise au préflight historique, à la migration et aux contrôles
opérationnels autorisés. La recette humaine reste non exécutée, les autres
anomalies et T13/T14 ne sont pas clos, le NO GO de publication demeure.
