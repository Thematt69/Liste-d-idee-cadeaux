<?php

require __DIR__ . '/../../build/phase3-vendor/autoload.php';
require __DIR__ . '/../../scripts/config/index.php';

$config = private_configuration()['database'];
if ([$config['host'], $config['port'], $config['user'], $config['name']] !== ['db', 3306, 'lic_app', 'lic_dev']) {
    throw new RuntimeException('Unexpected fixture destination');
}
$pdo = new PDO(
    'mysql:host=db;dbname=lic_dev;charset=utf8mb4',
    'lic_app',
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
);
$repository = new App\Repository\NotificationRepository($pdo);
$pdo->beginTransaction();
try {
    $notifications = $repository->unreadForAccount(1);
    if (count($notifications) !== 1 || $repository->unreadForAccount(2) !== []) {
        throw new RuntimeException('Notification isolation failed');
    }
    $id = $notifications[0]['id'];
    if ($repository->markRead($id, 2) || !$repository->markRead($id, 1)) {
        throw new RuntimeException('Notification acknowledgement failed');
    }
    $stamp = $pdo->prepare("UPDATE lic_notif SET read_at='2020-01-02 12:00:00' WHERE id=?");
    $stamp->execute([$id]);
    $read = $pdo->prepare('SELECT read_at FROM lic_notif WHERE id=?');
    if (!$repository->markRead($id, 1) || $repository->markRead($id, 2) || $repository->unreadForAccount(1) !== []) {
        throw new RuntimeException('Read acknowledgement is not idempotent and owner-scoped');
    }
    $read->execute([$id]);
    if ($read->fetchColumn() !== '2020-01-02 12:00:00') {
        throw new RuntimeException('Read timestamp overwritten');
    }
    $read->closeCursor();
    $delete = $pdo->prepare('UPDATE lic_notif SET deleted_to=CURRENT_TIMESTAMP WHERE id=?');
    $delete->execute([$id]);
    if ($repository->markRead($id, 1) || $repository->markRead(0, 1)) {
        throw new RuntimeException('Deleted or missing notification acknowledged');
    }
} finally {
    $pdo->rollBack();
}
echo "OK MariaDB: notifications isolated and acknowledged once\n";
