# T16 — Archivage et effacement des archives

Spécification du 5 novembre 2026, validée fonctionnellement dans l’échange. Aucune migration, tâche d’effacement ou suppression n’est implémentée par ce document.

## Décision

Un propriétaire peut archiver une liste : elle est supprimée logiquement, disparaît de « Mes listes » et devient inaccessible par ses anciens liens, pour tous les rôles. Ses idées, droits et réservations sont conservés pendant la période d’archive. Une demande peut être adressée au développeur pour restauration avant l’échéance ; aucune restauration automatique ni nouveau pouvoir accordé aux administrateurs ordinaires.

Six mois calendaires après l’archivage, la politique demandée prévoit l’effacement définitif de cette archive uniquement : liste, idées, droits, réservations associées et images qui ne sont plus référencées. Aucun compte, historique général de connexion ou autre liste n’entre dans cette opération. La date limite est calculée en UTC et affichée clairement lors de la confirmation d’archivage.

Il s’agit d’une durée choisie pour ce périmètre, pas d’une durée générale imposée par le RGPD. Les autres catégories de données et les sauvegardes nécessitent leur propre politique ; cet effacement ne démontre pas à lui seul une conformité globale. Référence : [durées de conservation, CNIL](https://www.cnil.fr/fr/passer-laction/les-durees-de-conservation-des-donnees).

## Données et compatibilité

- Ajouter des métadonnées explicites d’archivage et d’échéance, sans marquer automatiquement les anciennes suppressions logiques. Les données historiquement supprimées ne deviennent jamais candidates par le seul critère `deleted_to`.
- L’action d’archive doit conserver les autorisations : la branche actuelle de suppression de liste les retire et ne doit pas être réutilisée telle quelle. Les anciennes URL et tous les identifiants sont conservés pendant l’archive, mais ne donnent aucun accès.
- Refuser consultation, impression, modification, partage et réservation d’une archive, y compris par POST direct. Les médias suivent le même refus. Aucune notification ne doit révéler un contenu devenu inaccessible.
- La restauration contrôlée retire l’état d’archive et son échéance, conserve les relations et revalide les comptes actifs/droits avant réouverture. Ne pas inventer les propriétaires d’anciennes listes dont les droits avaient déjà été retirés.

## Effacement futur et reprise

Le futur traitement ne sélectionne que les archives explicitement éligibles, dont l’échéance est atteinte. Il revalide l’état sous verrou pour gérer une restauration simultanée, respecte les clés étrangères et est idempotent. Aucun ancien lanceur `scripts/clean/` ni nettoyage général par ancienneté/nombre n’est rétabli.

Les modifications SQL liées à une archive forment une transaction. Les fichiers d’image ne sont retirés qu’après succès SQL et vérification de leur absence de référence restante ; un échec de fichier reste signalé et à reprendre, sans faux succès global. Aucun ciblage par nom d’idée, texte de notification ou URL. Les comptes et historiques généraux restent intacts ; les courriers déjà délivrés ne peuvent pas être présentés comme effacés par SQL.

Avant tout développement de l’effacement : valider sauvegarde/restauration T0, gestion des copies et durée des sauvegardes, capacités LWS, procédure d’exploitation et autorisation du nouvel incrément. Une restauration ultérieure ne doit pas réintroduire automatiquement des archives déjà effacées. La méthode de planification reste à arrêter selon les capacités réelles d’hébergement.

## Acceptation

Tester propriétaire/non-propriétaire, copropriétaires, compte supprimé, anciens liens et impression refusés, réservations bloquées, échéance de six mois avec fin de mois et UTC, archive restaurée avant échéance, restauration concurrente, échec SQL/fichier et rejeu. Vérifier que listes actives, suppressions historiques non migrées, comptes et historiques généraux ne sont jamais touchés. Après effacement réussi, la restauration ordinaire de cette archive n’est plus proposée.
