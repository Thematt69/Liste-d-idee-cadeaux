-- Migration additive après 004. Les dates historiques inconnues restent NULL.
-- DDL MariaDB : commits implicites. Vérifier les effets avant toute reprise.
ALTER TABLE lic_compte ADD COLUMN last_activity_at DATETIME NULL,
    ADD INDEX retention_activity (last_activity_at);
ALTER TABLE lic_liste ADD INDEX retention_deleted (deleted_to);
ALTER TABLE lic_idee ADD COLUMN reservation_resolved_at DATETIME NULL,
    ADD INDEX retention_deleted (deleted_to);
ALTER TABLE lic_notif ADD COLUMN read_at DATETIME NULL,
    ADD INDEX retention_read (etat, read_at), ADD INDEX retention_created (etat, created_to);
ALTER TABLE lic_connexion ADD INDEX retention_connected (connected_to);
ALTER TABLE lic_auth_limit ADD INDEX retention_expiration (expires_at);
ALTER TABLE lic_admin_submission MODIFY admin_id INT NULL,
    ADD INDEX retention_created (created_at);
ALTER TABLE lic_mail_outbox ADD COLUMN recipient_account_id INT NULL,
    ADD INDEX retention_recipient (recipient_account_id), ADD INDEX retention_sent (state, sent_at);

-- Une authentification réellement enregistrée est une activité ; pas de reprise des anciennes dates.
CREATE TRIGGER retention_connection_activity AFTER INSERT ON lic_connexion
FOR EACH ROW UPDATE lic_compte SET last_activity_at = CURRENT_TIMESTAMP
WHERE id = NEW.id_compte AND deleted_to IS NULL;

-- Conserver uniquement la date de la dernière résolution, jamais l'identité précédente.
CREATE TRIGGER retention_idea_resolution BEFORE UPDATE ON lic_idee
FOR EACH ROW SET
    NEW.reservation_resolved_at = CASE
        WHEN OLD.buy_from IS NOT NULL AND (NEW.buy_from IS NULL OR
             (OLD.deleted_to IS NULL AND NEW.deleted_to IS NOT NULL))
            THEN CURRENT_TIMESTAMP
        WHEN NEW.buy_from IS NOT NULL AND OLD.buy_from IS NULL THEN NULL
        ELSE NEW.reservation_resolved_at END,
    NEW.buy_from = IF(OLD.deleted_to IS NULL AND NEW.deleted_to IS NOT NULL, NULL, NEW.buy_from);

CREATE TRIGGER retention_list_resolution AFTER UPDATE ON lic_liste
FOR EACH ROW UPDATE lic_idee SET buy_from = NULL
WHERE id_liste = NEW.id AND buy_from IS NOT NULL
  AND OLD.deleted_to IS NULL AND NEW.deleted_to IS NOT NULL;
