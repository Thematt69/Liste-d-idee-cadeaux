# Conservation des données — proposition à valider (A04)

> **Document historique (lot 3).** Le [lot 4 et la décision validée](conservation-donnees.md)
> remplacent les hypothèses et statuts ci-dessous sans modifier les constats de l'étude.

Étude locale du 20 décembre 2026, lot 3. **Aucune durée proposée ci-dessous
n'est appliquée par ce lot. Aucune purge, anonymisation, sauvegarde ou opération
de production n'a été exécutée. Les mentions légales restent inchangées.**

La [décision actuelle](conservation-donnees.md) conserve les données métier et
historiques sans purge d'ancienneté. Les mentions légales annoncent encore un
nettoyage des suppressions logiques sous trois ans. Cette contradiction demeure :
**A04 reste en attente d'arbitrage humain**, même si l'étude demandée est livrée.

## 1. Périmètre et niveau de preuve

Inventaire établi depuis le [schéma historique](../../tools/local/schema.sql),
les [migrations](../../tools/migrations/), les [repositories](../../src/Repository/),
les [services](../../src/Service/), les routes et les scripts de session/mail.
Le schéma de référence est complété par les migrations 001 à 004 : ne pas lire
le seul schéma initial comme la définition actuelle. Aucun export contenant
des personnes réelles n'a été analysé, aucun serveur distant interrogé.

« Sans échéance applicative » signifie que le code n'impose pas de suppression
temporelle ; cela ne prouve ni une conservation effective éternelle chez
l'hébergeur, ni une conformité. Les durées des sauvegardes, relais et journaux
de production restent **inconnues**, à faire confirmer contractuellement et
techniquement par le responsable et ses prestataires.

## 2. Cadre officiel et méthode

- Le RGPD demande une collecte proportionnée et une conservation justifiée
  par les finalités, avec responsabilité démontrable ; il ne fixe pas une durée
  unique pour cette application. Voir [articles 5 et 6, texte publié par la CNIL](https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre2).
