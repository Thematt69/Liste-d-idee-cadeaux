-- Lecture seule, a executer uniquement sur copie autorisee puis sur cible autorisee.
-- Aucun contenu personnel : metadonnees et agregats seulement.
SELECT VERSION(), @@sql_mode, @@character_set_connection, @@collation_connection;
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, CHARACTER_SET_NAME, COLLATION_NAME
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
 AND TABLE_NAME IN ('lic_compte','lic_liste','lic_idee','lic_notif');
SELECT 'compte' AS source, COUNT(*) AS rows_count, MAX(CHAR_LENGTH(prenom)) AS max_first,
 MAX(CHAR_LENGTH(nom)) AS max_last, SUM(prenom LIKE '%&%;%' OR nom LIKE '%&%;%') AS possible_entities FROM lic_compte;
SELECT 'liste' AS source, COUNT(*) AS rows_count, MAX(CHAR_LENGTH(nom)) AS max_name,
 SUM(nom LIKE '%&%;%') AS possible_entities FROM lic_liste;
SELECT 'idee' AS source, COUNT(*) AS rows_count, MAX(CHAR_LENGTH(nom)) AS max_name,
 MAX(CHAR_LENGTH(commentaire)) AS max_comment, MAX(CHAR_LENGTH(lien)) AS max_link,
 MAX(CHAR_LENGTH(price)) AS max_price FROM lic_idee;
-- Avant 006 : vérifier la présence des tables et le type des colonnes existantes
-- ou déjà ajoutées. Ne pas rejouer le DDL sur une cible partiellement migrée.
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
 AND ((TABLE_NAME='lic_notif' AND COLUMN_NAME IN ('titre','message','content_format'))
   OR (TABLE_NAME='lic_admin_submission' AND COLUMN_NAME IN ('token','admin_id','payload_fingerprint')));
