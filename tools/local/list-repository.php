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
$repository = new App\Repository\AccessibleListRepository($pdo);
$ids = static function (array $lists): array {
    return array_map(static fn(array $list): int => (int) $list['id'], $lists);
};
$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$access = new App\Repository\ListAccessRepository($pdo);
$publicLink = str_repeat('2', 32);
try {
    $access->find($publicLink, 7, true);
    throw new RuntimeException('Deleted account obtained public access');
} catch (RuntimeException $error) {
    if ($error->getMessage() !== 'Lecture indisponible.' || $pdo->inTransaction()) {
        throw $error;
    }
}

$pdo->beginTransaction();
try {
    $assert($ids($repository->findForAccount(1)) === [1, 3, 2], 'Owner lists changed');
    $assert($ids($repository->findForAccount(2)) === [1, 2], 'Reader lists changed');
    $assert($ids($repository->findForAccount(4)) === [1, 2], 'Moderator lists changed');
    $assert($ids($repository->findForAccount(6)) === [2], 'Public lists changed');
    $pdo->exec("INSERT INTO lic_autorisation(id_compte,id_liste,type) VALUES
        (2,1,'lecteur'),(3,1,'proprietaire'),(7,1,'proprietaire'),(1,1,'lecteur'),(4,1,'lecteur')");
    $assert($access->find(str_repeat('1', 32), 1)['droit'] === 'proprietaire', 'Owner priority changed');
    $assert($access->find(str_repeat('1', 32), 4)['droit'] === 'moderateur', 'Moderator priority changed');
    $reservations = new App\Repository\ReservationRepository($pdo);
    $assert(!$reservations->change(1, str_repeat('1', 32), 1, true), 'Owner could reserve as reader');
    $assert(!$reservations->change(1, str_repeat('1', 32), 4, true), 'Moderator could reserve as reader');
    $assert($reservations->change(1, str_repeat('1', 32), 2, true), 'Reader could not reserve');
    $assert($access->find(str_repeat('3', 32), 2) === false, 'Private list visible to reader');
    $assert($access->find($publicLink, 6)['droit'] === null, 'Public access changed');
    $assert($ids($repository->findForAccount(2)) === [1, 2], 'Duplicate list returned');
    $owners = $repository->findOwners(1);
    $assert(array_column($owners, 'prenom') === ['Owner', 'Second'], 'Owner ordering or deletion changed');
    $ideas = new App\Repository\IdeaViewRepository($pdo);
    $ownerIdeas = array_column($ideas->findForList(1, 'proprietaire'), null, 'id');
    $readerIdeas = array_column($ideas->findForList(1, 'lecteur'), null, 'id');
    $assert($ownerIdeas[2]['buy_from'] === null && (int) $readerIdeas[2]['buy_from'] === 2, 'Reservation privacy changed');
    $assert($ideas->findReserver(2)['prenom'] === 'Reader', 'Reserver lookup changed');
    $pdo->exec('UPDATE lic_idee SET deleted_to=NOW() WHERE id=2');
    $assert(count($ideas->findForList(1, 'lecteur')) === 1, 'Deleted idea visible');
    $pdo->exec('UPDATE lic_liste SET deleted_to=NOW() WHERE id=1');
    $assert($ids($repository->findForAccount(1)) === [3, 2], 'Deleted list visible');
} finally {
    $pdo->rollBack();
}
echo "OK MariaDB: accessible lists, visibility, owners and soft deletion\n";
