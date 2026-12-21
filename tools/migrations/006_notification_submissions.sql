-- Appliquer après 005 sur une copie autorisée avant toute application sur cible.
-- Les lignes existantes gardent le rendu historique et ne gagnent pas d'empreinte.
ALTER TABLE lic_notif
 ADD COLUMN content_format ENUM('legacy','plain-v1') NOT NULL DEFAULT 'legacy';
ALTER TABLE lic_admin_submission
 ADD COLUMN payload_fingerprint BINARY(32) NULL DEFAULT NULL;
