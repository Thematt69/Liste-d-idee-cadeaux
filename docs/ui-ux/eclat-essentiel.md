# Éclat essentiel

[Explorer les scénarios](eclat-essentiel.html) · [Voir sans commandes de démonstration](eclat-essentiel.html?presentation=1) · [Comparer les propositions](index.html)

La [sous-phase 4.3](phase-4-3.html) complète cette référence et harmonise son
pied de page : navigation **et** informations légales sont réunies dans la
colonne droite sur ordinateur.

## Intention

Cette évolution d'Éclat conserve ses boutons, ses ombres décalées et son
identité chaleureuse. Les titres sont compacts, la typographie droite et les
cartes utilisent toutes le même rose uni. Leurs titres soulignés indiquent
qu'elles sont des liens, sans icône supplémentaire. Au survol, leur fond
change ; à l'activation, une onde brève apparaît avant l'ouverture. Si la
réduction des animations est demandée, l'onde et le délai sont supprimés.
Les cartes d'idées, elles, ne sont pas des liens : seules leurs actions
respectives sont cliquables.

Les cartes de listes sont des liens sur toute leur surface, avec focus visible,
ouverture au clavier, historique et ouverture possible dans un nouvel onglet.
Les noms, rôles et états restent explicites : la couleur ne porte pas
l'information seule. Les boutons secondaires conservent leur traitement sans
ombre. Les notifications restent dans le flux, près de l'action.

| Usage | Couleur |
| --- | --- |
| Texte / texte secondaire | Encre `#322232` / `#594956` |
| Action principale | Prune `#762449`, texte blanc |
| Fond / surfaces | Crème `#FCF7F4` / blanc `#FFFFFF` |
| Cartes / survol | Rose `#F8D3DF` / `#EFB9CB` |
| Ombre | Rose `#DFB4C6` |
| Focus | Bleu `#173A74` |

**Atouts :** repères cohérents, liens visibles et navigation compacte.
**Points de vigilance :** le rose uniforme distingue moins les cartes entre
elles ; la lisibilité et la perception de l'animation restent à confirmer avec
des personnes de différents âges et avec des technologies d'assistance.

## Logos et pied de page

Le [logo cadeau et son favicon](logos.html) sont retenus. Le dessin du logo
reste transparent et sans bordure ; son habillage est appliqué en CSS.
La navigation utilise un cadeau blanc sur fond prune, le pied de page conserve
son cadeau prune sur fond blanc. Le favicon intègre son fond prune et son dessin
blanc, car l'onglet du navigateur ne reçoit pas les styles CSS de la page.
Le nom reste « Listes d'idées cadeau ».

Le pied de page retenu présente l'identité et le contact à gauche, la
navigation et les informations légales dans la colonne droite. Les deux liens
légaux sont côte à côte au-delà de 750 CSS px et en
colonne en dessous. À 480 CSS px et moins, les blocs passent aussi sur une
colonne. Les liens vers le site actuel ou la messagerie quittent la maquette. La mention
« partiellement conforme » reprend le libellé du site actuel : elle ne
constitue pas un résultat d'audit de cette maquette.

## Parcours et limites

La maquette principale intègre HTML, styles, données fictives, logo, favicon et
JavaScript. Elle ne charge aucune ressource distante automatiquement et
n'enregistre rien. JavaScript est nécessaire pour explorer les écrans. Les
liens du pied de page vers le site actuel ou la messagerie sont une exception
volontaire : leur activation peut sortir du contexte local. Les liens vers
l'index et le logo retenu ouvrent les fichiers locaux associés.

La vue de présentation masque le bandeau, les réglages de démonstration et la
palette ; les deux écrans restent accessibles. Dans la vue interactive, les
réglages montrent les rôles, états vides, erreurs et conflit de réservation.
Création, édition réelle, impression, compte et lien du cadeau ne sont pas
exécutés : un message explique la simulation.

Le lecteur peut réserver ou annuler sa réservation ; une réservation d'autrui
ou un achat du propriétaire est indisponible. Le modérateur gère sa
réservation depuis la modification simulée. Le propriétaire gère sa liste et
ses idées mais ne voit pas les réservations ; son achat déclaré reste visible.
Ces scénarios fictifs ne sont pas des contrôles d'accès. Les règles effectives
restent côté serveur ; voir les sources de
[l'audit initial](audit.md#parcours-et-règles-observés).

## Vérifications locales

Playwright a chargé les fichiers statiques depuis la boucle locale, sans
accès SQL ou mail. Les deux écrans et les deux modes ont été parcourus aux
largeurs de 320, 375, 480, 768 et 1 440 CSS px, sans débordement horizontal
mesuré. Les cartes des deux écrans ont le même fond. Le survol, l'onde,
l'ouverture par Entrée, le retour du focus, l'historique, l'ouverture en
nouvel onglet et la réduction des animations ont été contrôlés. Les scénarios
de rôles, réservations, annulation, conflit, état vide et erreur ont été
exercés sur des données fictives.

Contrastes calculés : texte sur carte 10,90:1 ; texte secondaire sur carte
6,12:1 et sur carte survolée 4,96:1 ; focus sur carte 8,12:1 et sur carte
survolée 6,59:1 ; blanc sur bouton prune 9,91:1. Les éléments interactifs
mesurés sur les écrans testés font au moins 44 × 44 CSS px.

Avant l'harmonisation 4.3, Playwright a vérifié les deux écrans et modes de 320 à 1 440 CSS px, notamment
aux seuils 750 et 751 px : aucun débordement constaté, liens légaux en colonne
puis en ligne. Le logo du pied de page conserve ses couleurs ; le favicon et
le logo de navigation utilisent le cadeau blanc sur fond prune. Les liens
externes n'ont pas été ouverts.

Ces contrôles ciblés ne remplacent ni un audit RGAA complet, ni des essais
avec lecteurs d'écran, utilisateurs, zoom et modes de contraste. Ils ne
valident ni les permissions ni les échanges de l'application réelle.
