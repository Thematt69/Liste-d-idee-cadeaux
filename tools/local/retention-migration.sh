#!/bin/sh
# Standalone MariaDB container, no network, fresh tmpfs datadir, tools mounted read-only.
set -eu
test "$(stat -f -c %T /var/lib/mysql)" = tmpfs
mkdir -p /tmp/a04
chown mysql:mysql /tmp/a04
mariadb-install-db --user=mysql --datadir=/var/lib/mysql --skip-test-db >/tmp/a04/bootstrap.log
mariadbd --user=mysql --datadir=/var/lib/mysql --skip-networking --socket=/tmp/a04/mysql.sock \
    --pid-file=/tmp/a04/mysql.pid --log-bin=/tmp/a04/changes --binlog-format=ROW >/tmp/a04/server.log 2>&1 &
socket=/tmp/a04/mysql.sock
trap 'mariadb-admin --socket="$socket" -u root shutdown >/dev/null 2>&1 || true' EXIT
for attempt in $(seq 1 50); do
    if mariadb-admin --socket="$socket" -u root ping >/dev/null 2>&1; then break; fi
    sleep 0.2
done
db() { mariadb --socket="$socket" -u root --batch --skip-column-names "$@"; }
db -e 'CREATE DATABASE a04_fictive CHARACTER SET utf8mb4'
db a04_fictive </fixtures/local/schema.sql
for migration in 001_password_reset_tokens 002_identity_security 003_unicode_delivery 004_privacy_limits; do
    db a04_fictive <"/fixtures/migrations/$migration.sql"
done
db a04_fictive <<'SQL'
INSERT INTO lic_compte (id,prenom,nom,motdepasse,mail,created_to)
 VALUES (1,'Zo&eacute;','Fictive','hash fictif','premier@example.invalid','2020-02-01'),
        (2,'Deux','Fictif','hash fictif 2','second@example.invalid','2020-02-01');
INSERT INTO lic_connexion (id,id_compte,connected_to,adresse_ip_v4)
 VALUES (1,1,'2020-02-02','2001:db8:abcd:ef01::1111');
INSERT INTO lic_liste (id,nom,created_to) VALUES (1,'Liste fictive','2020-02-02');
INSERT INTO lic_idee (id,id_liste,nom,buy_from,created_to)
 VALUES (1,1,'Idée réservée',1,'2020-02-03');
INSERT INTO lic_autorisation (id,id_compte,id_liste,type,created_to)
 VALUES (1,1,1,'lecteur','2020-02-03'),(2,2,1,'proprietaire','2020-02-03');
INSERT INTO lic_notif (id,id_compte,titre,message,etat,created_to)
 VALUES (1,1,'Notification historique','Contenu fictif','lu','2020-02-02');
INSERT INTO lic_mail_outbox (id,kind,recipient,payload,state,created_at)
 VALUES (1,'reservation','premier@example.invalid','{}','uncertain','2020-02-02');
INSERT INTO lic_admin_submission VALUES (REPEAT('7',64),1,'2020-02-02');
SQL
projection='SELECT id,HEX(prenom),nom,motdepasse,mail,created_to,deleted_to FROM lic_compte ORDER BY id;
 SELECT * FROM lic_connexion; SELECT * FROM lic_liste; SELECT * FROM lic_autorisation ORDER BY id;
 SELECT id,id_liste,nom,buy_from,created_to,deleted_to FROM lic_idee;
 SELECT id,id_compte,titre,message,etat,created_to FROM lic_notif;
 SELECT id,kind,recipient,payload,state,created_at FROM lic_mail_outbox;
 SELECT token,admin_id,created_at FROM lic_admin_submission;'
db a04_fictive -e "$projection" >/tmp/a04/before
db a04_fictive </fixtures/migrations/005_retention.sql
db a04_fictive -e "$projection" >/tmp/a04/after
cmp /tmp/a04/before /tmp/a04/after
test "$(db a04_fictive -e 'SELECT CONCAT((SELECT COUNT(*) FROM lic_compte WHERE last_activity_at IS NOT NULL),
 (SELECT COUNT(*) FROM lic_notif WHERE read_at IS NOT NULL),
 (SELECT COUNT(*) FROM lic_idee WHERE reservation_resolved_at IS NOT NULL),
 (SELECT COUNT(*) FROM lic_mail_outbox WHERE recipient_account_id IS NOT NULL))')" = 0000
db a04_fictive </fixtures/migrations/006_notification_submissions.sql
db a04_fictive -e "$projection" >/tmp/a04/after-006
cmp /tmp/a04/after /tmp/a04/after-006
test "$(db a04_fictive -e 'SELECT content_format FROM lic_notif WHERE id=1')" = legacy
test "$(db a04_fictive -e 'SELECT COUNT(*) FROM lic_admin_submission WHERE payload_fingerprint IS NULL')" = 1
db a04_fictive -e "UPDATE lic_notif SET content_format='plain-v1' WHERE id=1;
 UPDATE lic_admin_submission SET payload_fingerprint=UNHEX(REPEAT('ab',32));"
projection="$projection
 SELECT id,content_format FROM lic_notif; SELECT token,HEX(payload_fingerprint) FROM lic_admin_submission;"
db a04_fictive -e "$projection" >/tmp/a04/after

# Snapshot antérieur puis segment ROW de transactions arrivées après la copie.
mariadb-dump --socket="$socket" -u root --single-transaction a04_fictive >/tmp/a04/snapshot.sql
db -e 'FLUSH BINARY LOGS'
segment="$(db -e 'SHOW MASTER STATUS' | cut -f1)"
db a04_fictive <<'SQL'
START TRANSACTION;
DELETE FROM lic_autorisation WHERE id=1;
UPDATE lic_idee SET buy_from=NULL WHERE id=1;
DELETE FROM lic_notif WHERE id_compte=1;
DELETE FROM lic_connexion WHERE id_compte=1;
DELETE FROM lic_mail_outbox WHERE id=1;
UPDATE lic_admin_submission SET admin_id=NULL WHERE admin_id=1;
DELETE FROM lic_compte WHERE id=1;
COMMIT;
SQL
db a04_fictive -e "$projection" >/tmp/a04/expected
db -e 'FLUSH BINARY LOGS'
db -e 'DROP DATABASE a04_fictive; CREATE DATABASE a04_fictive CHARACTER SET utf8mb4'
db a04_fictive </tmp/a04/snapshot.sql
db a04_fictive -e "$projection" >/tmp/a04/restored-old
cmp /tmp/a04/after /tmp/a04/restored-old
mariadb-binlog "/tmp/a04/$segment" >/tmp/a04/replay.sql
db a04_fictive </tmp/a04/replay.sql
db a04_fictive -e "$projection" >/tmp/a04/replayed
cmp /tmp/a04/expected /tmp/a04/replayed
test "$(db a04_fictive -e 'SELECT COUNT(*) FROM lic_idee WHERE buy_from IS NULL AND reservation_resolved_at IS NOT NULL')" = 1
echo 'OK migrations 005/006 peuplées, valeurs historiques et restauration de dump suivie de rejeu ROW'
