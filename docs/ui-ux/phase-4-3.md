# Éclat essentiel — sous-phase 4.3

[Atelier interactif](phase-4-3.html) · [Référence validée](eclat-essentiel.html) · [Audit initial et sources métier](audit.md)

## Périmètre et statut

L'atelier prolonge la référence validée et harmonise son pied de page ; il ne
modifie pas l'application PHP. Les données, formulaires, confirmations et retours sont
fictifs. Aucun compte, droit ou réservation n'est modifié et aucun mail n'est
envoyé. Les formulaires sont interceptés ; une politique CSP interdit leur
envoi même sans JavaScript. L'aperçu d'impression appelle le dialogue
d'impression du navigateur. Le contact ouvre la messagerie et le lien vers la
référence ouvre la maquette précédente ; éviter de les activer pendant des
tests automatisés.

Les nouveaux écrans sont des propositions de conception, pas une validation
métier, juridique ou RGAA. Le changement demandé du pied de page remplace la
disposition précédente dans la référence et pour la future intégration.
Aucune conformité ne peut être déduite des essais de ce
prototype. Les textes légaux de l'atelier sont des repères, **pas** des textes
à publier : conserver et vérifier les contenus en vigueur.

## Fondations

Les valeurs sont définies dans [phase-4-3.css](phase-4-3.css) ; elles reprennent
la référence, notamment son rose uniforme et ses titres droits.

| Jeton | Valeur | Usage |
| --- | --- | --- |
| `--ink`, `--muted` | `#322232`, `#594956` | Texte principal et secondaire |
| `--accent`, `--accent-hover` | `#762449`, `#541932` | Action principale et survol |
| `--paper`, `--surface`, `--soft` | `#FCF7F4`, `#FFFFFF`, `#F9E9EF` | Fond, surfaces, accent discret |
| `--card`, `--card-hover` | `#F8D3DF`, `#EFB9CB` | Carte et survol |
| `--border`, `--shadow` | `#75475E`, `#DFB4C6` | Contour et ombre décalée |
| `--success`, `--success-bg` | `#17533B`, `#E8F4EC` | Confirmation |
| `--error`, `--error-bg` | `#8A1F2C`, `#FFF0EF` | Erreur et action destructive |
| `--focus` | `#173A74` | Contour de focus ; blanc sur pied prune |

- Police système : `system-ui, -apple-system, "Segoe UI", sans-serif`, 16 px,
  interligne 1,5. H1 `clamp(1.7rem, 3vw, 2.25rem)` ; H2 1,3 rem ; H3
  1,1 rem. Pas de police distante, pas d'italique décoratif.
- Base mobile : marge latérale 1 rem ; largeur de contenu maximale 1 160 px ;
  écarts usuels de 0,35 / 0,65 / 1 / 1,5 / 2 rem. Champs et boutons au moins
  44 px de haut ; cases 24 px dans un libellé d'au moins 44 px.
- Rayon commun 12 px ; bord de carte et champ 2 px ; panneau 1 px ; ombre de
  carte `4px 4px 0 #DFB4C6`, bouton principal `3px 3px 0 #DFB4C6`.
  Le bouton secondaire n'a pas d'ombre.
- Focus visible 3 px, décalé de 3 px ; distinguer lien, bouton et état courant
  autrement que par la couleur. Prévoir `forced-colors` et
  `prefers-reduced-motion`. Les cartes-liens de la référence conservent leur
  onde et son retrait en mouvement réduit ; le catalogue simplifie leur aperçu.
- Deux colonnes de formulaire dès 481 px ; trois colonnes de cartes dès
  751 px. À 480 px et moins, pied de page et navigation de l'atelier passent
  en disposition mobile. Vérifier tout contenu réel long et zoomé.

La référence précédente documente les contrastes mesurés pour ses couleurs ;
ils ne suffisent pas à certifier toutes les nouvelles combinaisons ou tous
les états. Mesurer chaque paire texte/fond, focus et composant en phase 5.

## En-tête et pied communs

