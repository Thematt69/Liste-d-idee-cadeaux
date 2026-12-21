# Audit UX et exploration graphique — sous-phase 4.1

19 décembre 2026 · branche `v2/modernisation-php` · [Comparer les propositions](index.html)

## Méthode et limites

Lecture statique ciblée des routes, vues, contrôleurs et règles de droits du
dépôt. L'application n'a pas été démarrée et les pages en production n'ont pas
été consultées. Les constats ci-dessous décrivent le code présent localement,
pas nécessairement ce qui est déployé. Ce sont des difficultés potentielles,
pas des résultats de tests utilisateurs ni un audit RGAA. Aucun taux de
conformité ou défaut de contraste n'est affirmé sans mesure.

L'évaluation vise des proches de différents âges et niveaux d'aisance, y
compris les personnes utilisant clavier, zoom, lecteur d'écran ou smartphone.
L'âge ne permet pas de présumer des capacités. Les trois propositions servent
à conduire des tests ; aucune n'est approuvée comme future interface.

## Parcours et règles observés

| Parcours | Situation actuelle | Source |
| --- | --- | --- |
| Retrouver une liste | Connexion requise ; cartes avec nom et propriétaires ; création seule ou en duo. Pas de message dédié si aucune carte n'est renvoyée. | [Route](../../pages/listes/index.php), [vue](../../templates/listes/index.php) |
| Consulter une liste | Nom, visibilité par icône, propriétaire(s), impression et tableau nom/commentaire/lien/prix/informations/actions. | [Vue des idées](../../templates/idees/index.php) |
| Partager | Le propriétaire gère la liste ; les modes privé, limité et public et les droits modérateur/lecteur sont présentés dans le formulaire. L'accès public reste associé à un compte et à une étape d'accès ; ne pas assimiler « public » à un accès anonyme. | [Formulaire](../../templates/modif-listes/index.php), [accès](../../pages/idees/index.php), [autorisation](../../src/Repository/ListAccessRepository.php) |
| Préserver la surprise | Le propriétaire ne reçoit pas les réservations ; une idée marquée achetée par le propriétaire reste visible comme telle. Les autres rôles peuvent voir les informations de réservation. | [Lecture SQL](../../src/Repository/IdeaViewRepository.php), [contrôleur](../../src/Controller/IdeaListController.php) |
| Réserver | Le lecteur réserve ou annule sa propre réservation depuis la liste ; une idée déjà achetée ou réservée par un autre est indisponible. Le modérateur modifie les idées et gère sa réservation dans le formulaire, pas par l'interrupteur du lecteur. | [Vue](../../templates/idees/index.php), [formulaire](../../templates/modif-idees/index.php), [droits](../../src/Security/ListPermissions.php), [réservation](../../src/Repository/ReservationRepository.php) |
| Modifier une idée | Propriétaire et modérateur peuvent ajouter/modifier ; seul le propriétaire peut supprimer. Le formulaire permet aussi au propriétaire d'indiquer son achat. | [Formulaire](../../templates/modif-idees/index.php), [service](../../src/Service/IdeaEditService.php) |

La navigation actuelle comprend déjà un lien d'évitement, un menu mobile et un
focus visible ; la table possède une légende et des en-têtes ; certains liens
et actions ont des libellés accessibles. Ces acquis sont à conserver.
Sources : [navigation](../../widgets/navbar/index.php),
[styles](../../css/style.css) et [vue des idées](../../templates/idees/index.php).

## Difficultés et pistes à vérifier

| Priorité proposée | Observation statique et risque | Amélioration à tester |
| --- | --- | --- |
| Haute | Le tableau des idées comporte six colonnes dans un conteneur défilant. Sur petit écran ou à fort zoom, il peut imposer un défilement horizontal et compliquer l'association des valeurs. | Tester à 320 CSS px et 400 % ; comparer des cartes conservant les libellés, le prix et les actions près de chaque idée. |
| Haute | Les modes de partage sont représentés par une icône et un `title` ; leur libellé est masqué visuellement. La signification peut échapper aux personnes qui ne reconnaissent pas l'icône ou n'utilisent pas le survol. | Afficher « Privé », « Limité » ou « Public » en toutes lettres ; expliquer les destinataires et l'accès administrateur selon le contexte. |
| Haute | La réservation lecteur est un interrupteur qui soumet dès son changement ; les conflits aboutissent à une réponse 409. L'effet immédiat, l'annulation et le traitement d'un conflit peuvent surprendre. | Libellés explicites, retour d'état annoncé, conservation du focus et message de conflit avec rechargement ; tester clavier et lecteur d'écran. |
| Moyenne | La liste vide et le tableau d'idées vide n'ont pas de message explicatif dans les vues examinées. | Expliquer l'absence de contenu et proposer l'action autorisée, sans suggérer l'ajout à un lecteur. |
| Moyenne | Les cartes de listes n'indiquent que nom et propriétaires ; il peut être difficile de retrouver une liste dans une collection importante. | Tester recherche par nom et distinction lisible de ses listes et des listes partagées. Ce sont des propositions, non des fonctions actuelles. |
| Moyenne | Les explications de partage et de rôle apparaissent surtout dans le formulaire de gestion, loin de la consultation ; « public » peut être compris comme anonyme. | Donner un résumé clair de la visibilité et des capacités, puis détailler les conséquences avant modification des droits. |
| Moyenne | Les actions d'édition et de réservation diffèrent selon le rôle ; le modérateur ne réserve pas depuis le même contrôle que le lecteur. | Expliquer la différence dans le contexte, sans inventer de permission ni révéler une réservation au propriétaire. |
| À mesurer | La lisibilité réelle, l'ordre de focus, la taille tactile, les contrastes, la restitution des noms accessibles et les messages dynamiques ne peuvent pas être conclus par cette seule lecture. | Tests clavier, lecteur d'écran, contrastes, zoom et mobile sur les pages rendues et leurs états. |

