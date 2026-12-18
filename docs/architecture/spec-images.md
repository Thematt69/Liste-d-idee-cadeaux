# T16 — Images des idées

Spécification du 5 novembre 2026. Trois entrées sont demandées : sélectionner une image, prendre une photo sur Android uniquement, importer une image par lien. Le lien doit aboutir à une copie validée, sans affichage distant direct. Aucune de ces fonctions n’est encore implémentée.

## Parcours et droits

Une idée peut recevoir une image dans ce premier périmètre. Propriétaire et modérateur utilisent les droits de modification de l’idée ; lecteur et utilisateur sans droit ne peuvent ajouter, remplacer ou retirer l’image. L’idée, sa liste et le compte doivent être actifs. La lecture du média exige les droits de consultation de la liste ; connaître son adresse ne suffit pas. Une archive reste inaccessible, médias inclus.

« Ajouter une image » ouvre le sélecteur de fichiers. L’action distincte « Prendre une photo » n’est présentée que sur Android détecté ; elle demande une capture d’image avec préférence caméra arrière, sans accès en arrière-plan. Le navigateur conserve la maîtrise du dispositif de capture : en cas d’indisponibilité ou d’annulation, le sélecteur reste utilisable et l’image existante est conservée. Une détection Android côté navigateur n’est jamais utilisée comme contrôle de sécurité. Référence : [HTML Media Capture, W3C](https://w3c.github.io/html-media-capture/).

## Validation et stockage

Prévoir JPEG, PNG et WebP dans le premier incrément, avec limite technique initiale de 5 Mio et 20 millions de pixels décodés. Rejeter notamment SVG, GIF animé, HTML, fichiers exécutables et contenus dont le décodage échoue, avec un message clair. Vérifier le contenu réel, réencoder l’image et supprimer les métadonnées de localisation ; ni extension ni type MIME annoncé par le navigateur ne suffisent. Référence : [risques des téléversements, OWASP](https://owasp.org/www-community/vulnerabilities/Unrestricted_File_Upload).

Stocker le résultat sous un nom généré, dans un espace privé non exécutable hors artefact/document root, avec une référence en base et une route de lecture autorisée. Ne jamais déposer les photos utilisateur dans le dossier public des logos. Remplacement : préparer/valider le nouveau fichier, engager la référence SQL puis traiter l’ancien fichier uniquement s’il n’est plus référencé ; un échec conserve l’ancienne image et son état cohérent.

L’import par lien concerne une URL directe HTTPS vers une image, pas l’extraction d’une page produit. Le téléchargement serveur est borné en durée/taille ; les redirections ne sont pas suivies dans le premier périmètre. Bloquer identifiants intégrés, adresses privées/loopback/link-local, réseaux réservés et résolutions DNS non publiques en IPv4 comme IPv6 ; l’adresse réellement contactée doit correspondre à celle validée, avec vérification TLS. Aucun cookie ni accès applicatif n’est transmis au serveur source. La copie suit ensuite exactement la validation du téléversement. Référence : [prévention SSRF, OWASP](https://cheatsheetseries.owasp.org/cheatsheets/Server_Side_Request_Forgery_Prevention_Cheat_Sheet.html).

## Prérequis et acceptation

Avant implémentation, confirmer sur LWS stockage privé, quotas, `upload_max_filesize`/`post_max_size`, décodeur/réencodeur disponible et capacité de téléchargement sûr. Ces valeurs sont des limites techniques proposées pour le premier incrément ; toute incompatibilité d’hébergement doit être signalée avant développement, sans déplacer les fichiers dans un stockage public par défaut.

Tester picker et capture sur Android réel, absence du bouton photo sur les autres plateformes, refus/annulation, limites, EXIF/orientation, faux MIME, double extension, contenu polyglotte, image invalide, CSRF, droits croisés et médias d’une archive. Pour les URL : DNS/IPv6 privés, redirection, expiration, dépassement, certificat invalide et absence de cookies. Tester remplacement concurrent, erreur SQL/fichier et conservation de l’image précédente ; aucune requête de test ne doit atteindre un service interne ou une URL de production.
