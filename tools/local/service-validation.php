<?php

require __DIR__ . '/../../src/Support/Validation.php';
require __DIR__ . '/../../src/Security/ListPermissions.php';
require __DIR__ . '/../../src/Repository/ListManagementRepository.php';
require __DIR__ . '/../../src/Service/ListCreationService.php';
require __DIR__ . '/../../src/Service/ListUpdateService.php';

$database = new class extends PDO {
    public function __construct()
    {
    }

    public function beginTransaction(): bool
    {
        throw new LogicException('Invalid input reached the database.');
    }
};
$lists = new App\Repository\ListManagementRepository($database);
$create = new App\Service\ListCreationService($database, $lists);
$update = new App\Service\ListUpdateService($database, $lists);
$invalidCalls = [
    static fn() => $create->create('Liste', 'unknown', 1, null),
    static fn() => $create->create('Liste', 'public', 1, '0'),
    static fn() => $update->update('link', 1, 1, ' ', 'public'),
    static fn() => $update->share('link', 1, 1, 'role', '2', 'proprietaire'),
    static fn() => $update->share('link', 1, 1, 'remove', 'invalid'),
    static fn() => $update->share('link', 1, 1, 'add', 'invalid'),
];
foreach ($invalidCalls as $call) {
    try {
        $call();
    } catch (InvalidArgumentException $error) {
        continue;
    }
    throw new RuntimeException('Invalid service input accepted.');
}
echo "OK service validation before database access\n";
