# T16 — PWA installable, sans hors ligne ni Push

Spécification du 5 novembre 2026, fondée sur la décision explicite : « PWA installable + signalement à l’admin », sans mode hors ligne et sans aucun Web Push. Ce document ne constitue pas une implémentation ni une autorisation de publication.

## Comportement retenu

L’utilisateur peut installer l’application lorsque son navigateur le permet, puis ouvrir les routes existantes dans une fenêtre autonome. La connexion, les droits, les listes et les réservations continuent de nécessiter le serveur. Une session expirée redirige vers la connexion comme aujourd’hui ; l’installation ne vaut pas authentification.

Utiliser l’installation proposée par le navigateur ; pas de bannière obligatoire ni de sollicitation automatique. L’application web reste entièrement utilisable sans installation. Le manifest porte les métadonnées de lancement et de présentation ; la disponibilité de l’installation reste à vérifier sur les navigateurs ciblés. Référence : [Web Application Manifest, W3C](https://www.w3.org/TR/appmanifest/).

## Interfaces prévues

- Manifest public `/manifest.webmanifest` : nom « Listes d’idées cadeau », langue `fr`, `id: /`, `start_url: /pages/listes/`, `scope: /`, `display: standalone`. Aucune identité, liste privée ou donnée de session dans ces métadonnées.
- Icônes dérivées du logo, dont formats 192 et 512 pixels et déclinaison maskable vérifiée ; couleurs initiales issues des tokens existants. Aucune refonte de marque incluse.
- Référence du manifest dans le widget d’import partagé ; ajout explicite du manifest et des icônes à l’artefact, type MIME approprié et HTTPS validés en préproduction.
- Aucun service worker ajouté pour cette version. Aucun cache applicatif de pages, images privées, réponses authentifiées ou jetons ; aucune file de réservations à synchroniser.
- Aucun abonnement Push, permission de notification navigateur, clé VAPID ou tâche d’envoi. Les notifications internes existantes restent disponibles en ligne ; leur mécanisme n’est pas remplacé.

## Acceptation et validation

1. Sur Android Chrome retenu pour les essais : installation proposée selon les possibilités réelles du navigateur, icône lisible et lancement dans le périmètre attendu. Une recette manuelle sur appareil est nécessaire ; un test desktop seul ne suffit pas.
2. Lancement connecté et déconnecté, session expirée, déconnexion et compte révoqué : mêmes contrôles serveur et cookies que le site.
3. Anciennes URL, navigation, impression et formulaires fonctionnent avec et sans installation ; les opérations sensibles continuent d’exiger CSRF et droits.
4. Réseau coupé : aucune consultation privée ou mutation hors ligne proposée ; aucune réservation « réussie » sans réponse du serveur. Aucun mécanisme de synchronisation différée.
5. Aucun appel à une API de permission Push/notifications ni création d’abonnement ; aucune donnée privée dans le manifest ou un cache applicatif.

L’activation attend T0/T8 et une préproduction conforme. Le retour arrière retire la référence et les fichiers de la nouvelle fonctionnalité de manière cohérente, sans toucher aux comptes ni aux données métier. Le comportement d’une installation déjà présente doit être vérifié pendant cette recette.