En-tête : lien d'évitement, logo cadeau blanc sur fond prune avec nom lisible,
navigation et état courant. Adapter les liens et commandes à la session et au
rôle ; conserver la déconnexion POST et son jeton CSRF. Les liens de l'atelier
sont des raccourcis de maquette, pas le menu de production.

Pied : cadeau prune sur fond blanc, identité et contact à gauche ; **navigation
et informations légales ensemble dans la colonne droite** sur ordinateur.
En mobile les blocs s'empilent ; dès 481 px deux colonnes, avec les liens
légaux côte à côte quand la place le permet dès 751 px. Les libellés, liens,
année et coordonnées doivent provenir des contenus réels. Ne pas annoncer
une conformité d'accessibilité sans déclaration valide.

## Catalogue et contrat des composants

| Composant | États et attentes pour la phase 5 |
| --- | --- |
| Bouton | Principal, secondaire, destructif, survol, focus et désactivé ; une action utilise `button`, une navigation un lien. La confirmation destructive doit nommer l'objet et l'effet réel. |
| Carte de liste | Un lien couvrant la carte, titre souligné, focus sur le contour ; conserver historique, Entrée, ouverture en nouvel onglet et onde de la référence. Aucun bouton imbriqué dans le lien. |
| Carte d'idée | Surface non cliquable ; actions distinctes, étiquettes explicites, état disponible/réservé/acheté sans dépendre de la couleur. |
| Champ | Libellé visible associé, requis explicite, aide et erreur reliées via `aria-describedby`, `aria-invalid` en erreur ; conserver valeurs et focus après échec. Fournir aussi les erreurs serveur. |
| Confirmation | Titre, conséquence, annulation et confirmation ; focus dans la boîte, Échap si approprié et retour au déclencheur. Les suppressions du prototype ne suppriment rien. |
| Retour / notification | Retour près de l'action, succès annoncé poliment ; erreur claire et récupération. Ne pas masquer une notification réelle si sa mise à jour serveur échoue ; ne pas fermer automatiquement. |
| État vide / erreur | Expliquer la situation, proposer seulement les actions autorisées et une nouvelle tentative lorsque pertinente. Les scénarios listes/idées et conflit existent dans la référence. |
| Tableau / impression | En-têtes et légende explicites ; conteneur défilable au besoin sur écran étroit. À l'impression, supprimer navigation et commandes, garder contenu lisible et droits du rôle. |

Le catalogue montre aussi cases, sélection, champ désactivé, message et
divulgation. La validation native et les messages simulés ne remplacent pas
les validations serveur ni une gestion d'erreur accessible complète.

## Écrans et continuité métier

| Écrans de l'atelier | Règles à préserver ou éléments à finaliser |
| --- | --- |
| Connexion, inscription, récupération, nouveau mot de passe, lien invalide | Email et mot de passe ; consentement CGU ; récupération à réponse générique et contrôle anti-robot réel. Jeton expiré ou utilisé : proposer une nouvelle demande. Ne jamais exposer de secret. |
| Compte | Prénom, nom, mail, mot de passe actuel requis, nouveau facultatif ; conserver l'historique des dix dernières connexions et ses colonnes. |
| Création solo/duo, modification de liste | Nom, visibilité, copropriétaire choisi parmi les comptes proposés en duo ; suppression seulement si permise. Les conséquences réelles sont à vérifier avant confirmation. |
| Partage et accès public | Privé, limité, public ; public ne signifie pas accès anonyme. Préserver étape d'accès, droits existants et accès administrateur par défaut aux listes limitées/publiques. Ajout, changement de rôle et retrait respectent les protections serveur ; le formulaire d'ajout est propre au mode limité. |
| Création/modification d'idée | Nom obligatoire ; prix, commentaire, lien facultatifs ; achat propriétaire. Propriétaire seul pour supprimer. Modérateur : création/modification et gestion de sa réservation, pas de suppression ; autres réservations/achat rendent la réservation indisponible. |
| Mes listes et idées | Voir la référence pour rôles, recherche, liste vide, conflit, réservations lecteur et modérateur. La recherche et certains libellés sont des propositions, non des fonctions PHP déjà garanties. Le propriétaire ne voit pas les réservations ; son achat déclaré reste visible. |
| Administration | Titre, destinataires multiples et message ; création/envoi et mail restent régis par le service existant. Sélection multiple à tester au clavier et sur mobile avec de vraies technologies d'assistance. |
| Notifications | L'atelier illustre un message dans le flux et son état vide ; ce n'est pas une nouvelle page fonctionnelle existante. Aujourd'hui la fermeture marque la notification lue après réponse serveur : conserver CSRF, confirmation serveur et gestion visible des échecs. |
| Impression | Préserver le filtrage des réservations selon le rôle et les colonnes existantes. L'aperçu propriétaire fictif ne révèle aucune réservation. Tester l'aperçu lecteur séparément en phase 5. |
| Accessibilité, CGU, mentions, plan du site, 401/403/404 | Reprendre les textes et liens actuels, leur hiérarchie, les contacts, les déclarations et voies de recours. Les courts textes de l'atelier ne sont que des repères de mise en page. Adapter les actions de retour au contexte de session. |

