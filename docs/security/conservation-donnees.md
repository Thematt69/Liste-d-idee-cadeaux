# Conservation des données — décision A04

Décision du 20 décembre 2026 pour le lot 4, à partir de la
[proposition et de son inventaire](politique-conservation-proposition.md).
Elle remplace la décision du 3 novembre 2026 de ne pratiquer aucune purge
temporelle. L'ancien nettoyage n'est pas réintroduit : retrait de
`scripts/clean` au commit `11e3fa1`, aucune purge à la connexion, par nombre
d'enregistrements ou dans l'interface d'administration. Vérifier séparément
sur l'hébergement le retrait d'anciennes tâches et copies.

| Catégorie | Durée ou sort final retenu | État du mécanisme |
|---|---|---|
| Comptes | Pendant l'utilisation ; revue manuelle après 36 mois d'inactivité, aucune suppression automatique | Dernière activité réellement observée et revue des dates inconnues ; procédure distincte d'effacement |
| Listes et idées actives | Pendant leur durée d'utilité | Aucun nettoyage par âge du contenu actif |
| Listes et idées supprimées | Effacement après 30 jours et résolution des dépendances | CLI sur marque de suppression ; une liste fermée rend ses idées inaccessibles, sans raccourcir la fenêtre d'une idée supprimée plus récemment |
| Réservations et permissions | Jusqu'à résolution de la réservation ; permissions pendant la relation et révocation immédiate | Retrait des liens métier, pas d'ancien titulaire révélé ; préservation des copropriétés lors d'un effacement individuel |
| Connexions | 6 mois après événement | CLI |
| Notifications | Lues : 90 jours après lecture ; non lues : 180 jours après création | Horodatage réel de première lecture et CLI ; lectures historiques sans date en revue |
| Jetons et quotas expirés | Retrait sous 24 h après expiration sans modifier la validité | CLI éligible dès expiration ; cadence et supervision obligatoires pour tenir le délai |
| Courriels transmis | 30 jours depuis la remise au transport | CLI pour la file applicative, pas les copies du relais ou des destinataires |
| Courriels non transmis/ambigus | Revue à 7 jours depuis création, sans renvoi aveugle | Comptage et arrêt des reprises ordinaires à ce seuil ; rapprochement et sort final manuels |
| Clés anti-doublons | 90 jours après enregistrement | Formulaires admin émis côté serveur, expirent après 1 h au plus et avec la session ; retrait des clés par CLI |
| Journaux | Techniques : 30 jours ; sécurité : 6 mois | Rotation et inventaire à qualifier sur cible ; l'historique SQL de connexion est traité séparément |
| Sessions | 24 h d'inactivité, 30 jours au maximum | Invalidation applicative ; collecte physique et configuration LWS à vérifier |
| Sauvegardes | 30 à 90 jours envisagés | Offre, purge des copies et rejeu sans résurrection à vérifier avec LWS |

Les délais opérationnels ne sont pas annoncés comme acquis avant migration,
qualification et activation autorisées. Les dates historiques ne sont pas
reconstituées. Les rétentions probatoires éventuelles sont ciblées, justifiées,
isolées et datées pour réexamen ; elles ne justifient pas un archivage général.
Les finalités, arbitrages administratifs, destinataires et contrôles
prestataires non résolus dans l'étude restent à qualifier. Les mentions
légales distinguent ces objectifs de leur application effective.

Voir le [mode opératoire](remediation-lot-4.md) pour les demandes
d'effacement, les comptes et listes partagés, les copies, le rejeu hors ligne
et la planification. Aucune action sur la cible n'a été exécutée.
