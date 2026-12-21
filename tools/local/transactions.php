<?php
// Exécuté par checks.sh dans sa propre base jetable, jamais par le serveur.
require __DIR__ . '/../../scripts/config/index.php';
$config = private_configuration()['database'];
if ([$config['host'], $config['name'], $config['user']] !== ['db', 'lic_dev', 'lic_app']) {
    throw new RuntimeException('Unexpected fixture database');
}
$connect = static fn() => new PDO('mysql:host=db;dbname=lic_dev;charset=utf8mb4', 'lic_app',
    $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$first = $connect();
$second = $connect();
$second->exec('SET SESSION innodb_lock_wait_timeout=1');
$first->beginTransaction();
try {
    $first->exec("UPDATE lic_idee SET nom='Local pending' WHERE id=1");
    if ($second->query('SELECT nom FROM lic_idee WHERE id=1')->fetchColumn() !== 'Puzzle') {
        throw new RuntimeException('Uncommitted change visible');
    }
    try {
        $second->exec("UPDATE lic_idee SET nom='Local conflict' WHERE id=1");
        throw new RuntimeException('Expected row lock');
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) !== 1205) {
            throw $e;
        }
    }
} finally {
    $first->rollBack();
}
if ($second->query('SELECT nom FROM lic_idee WHERE id=1')->fetchColumn() !== 'Puzzle') {
    throw new RuntimeException('Rollback failed');
}
echo "OK MariaDB: isolated reads, row lock and rollback\n";