L'atelier montre les principaux états, mais ne couvre pas toutes les
combinaisons de droits et données. L'autorisation reste exclusivement côté
serveur ; une présentation masquée n'est pas une protection.

## Intégration phase 5

1. Reprendre les jetons et extraire progressivement en CSS commun, sans
   modifier globalement les URL, sessions, permissions, requêtes ni
   transactions. Transformer l'en-tête, le pied, les champs, cartes,
   messages et confirmations en composants adaptés aux widgets et templates
   PHP existants. Éviter de copier le routeur et les données de démonstration.
2. Conserver échappement contextuel, méthodes POST, CSRF, contrôles et retours
   serveur. Traiter les erreurs d'envoi, de réservation concurrente et de
   notification sans fausse confirmation. Préserver le contenu utilisateur
   et les données historiques ; les tests avec rôles fictifs ne prouvent pas
   les contrôles d'accès réels.
3. Porter écran par écran, avec un titre unique, libellés et aides associés,
   ordre de focus, gestion du retour et statuts annoncés. Vérifier les flux
   sans JavaScript, l'ouverture des liens, les préférences de mouvement,
   couleurs forcées et les documents imprimés. Si une fonctionnalité nouvelle
   est retenue, l'identifier et la valider séparément.
4. Tester sur données fictives isolées : propriétaire, copropriétaire,
   modérateur, lecteur, administrateur, états vides, erreurs et conflit ;
   clavier, lecteur d'écran, 320 px, zoom 200/400 %, contraste, grand texte,
   mobiles et impression. Compléter par des essais utilisateurs de profils
   variés et un audit RGAA dédié. Ne pas déclarer la phase 5 prête à publier
   avant les prérequis de livraison et protection du dépôt.

## Vérifications locales

Le 19 décembre 2026, Playwright a chargé les seules ressources statiques sur
un serveur limité à la boucle locale. Parcours des 26 vues à 320, 768 et
1 440 CSS px : aucun débordement horizontal du document observé. À 320 px,
les ancres internes et la présence de libellés de champs ont été contrôlées ;
à 768 px, les boutons visibles mesurés atteignent 44 × 44 px. La colonne
droite contient les deux navigations du pied à 768 et 1 440 px.

Vérifications ciblées : formulaire de connexion et notification simulés,
état vide et retour, ouverture/annulation de la confirmation et retour du
focus, lien d'évitement, règles CSS d'impression et préférence de mouvement
réduit. Dans la référence, les trois rôles et le pied harmonisé ont été
parcourus à 320 px ; disposition du pied également contrôlée à 751 px.
Aucune erreur console relevée sur la dernière navigation de l'atelier.

Rapports de contraste calculés : texte/carte 10,90:1 ; texte secondaire/carte
survolée 4,96:1 ; blanc/prune 9,91:1 ; blanc/rouge 9,08:1 ; focus/carte
8,12:1 ; texte/fond succès 7,95:1 et erreur 8,20:1. Ces mesures ne couvrent
pas toutes les combinaisons. Les tests ne couvrent pas les lecteurs d'écran,
les utilisateurs, l'impression physique ni le fonctionnement PHP. Ils ne
valident ni les droits, ni les données, ni la conformité du site.
