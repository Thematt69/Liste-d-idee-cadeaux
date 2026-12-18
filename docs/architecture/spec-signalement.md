# T16 — Signaler une idée à l’administrateur

Décision du 5 novembre 2026 : le signalement métier concerne uniquement une idée. Les erreurs techniques et bugs relèvent du [diagnostic T17](../security/observabilite.md), pas d’un formulaire de signalement de liste ou de compte. Aucune fonction de signalement n’est implémentée ici.

## Parcours retenu

Un compte connecté, actif et autorisé à consulter une idée active peut la signaler depuis son détail. Le formulaire propose un motif en texte simple, avec confirmation et retour explicite de réussite ou d’échec. Ni pièces jointes, ni capture automatique de page, ni contenu HTML exécutable. Le serveur déduit l’auteur de la session, vérifie CSRF, idée/liste actives et droit courant ; aucun ID soumis ne remplace ces vérifications.

Les comptes administrateurs actifs traitent les signalements dans un espace dédié du panneau existant : ouvert, en cours, résolu. L’enregistrement référence l’idée par son ID et l’auteur par son compte ; ne pas recopier toute la liste, ses images, ses réservataires ou les mots de passe/jetons de la page. Le signalement n’accorde aucun droit supplémentaire de consultation de la liste privée. Les informations affichées à l’administration restent limitées au signalement autorisé.

Prévenir doubles soumissions et abus, et conserver un retour idempotent lorsqu’un signalement identique reste ouvert pour cet auteur et cette idée. Avant l’incrément, arrêter le quota opérationnel avec le responsable selon l’usage ; ce quota ne doit pas supprimer d’anciens signalements ni réintroduire une purge.

Pas de Push ni de permission navigateur. Le tableau d’administration constitue le canal de traitement ; aucun nouvel envoi de courriel externe n’est inclus dans ce premier périmètre. Les notifications internes existantes restent indépendantes.

## Données, acceptation et retour arrière

Prévoir un stockage additif des signalements et de leur suivi, sans transformer le texte des notifications en base de tickets. Conserver uniquement les informations nécessaires au traitement. L’effacement futur d’une archive ne doit pas déclencher une suppression de signalements par rapprochement de noms ; la référence devenue indisponible doit être traitée explicitement. La conservation des signalements, distincte de celle des archives, reste à valider avant activation.

Tester utilisateur sans accès, lecteur autorisé, propriétaire, compte supprimé, idée/liste supprimées ou archivées, IDs croisés, CSRF, double clic, texte HTML/long/malformé, accès non administrateur et rôle révoqué. Une erreur SQL ne doit pas annoncer de succès. Les traces de diagnostic ne contiennent pas le motif saisi.

La fonctionnalité et sa migration exigent un incrément séparé, T0/T8 et la recette de préproduction. Le retour arrière désactive la nouvelle entrée et le traitement tout en préservant les signalements déjà saisis ; aucun effacement de données automatique.
