-- Additif, sans effacement de donnees ni modification des quotas login/recovery.
-- Appliquer apres 001/002/003, avant le code du lot 3 ; DDL avec commit implicite.
ALTER TABLE lic_auth_limit MODIFY purpose
 ENUM('login','recovery','registration','sharing-ip','sharing-account') NOT NULL;