## Trois directions

| Direction | Choix | Avantages | Inconvénients |
| --- | --- | --- | --- |
| [Carnet de famille](carnet.html) | Vert sauge, crème, titres à empattements et cartes souples. | Chaleureux, apaisant, adapté à une expérience personnelle. | Plus d'espace par carte ; risque de densité insuffisante pour beaucoup de listes. |
| [L’Atelier des listes](atelier.html) | Bleu encre, typographie sans empattement, bandeau structurant et cartes en deux colonnes. | Organisation nette, lecture rapide des actions, extensible. | Peut sembler administratif ou moins festif. |
| [Éclat](eclat.html) | Prune, rose et jaune doux, contours affirmés, titres italiques et cartes colorées. | Identité joyeuse, différenciation visuelle, sentiment de fête. | Décor plus chargé ; lisibilité de l'italique et préférences des utilisateurs à valider. |

Chaque fichier HTML contient les deux écrans, ses styles et son JavaScript :
aucune dépendance, police distante, image distante, requête réseau ou stockage.
Depuis « Mes listes », ouvrir une carte puis changer de rôle dans le panneau
de démonstration. La recherche et les états vides sont simulés ; en lecteur,
réserver et annuler modifie l'état uniquement en mémoire ; en modérateur, la
réservation est aussi simulée depuis une fenêtre de modification. Les autres
actions affichent un message explicite : aucun formulaire, partage, impression
ou enregistrement réel n'est exécuté. Recharger réinitialise la simulation.
Les textes et personnes sont fictifs. L'indicateur « Liste partagée » des
cartes est une proposition ; la vue actuelle n'expose pas ce badge.

La simulation repose sur des données locales et un sélecteur de rôle : elle ne
constitue **pas** un contrôle d'accès. Elle ne modifie ni n'établit les règles
serveur. La vue propriétaire n'affiche aucun statut de réservation ni identité
de réservant, même après changement de rôle ; l'achat déclaré par le
propriétaire reste affiché. Les états disponibles, réservé par soi, réservé par
un tiers et acheté sont illustrés côté lecteur ; côté modérateur, ils sont
visibles dans la liste et la fenêtre de modification simule la réservation.
Le scénario de
liste vide est distinct du résultat de recherche vide.

## Vérifications des maquettes

Playwright, servi depuis un répertoire statique local : les trois propositions
ont été exercées à 320, 375 et 1 440 CSS px. Absence de débordement horizontal
mesurée sur les deux écrans ; états vides, rôles, masquage des réservations au
propriétaire, réservation et annulation lecteur et modérateur, réservation
indisponible et retour du focus après réservation vérifiés. La recherche a été
essayée sur Carnet. Les liens locaux et l'absence de ressources distantes
déclarées ont été contrôlés. Les requêtes observées étaient locales.

Ces contrôles ciblés ne remplacent ni un test visuel exhaustif, ni des essais
au clavier et au lecteur d'écran, ni une mesure complète des contrastes ou un
audit RGAA. Le serveur statique ne chargeait pas l'application.

## Suite proposée avant décision

1. Faire essayer les trois pistes à des personnes aux profils et capacités
   variés : trouver une liste, comprendre sa visibilité, ajouter une idée,
   réserver puis annuler, et retrouver une liste vide.
2. Observer sans aide et recueillir difficultés, erreurs et préférences ; tester
   aussi listes longues, noms longs, zoom et usage à une main.
3. Vérifier systématiquement clavier, focus, lecteur d'écran, contrastes,
   agrandissement et états d'erreur sur la piste retenue. Un audit RGAA complet
   exige un échantillon et des preuves dédiés.
4. Valider séparément le comportement réel des droits, la confidentialité et
   les conflits de réservation avant toute intégration applicative.
