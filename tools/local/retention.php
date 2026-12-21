<?php

use App\Repository\NotificationRepository;
use App\Service\MailOutbox;
use App\Service\NotificationMailer;
use App\Service\RetentionMaintenance;

require __DIR__ . '/../../build/phase3-vendor/autoload.php';
require __DIR__ . '/../../scripts/config/index.php';
require __DIR__ . '/../../scripts/session/lifetime.php';

$config = private_configuration()['database'];
if ([$config['host'], $config['name'], $config['user']] !== ['db', 'lic_dev', 'lic_app']) {
    throw new RuntimeException('Fixture required');
}
$connect = static fn () => new PDO('mysql:host=db;dbname=lic_dev;charset=utf8mb4', 'lic_app', $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
$db = $connect();
$db->exec("SET time_zone='+00:00'");
$db->exec("SET timestamp=UNIX_TIMESTAMP('2026-12-20 12:00:00')");
date_default_timezone_set('Europe/Paris');
function expectRetention(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
}
$scalar = static fn (string $sql) => $db->query($sql)->fetchColumn();
$count = static fn (string $source): int => (int) $scalar("SELECT COUNT(*) FROM $source");
$maintenance = new RetentionMaintenance($db);

expectRetention(!session_lifetime_expired(['session_started_at' => 1, 'session_seen_at' => 1], 86400), 'session idle before');
expectRetention(session_lifetime_expired(['session_started_at' => 1, 'session_seen_at' => 1], 86401), 'session idle limit');
expectRetention(!session_lifetime_expired(['session_started_at' => 1, 'session_seen_at' => 2591999], 2592000), 'session absolute before');
expectRetention(session_lifetime_expired(['session_started_at' => 1, 'session_seen_at' => 2592000], 2592001), 'session absolute limit');
expectRetention(session_lifetime_expired(['id_compte' => 1], 86400), 'undated session invalidated');

$db->exec("INSERT INTO lic_compte (id, prenom, nom, motdepasse, mail, last_activity_at) VALUES
    (4001,'A','Fictif','fixture','erasable@example.invalid',CURRENT_TIMESTAMP - INTERVAL 36 MONTH),
    (4002,'B','Fictif','fixture','coowner@example.invalid',NULL),
    (4003,'C','Fictif','fixture','unrelated@example.invalid',CURRENT_TIMESTAMP - INTERVAL 36 MONTH + INTERVAL 1 SECOND)");
$db->exec("INSERT INTO lic_liste (id, nom, deleted_to) VALUES
    (4001,'Partagée',NULL),(4002,'Retirée','2026-11-20 13:00:00'),
    (4003,'Trop récente','2026-11-20 13:00:01'),
    (4004,'Dépendance récente','2026-11-20 13:00:00'),
    (4005,'Droit résiduel','2026-11-20 13:00:00'),(4006,'Propriétaire unique',NULL)");
$db->exec("INSERT INTO lic_autorisation (id_compte,id_liste,type) VALUES
    (4001,4001,'proprietaire'),(4002,4001,'proprietaire'),(4002,4005,'proprietaire'),(4001,4006,'proprietaire')");
$db->exec("INSERT INTO lic_idee (id,id_liste,nom,buy_from,deleted_to) VALUES
    (4001,4001,'Active',4001,NULL),(4002,4002,'Enfant actif historiquement',4002,NULL),
    (4003,4003,'Enfant récent',NULL,NULL),(4004,4004,'Supprimée récemment',4002,CURRENT_TIMESTAMP - INTERVAL 1 DAY),
    (4005,4005,'Relation à vérifier',NULL,NULL),(4006,4001,'Idée à terme',4001,'2026-11-20 13:00:00'),
    (4007,4001,'Idée juste avant terme',NULL,'2026-11-20 13:00:01')");
$db->exec("INSERT INTO lic_connexion (id,id_compte,connected_to,adresse_ip_v4) VALUES
    (4001,4002,CURRENT_TIMESTAMP - INTERVAL 6 MONTH,'2001:db8:abcd:ef01::1234'),
    (4002,4002,CURRENT_TIMESTAMP - INTERVAL 6 MONTH + INTERVAL 1 SECOND,'Introuvable')");
$db->exec("INSERT INTO lic_notif (id,id_compte,titre,message,etat,created_to,read_at) VALUES
    (4001,4002,'Lue','Fixture','lu',CURRENT_TIMESTAMP - INTERVAL 180 DAY,CURRENT_TIMESTAMP - INTERVAL 90 DAY),
    (4002,4002,'Récente','Fixture','lu',CURRENT_TIMESTAMP - INTERVAL 180 DAY,CURRENT_TIMESTAMP - INTERVAL 90 DAY + INTERVAL 1 SECOND),
    (4003,4002,'Historique','Fixture','lu',CURRENT_TIMESTAMP - INTERVAL 180 DAY,NULL),
    (4004,4002,'Non lue','Fixture','non-lu',CURRENT_TIMESTAMP - INTERVAL 180 DAY,NULL),
    (4005,4002,'Encore utile','Fixture','non-lu',CURRENT_TIMESTAMP - INTERVAL 180 DAY + INTERVAL 1 SECOND,NULL)");
$db->exec("INSERT INTO lic_admin_submission (token,admin_id,created_at) VALUES
    (REPEAT('7',64),4001,CURRENT_TIMESTAMP - INTERVAL 90 DAY),
    (REPEAT('8',64),4001,CURRENT_TIMESTAMP - INTERVAL 90 DAY + INTERVAL 1 SECOND)");
$db->exec("INSERT INTO lic_mail_outbox (id,kind,recipient,payload,state,created_at,sent_at,recipient_account_id) VALUES
    (4001,'reservation','unused@example.invalid','{}','sent',CURRENT_TIMESTAMP - INTERVAL 31 DAY,CURRENT_TIMESTAMP - INTERVAL 30 DAY,NULL),
    (4002,'reservation','unused@example.invalid','{}','sent',CURRENT_TIMESTAMP - INTERVAL 31 DAY,CURRENT_TIMESTAMP - INTERVAL 30 DAY + INTERVAL 1 SECOND,NULL),
    (4003,'reservation','previous@example.invalid','{}','uncertain',CURRENT_TIMESTAMP - INTERVAL 7 DAY,NULL,4001),
    (4004,'reservation','erasable@example.invalid','{}','sending',CURRENT_TIMESTAMP - INTERVAL 7 DAY,NULL,NULL),
    (4005,'reservation','unused@example.invalid','{}','pending',CURRENT_TIMESTAMP - INTERVAL 7 DAY,NULL,NULL)");
$db->exec("INSERT INTO lic_password_reset (token_hash,id_compte,expires_at) VALUES
    (REPEAT('7',64),4001,UTC_TIMESTAMP()),(REPEAT('8',64),4001,UTC_TIMESTAMP() + INTERVAL 1 SECOND)");
$db->exec("INSERT INTO lic_auth_limit (purpose,source,attempts,expires_at) VALUES
    ('login',UNHEX('C0000201'),30,UTC_TIMESTAMP()),('login',UNHEX('C0000202'),30,UTC_TIMESTAMP() + INTERVAL 1 SECOND)");

$preview = $maintenance->run();
foreach (['listes'=>1, 'listes_a_revoir'=>1, 'idees'=>2, 'connexions'=>1, 'jetons_expires'=>1,
    'quotas_expires'=>1, 'notifications_lues'=>1, 'notifications_non_lues'=>1, 'courriels_transmis'=>1, 'cles_admin'=>1] as $category => $expected) {
    expectRetention($preview[$category] === $expected, 'seuil ' . $category);
}
expectRetention($preview['comptes_a_revoir'] >= 1 && $preview['lectures_non_datees'] >= 1
    && $preview['courriels_a_revoir'] >= 3, 'revues');
expectRetention($count('lic_liste WHERE id=4002') === 1 && $count('lic_idee WHERE id=4006') === 1, 'dry run');

$other = $connect();
$other->query("SELECT GET_LOCK(CONCAT('lic:maintenance:',DATABASE()),0)")->closeCursor();
try {
    $maintenance->run(true);
    throw new LogicException('Overlapping maintenance accepted');
} catch (RuntimeException $error) {
    expectRetention($error->getMessage() === 'Maintenance concurrente.', 'advisory lock');
}
$other->query("SELECT RELEASE_LOCK(CONCAT('lic:maintenance:',DATABASE()))")->closeCursor();

// Contrainte supplémentaire fictive : vérifier le rollback après les premières suppressions.
$db->exec('CREATE TABLE lot4_rollback (id INT PRIMARY KEY, FOREIGN KEY (id) REFERENCES lic_connexion(id)) ENGINE=InnoDB');
try {
    $db->exec('INSERT INTO lot4_rollback VALUES (4001)');
    try {
        $maintenance->run(true);
        throw new LogicException('Integrity error ignored');
    } catch (PDOException $error) {
        expectRetention($error->getCode() === '23000', 'FK forced rollback');
    }
    expectRetention($maintenance->run() === $preview, 'full rollback also releases lock');
} finally {
    $db->exec('DROP TABLE lot4_rollback');
}
expectRetention($maintenance->run(true) === $preview, 'apply matches simulation');
expectRetention($count('lic_compte WHERE id=4001') === 1, 'inactive account never erased by maintenance');
expectRetention($count("lic_connexion WHERE id=4002 AND adresse_ip_v4='Introuvable'") === 1, 'recent connection preserved');
expectRetention($count('lic_idee WHERE id BETWEEN 4001 AND 4007') === 5 && $count('lic_liste WHERE id=4004') === 1, 'dependencies and horizons');
expectRetention($count('lic_notif WHERE id BETWEEN 4001 AND 4005') === 3, 'historic undated notice kept');
expectRetention($maintenance->run(true)['idees'] === 0, 'idempotent maintenance');
$notifications = new NotificationRepository($db);
expectRetention($notifications->markRead(4005,4002) && $notifications->markRead(4005,4002)
    && $scalar('SELECT read_at FROM lic_notif WHERE id=4005') === '2026-12-20 12:00:00', 'first read only');

expectRetention($maintenance->eraseAccount(4001, true) === ['transfert_requis'=>1], 'sole owner blocks erasure');
$db->exec("INSERT INTO lic_autorisation (id_compte,id_liste,type) VALUES (4002,4006,'proprietaire')");
expectRetention($maintenance->eraseAccount(4001, true) === ['rapprochement_requis'=>1], 'in flight handoff blocks erasure');
$mailer = new NotificationMailer(static function () { throw new LogicException('Unexpected transport'); }, static fn ($value) => $value);
expectRetention(!(new MailOutbox($db))->deliver(4005, $mailer), 'case at 7 days not retried');
expectRetention($scalar('SELECT state FROM lic_mail_outbox WHERE id=4005') === 'pending', 'old task remains for review');

// Snapshot of the affected rows in the isolated database, then commit changes
// that an older restore must not undo.
$db->exec("UPDATE lic_mail_outbox SET state='uncertain' WHERE id=4004");
$db->exec("INSERT INTO lic_autorisation (id_compte,id_liste,type) VALUES (4003,4001,'lecteur')");
$snapshot = [
    'lic_compte' => 'id=4001',
    'lic_autorisation' => 'id_liste=4001 AND id_compte IN (4001,4003) OR id_liste=4006 AND id_compte=4001',
    'lic_mail_outbox' => 'id IN (4003,4004)',
    'lic_password_reset' => 'id_compte=4001',
];
foreach ($snapshot as $table => $where) {
    $db->exec("CREATE TEMPORARY TABLE backup_$table AS SELECT * FROM $table WHERE $where");
}
$erasure = $maintenance->eraseAccount(4001);
expectRetention($erasure['compte'] === 1 && $erasure['courriels'] === 2, 'recipient id and legacy address');
expectRetention($maintenance->eraseAccount(4001, true) === $erasure, 'transactional erasure');
$revoke = 'DELETE FROM lic_autorisation WHERE id_compte=4003 AND id_liste=4001';
$db->exec($revoke);
// Restore the older state on the fixture. The second execution models the
// committed operations to replay; this is not a test of hosting binlog access.
foreach (array_keys($snapshot) as $table) {
    $db->exec("INSERT INTO $table SELECT * FROM backup_$table");
}
$db->exec('UPDATE lic_idee SET buy_from=4001 WHERE id=4001');
$db->exec("UPDATE lic_admin_submission SET admin_id=4001 WHERE token=REPEAT('8',64)");
expectRetention($count('lic_compte WHERE id=4001') === 1
    && $count('lic_autorisation WHERE id_compte=4003 AND id_liste=4001') === 1, 'old backup resurrects erased account and revoked access');
expectRetention($maintenance->eraseAccount(4001, true) === $erasure, 'replay erasure against restored snapshot');
$db->exec($revoke);
expectRetention($count('lic_autorisation WHERE id_compte=4003 AND id_liste=4001') === 0, 'revocation survives restoration');
expectRetention($maintenance->eraseAccount(4001, true) === ['compte'=>0], 'erasure replay idempotent');
expectRetention($count('lic_autorisation WHERE id_compte=4002 AND id_liste IN (4001,4006)') === 2, 'coproprietaires');
expectRetention($count('lic_idee WHERE id=4001 AND buy_from IS NULL AND reservation_resolved_at IS NOT NULL') === 1, 'reservation resolved without attribution');
expectRetention($count("lic_admin_submission WHERE token=REPEAT('8',64) AND admin_id IS NULL") === 1, 'anti-replay witness unlinked, not removed');
$db->exec("INSERT INTO lic_liste (id,nom) VALUES (4008,'Suppression métier')");
$db->exec("INSERT INTO lic_idee (id,id_liste,nom,buy_from) VALUES (4008,4008,'Réservée',4003)");
$db->exec("UPDATE lic_liste SET deleted_to=CURRENT_TIMESTAMP WHERE id=4008");
expectRetention($count('lic_idee WHERE id=4008 AND buy_from IS NULL AND reservation_resolved_at IS NOT NULL') === 1, 'business list removal resolves reservations');
$db->exec("INSERT INTO lic_password_reset (token_hash,id_compte,expires_at) VALUES
    (REPEAT('9',64),4002,UTC_TIMESTAMP() + INTERVAL 30 MINUTE)");
$afterReplay = $maintenance->afterReplay();
expectRetention($count('lic_mail_outbox WHERE id=4005 AND state="pending"') === 1, 'restore dry run');
expectRetention($maintenance->afterReplay(true) === $afterReplay, 'quarantine and invalidate old tokens');
expectRetention($count('lic_password_reset') === 0 && $count('lic_mail_outbox WHERE id=4005 AND state="uncertain"') === 1
    && $count('lic_mail_outbox WHERE id=4002 AND state="sent"') === 1, 'no mail rearmed');
expectRetention($maintenance->afterReplay(true) === ['jetons_invalides'=>0,'courriels_isoles'=>0], 'restore maintenance idempotent');

echo "OK lot 4 : seuils, simulation, intégrité, rollback, verrou, effacement et quarantaine après rejeu\n";