- Base active, éventuel archivage intermédiaire à accès restreint et sort final
  sont à distinguer. L'archivage n'est pas une justification générale pour
  tout conserver. Voir [CNIL, durées de conservation](https://www.cnil.fr/fr/passer-laction/les-durees-de-conservation-des-donnees).
- L'information doit indiquer les durées ou leurs critères ; les demandes
  d'effacement et leurs exceptions s'examinent au cas par cas. Le délai normal
  de réponse est un mois, avec prolongation motivée possible selon les conditions
  de l'article 12. Voir [articles 12, 13, 17 à 19](https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre3).
- Prévoir la protection par défaut, le registre applicable, les sous-traitants
  et la sécurité : [articles 25, 28, 30 et 32](https://www.cnil.fr/fr/reglement-europeen-protection-donnees/chapitre4).
- La CNIL recommande généralement six mois à un an pour les traces de sécurité,
  avec exceptions justifiées. Ce n'est pas un minimum légal automatique pour
  chaque log : [CNIL, tracer les opérations](https://www.cnil.fr/fr/securite-tracer-les-operations).
- Sauvegardes protégées, isolées et restaurations testées : [CNIL, sauvegarder](https://www.cnil.fr/fr/securite-sauvegarder).

Sources officielles consultées le 20 décembre 2026. Le lien du règlement sur
[EUR-Lex](https://eur-lex.europa.eu/eli/reg/2016/679/oj/fra) a renvoyé un contrôle
robot lors de cette consultation ; le texte des articles a été consulté sur le
site officiel de la CNIL. Pas de contournement du contrôle.

**Les nombres ci-dessous sont des hypothèses de conception pour ce service
de listes, pas des prescriptions attribuées à la CNIL.** À valider : champ
d'application du RGPD (ne pas présumer une exemption domestique pour le site),
responsable, public/mineurs, bases légales et obligations particulières. Aucun
besoin comptable/commercial, ni obligation universelle de conserver des IP
pendant un an, n'est démontré par le code. Une conservation probatoire doit
être ciblée, motivée, séparée et bornée, pas appliquée à tous les comptes.

## 3. Matrice de conservation

Chaque proposition concerne la base active et son sort final ; un éventuel
gel pour contentieux est une décision distincte, documentée avec date de revue.

| Catégorie, finalité et données effectivement stockées | Durée actuelle | Proposition et justification | Déclencheur | Suppression/anonymisation envisagée, non implémentée | Dépendances et risques | Décisions du responsable |
| --- | --- | --- | --- | --- | --- | --- |
| **Comptes — fournir le service et authentifier** : `lic_compte`, ID, prénom/nom (entités historiques possibles), email, hash du mot de passe, format du hash, fonction, dates création/suppression logique. | Sans échéance de suppression ; comptes supprimés filtrés mais conservés. Le code n'offre pas de processus général d'effacement RGPD. | Pendant l'utilisation ; proposition de revue après **24 mois d'inactivité**, information puis clôture après **30 jours** sans réponse ; pour une clôture demandée, traitement sous **30 jours** sauf nécessité justifiée. Adapté aux listes annuelles, à confronter à l'usage réel. | Dernière activité métier pertinente, ou réception d'une demande de clôture vérifiée ; une sauvegarde ou un envoi administratif ne réinitialise pas l'activité. | Retirer email, nom, hash, rôle et liens personnels devenus inutiles ; résoudre d'abord les listes partagées. Un ID pseudonyme conservé et relié aux historiques n'est pas une anonymisation. | FK permissions/connexions/notifications/réservations ; listes copropriétaires ; pas de `last_activity` fiable couvrant toutes les actions. `connected_to` ne couvre que les authentifications. | 24 mois ou autre durée motivée ; procédure de contact, transfert des listes, mineurs, bases légales et exceptions. |
| **Listes — organiser/partager les cadeaux** : nom, mode, lien de partage, ID, dates ; propriétaires via droits. | Conservation sans échéance ; suppression logique de la liste et retrait des droits lors de sa suppression métier. | Vie utile confirmée par les titulaires ; après suppression, **30 jours** de délai de récupération proposé, puis effacement du contenu devenu inutile. Pas de destruction d'une liste active au seul motif qu'un copropriétaire part. | `deleted_to`, ou décision de fermeture convenue entre titulaires. | Supprimer contenu/lien après résolution des dépendances ; proposer copie/transfert aux autres propriétaires avant effacement d'un compte. | Idées liées, mails contenant nom/lien, liens publiés et PDF téléchargés ; les droits retirés ne sont pas un historique récupérable. | Utilité d'un délai de récupération, accord des copropriétaires, cas d'un titulaire injoignable. |
| **Idées — contenu de la liste** : nom, commentaire, lien externe, prix libre, achat, dates. Pas de paiement ou stockage d'image personnelle démontré. | Sans échéance, y compris suppressions logiques. | Tant que la liste est utile ; **30 jours après suppression** pour récupération, puis effacement proposé. Pas de délai après achat imposé : une idée peut être réutilisée. | Suppression de l'idée ou fin de vie de sa liste. | Effacer les champs libres et liens, puis ligne si relations résolues ; nettoyer aussi copies de messages si nécessaire. | Commentaires/liens peuvent contenir des données de tiers ou sensibles ; noms repris dans notifications/outbox ; pas de contrôle exhaustif du contenu libre. | Conservation des achats, réutilisation, sort des informations concernant des tiers. |
| **Réservations — éviter les cadeaux en double sans révéler la surprise** : `lic_idee.buy_from`, état d'achat ; pas de table historique de réservation. | Lien présent tant que réservation active ; mis à NULL à l'annulation/achat selon les parcours. Une idée supprimée logiquement peut garder son lien ; mails/notifications dérivés persistent. | Réservation active pour la préparation du cadeau ; effacement du lien à la résolution, au plus **30 jours après suppression** de l'idée. Garder au besoin un simple état non nominatif. | Annulation/achat/suppression ou clôture du compte réservataire. | Délier réservataire et idée ; traiter séparément les notifications et courriels dérivés. | Ne pas révéler l'identité au propriétaire pendant une demande d'accès/effacement ; aucune date de résolution dédiée aujourd'hui. | Sort des surprises actives, information du réservataire, traitement des copropriétaires et traces probatoires. |
| **Permissions — contrôler les accès** : comptes/listes/type, date d'attribution ; droits superposés historiques possibles. | Pendant la relation ; retrait physique déjà prévu par les opérations métier (retrait, privé, suppression de liste). Pas d'historique de révocation distinct. | Garder seulement les droits actifs ; révocation immédiate conservée. Si une piste d'audit est jugée nécessaire, **6 mois** de traces minimales séparées, pas une permission encore utilisable. | Révocation ou disparition de sa finalité. | Retirer l'autorisation ; trace éventuelle limitée à IDs, action et date, sans email/contenu. | Ne pas effacer un propriétaire actif ni transformer une archive en droit ; distinguer rôle global admin et droit de liste. | Besoin d'audit, accès à l'archive, absence de rétroactivité possible pour les retraits passés. |
| **Historique des connexions — sécurité** : `lic_connexion`, compte, date, IP IPv4/IPv6 ou sentinelle `Introuvable`. | Sans nettoyage temporel ni plafond. Pas un journal de toutes les actions et connexions refusées. | **6 mois** depuis l'événement comme hypothèse de sécurité, dans la fourchette recommandée par la CNIL ; prolongation seulement pour incident identifié. | `connected_to`, pas la dernière connexion ultérieure. | Effacement des lignes arrivées au terme après validation future ; statistiques uniquement si réellement anonymes. | IP + identifiant sont personnels ; anonymiser l'IP seule tout en gardant un compte identifiable ne suffit pas. | Besoin de 6 ou 12 mois, accès opérateurs, dossier d'incident et durée de gel. |
| **Jetons de récupération — reprendre l'accès** : hash SHA-256, compte, création, expiration ; jeton brut transitoire et dans le courriel/l'URL. | Validité **30 minutes** UTC ; suppression après consommation/changement de secret/email ou échec de transport selon parcours. Expiration seule ne supprime pas les lignes. | Validité 30 minutes conservée ; supprimer les jetons expirés sous **24 h** proposé, minimiser les diagnostics plutôt que garder les hashes. | `expires_at` ou consommation/invalidation. | Effacer ligne expirée ; traiter les copies dans logs/liens/courriels selon catégories correspondantes. | Ne pas prolonger un jeton par restauration ; prudence avec tokens dans URL/access logs. | Besoin de diagnostic 24 h, procédure d'incident ; pas de conservation de jeton brut pour support. |
| **Quotas anti-abus — borner les tentatives** : finalité, IP binaire ou /64 IPv6, ID compte binaire pour partage, compteur, échéance (`lic_auth_limit`). Aucun email recherché dans les compteurs. | Fenêtre **15 minutes** ; compteur recyclé à la tentative suivante. Lignes de sources non revenues conservées sans échéance ; migration 004 ajoute inscription/partage sans modifier les anciennes valeurs. | Garder la fenêtre de 15 minutes ; retrait des compteurs inactifs sous **24 h après échéance** proposé. Les incidents nécessitent des traces distinctes et minimales, pas des compteurs éternels. | `expires_at` de la fenêtre, pas ajout systématique d'un nouveau délai. | Effacer uniquement les compteurs échus dans un futur mécanisme validé ; jamais remettre à zéro un quota actif. | IP partagée/NAT peut bloquer plusieurs utilisateurs ; distributions multi-comptes/IP restent possibles. ID et IP binaire ne sont pas anonymes. | Seuils, durée, supervision, besoin de recours pour utilisateurs bloqués. |
| **Notifications — informer les titulaires** : destinataire, titre, message, état lu/non lu, dates création/suppression logique. | Sans échéance, y compris après lecture/suppression logique. | **90 jours après lecture** ; plafond proposé **180 jours après création** pour les non lues, avec revue des notifications de sécurité. | Date de lecture ou création ; la date de lecture n'est pas stockée actuellement. | Effacer contenu et lien au compte ; garder des agrégats anonymes seulement si utiles. | Titres/messages libres et copies de noms d'idées ; retirer des mails ne retire pas ces notifications. | Délais adaptés à un service saisonnier, traitement des alertes de sécurité, ajout futur d'un horodatage de lecture. |
| **File de courriels — fiabilité** : `lic_mail_outbox`, adresse, type, contenu JSON, état, tentatives, dates création/envoi. | Sans échéance. Reprise des `pending` uniquement ; `sending/uncertain` sans renvoi aveugle ; `sent` signifie remis au transport, non reçu. | Contenu des tâches `sent` : **30 jours après remise** ; `pending/uncertain` : revue opérateur à **7 jours**, objectif de résolution sous **30 jours**, plafond proposé **90 jours depuis création** à décider après rapprochement. | `sent_at` ou `created_at` ; une tentative ne doit pas prolonger indéfiniment la conservation. | Après décision validée, effacer destinataire/contenu ; conserver un état terminal minimal si nécessaire pour empêcher un renvoi. Pas de réarmement automatique des transmissions ambiguës. | Perte de capacité de reprise si effacement trop tôt ; confidentialité des réservations ; données du compte dupliquées hors table compte. | Responsable des reprises, fermeture des cas non résolus, durée du témoin anti-doublon et gel d'incident. |
| **Clés de soumission admin — idempotence** : `lic_admin_submission`, clé aléatoire, ID admin, date. | Sans échéance ; formulaires sans date d'expiration métier. | **90 jours** envisagés seulement après ajout d'une expiration de formulaire rejetée côté serveur ; avant cela garder les clés pour ne pas rendre un vieux rejeu à nouveau valide. | Création + horizon de rejeu techniquement imposé, pas simplement ancienneté SQL. | Effacement des clés expirées uniquement après garantie de refus des anciens formulaires ; déliaison admin si possible sans perte d'intégrité. | Supprimer les clés avec le code actuel peut doubler notifications/mails ; pas d'email dans cette table mais ID personnel. | Horizon acceptable, migration future du protocole et traitement du départ d'un admin. |
| **Courriels remis au relais et boîtes mail — communications** : destinataire, en-têtes, texte, lien de récupération/réservation ; Bcc webmaster seulement pour notifications admin. | Envoi natif `mail()` ; rétention SMTP, boîtes et copies **inconnue**. Pas de copie webmaster des réservations/récupérations. | Côté opérateur : copie administrative et traces de support **90 jours après envoi/résolution** comme hypothèse ; pas d'archivage systématique des mails de récupération. Chez le relais, délai de file borné contractuellement, à confirmer. | Envoi ou clôture d'une demande de support. | Effacement des copies contrôlées par le site et gestion des contrats ; informer qu'une copie déjà reçue ne peut être retirée unilatéralement d'une boîte externe. | Expiration du lien ne supprime pas le mail ; boîtes et backups du prestataire distincts de l'outbox. | Prestataires/sous-traitance, transferts éventuels, accès webmaster et durée effective du relais. |
| **Journaux — diagnostic et sécurité** : erreurs applicatives génériques (classe d'erreur, sans paramètres), accès serveur pouvant porter IP, URI et métadonnées. Banc : accès `%m %U %>s` sans query string ; cible inconnue. | Rotation/rétention système/LWS **non vérifiée** ; pas de gestionnaire applicatif de rétention. | Séparer diagnostics courts **30 jours** et événements de sécurité **6 mois** proposés, sans dupliquer contenus/emails/secrets ; plus long uniquement sur besoin démontré. | Date de l'événement ou clôture d'un incident ciblé. | Rotation/destruction contrôlée après approbation ; masquage des jetons/paramètres à la collecte ; exclusion des POST et secrets. | Logs proxy/SMTP/Apache différents ; paramètres URL potentiellement sensibles, accès administrateurs, exports de diagnostics. | Inventaire réel, finalités de chaque log, accès et contrat, durées des exports et investigations. |
| **Sauvegardes — continuité** : copies possibles des DB, contenus, journaux et clés/configuration privée. Aucun processus de sauvegarde production établi par le dépôt. | Calendrier et rétention **inconnus**, restauration réelle non exercée. Volumes persistants locaux ne sont pas une preuve de sauvegarde. | Hypothèse : copies quotidiennes glissantes **30 jours**, point mensuel jusqu'à **90 jours**, à réduire/adapter aux besoins RPO/RTO et obligations vérifiées. Pas d'archive métier permanente déguisée. | Date de chaque copie ; horloge non remise à zéro par duplication. | Rotation/destruction des copies après validation, chiffrement et contrôle d'accès ; lors d'une restauration réappliquer les décisions d'effacement avant remise en service. | Résurgence des droits supprimés, tokens et tâches de courrier déjà envoyées ; copies hors site/prestataire et clés de déchiffrement. | RPO/RTO, inventaire des copies, mécanisme de non-résurrection, tests de restauration et responsabilités contractuelles. |
| **Sessions, cookies et données transitoires — continuité de navigation** : ID compte, empreinte du hash, rôle revalidé, CSRF, messages flash ; cookie de session sécurisé. Adresse saisie dans POST, CAPTCHA temporaire transmis à Google pour vérification. | Cookie de session ; limites GC, durée absolue/inactivité et rétention prestataire **non établies sur cible**. Déconnexion détruit la session courante ; pas de stockage applicatif durable du CAPTCHA ou des recherches email. | Proposition : session **24 h d'inactivité / 30 jours absolus** selon UX retenue ; CSRF lié à la session, flash consommé au prochain affichage. Pas de journal des adresses recherchées. | Dernière activité / création de session ; consommation du flash. | Invalidation serveur et suppression fichiers/stockage de sessions après échéance validée ; contrôle cache des formulaires. | Cookies locaux, mémoire serveur et journaux sont distincts ; reCAPTCHA est un traitement externe supplémentaire à inventorier. | Compromis UX, session mobile/navigateur, CGU des prestataires, nécessité du CAPTCHA et transferts. |

## 4. Mise en œuvre à étudier après validation — aucun mécanisme ajouté

1. Faire signer une matrice de durées avec responsable, date, base légale,
   destinataires, sous-traitants et cas de gel. Motiver toute divergence par
   rapport aux hypothèses ci-dessus ; prévoir une revue annuelle.
2. Définir les déclencheurs manquants (`last_activity`, date de lecture/résolution),
   sans inventer des dates historiques. Les lignes sans date exploitable vont
   en revue, pas en suppression automatique. Examiner les entités historiques
   et textes libres pour éviter une anonymisation purement apparente.
3. Concevoir séparément un traitement des droits : vérifier l'identité de façon
   proportionnée, accuser réception, suivre le délai, répondre avec motif en cas
   d'exception. Ne pas fournir à un propriétaire les réservations d'autrui lors
   d'un export de ses données ; isoler les données des autres titulaires.
4. Préserver les listes actives des autres propriétaires, proposer le transfert
   et résoudre les FK avant le sort final. Une suppression logique n'est pas
   un effacement et un hash/ID réidentifiable n'est pas une anonymisation.
5. Cartographier outbox, notifications, emails, sauvegardes, logs, PDF/export
   local et éventuels anciens dumps. Tests uniquement sur copies autorisées,
   avec simulation, comptages et vérification des droits avant toute exécution.
6. Assurer la non-résurrection après restauration et l'anti-doublon des courriels.
   Un éventuel registre minimal de décisions d'effacement reste lui-même un
   traitement personnel dont accès, contenu et durée doivent être décidés.
7. Faire ratifier les nouvelles règles, puis mettre en cohérence les mentions
   légales et la décision de conservation dans une demande distincte. Ne pas
   annoncer les durées proposées tant que les mécanismes ne sont pas effectifs.

## 5. Arbitrages encore requis (A04 maintenu ouvert)

- Qui est responsable et quels publics/finalités/bases légales sont réellement retenus ?
- Quelles durées de la matrice sont acceptées, modifiées ou refusées, et pourquoi ?
- Comment traiter départ d'un propriétaire, réservations en cours, homonymes,
  comptes supprimés, demandes concernant des tiers et comptes d'enfants ?
- Quels traitements et durées ont LWS, SMTP, Google, boîtes webmaster, copies
  manuelles et sauvegardes ? Qui peut prouver leur mise en œuvre ?
- Quels anciens cron/copies distants persistent ? Leur absence n'est pas prouvée
  par leur retrait du dépôt ; aucune inspection distante n'a été effectuée.
- Qui autorisera les évolutions de schéma, la procédure d'effacement, les tests
  de restauration et la mise à jour des engagements publics ?

**Livrable terminé : étude et propositions. Décision de conservation, correction
du texte public et mise en œuvre des sorts finaux : non validées et non réalisées.**
