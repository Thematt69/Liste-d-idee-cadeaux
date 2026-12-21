-- Appliquer avant le code du lot 1. DDL MariaDB : commits implicites.
-- Ne classe pas les hashes historiques sur une supposition.
ALTER TABLE lic_compte ADD COLUMN password_format
    ENUM('legacy-unknown','raw-v1') NOT NULL DEFAULT 'legacy-unknown';
-- Nom conservé pour compatibilité des lecteurs et de l'historique.
ALTER TABLE lic_connexion MODIFY adresse_ip_v4 VARCHAR(45)
    CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT 'Adresse IPv4 ou IPv6';
-- Un compteur mutable par source/finalité, pas un journal métier à purger.
CREATE TABLE lic_auth_limit (
    purpose ENUM('login','recovery') NOT NULL,
    source VARBINARY(16) NOT NULL,
    attempts INT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    PRIMARY KEY (purpose, source)
) ENGINE=InnoDB;
