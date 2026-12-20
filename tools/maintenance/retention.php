<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$mode = 'retention';
$accountId = null;
$apply = false;
foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--apply' && !$apply) {
        $apply = true;
    } elseif ($mode === 'retention' && in_array($argument, ['--expirations', '--after-replay'], true)) {
        $mode = $argument;
    } elseif ($mode === 'retention' && str_starts_with($argument, '--erase=')
        && ($accountId = filter_var(substr($argument, 8), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ])) !== false) {
        $mode = '--erase';
    } else {
        fwrite(STDERR, "Usage : retention.php [--expirations | --erase=ID | --after-replay] [--apply]\n");
        exit(2);
    }
}

ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');
try {
    require __DIR__ . '/../../build/phase3-vendor/autoload.php';
    require __DIR__ . '/../../scripts/config/index.php';
    $config = private_configuration()['database'];
    $database = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['name']),
        $config['user'], $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $maintenance = new App\Service\RetentionMaintenance($database);
    $counts = match ($mode) {
        '--erase' => $maintenance->eraseAccount($accountId, $apply),
        '--after-replay' => $maintenance->afterReplay($apply),
        default => $maintenance->run($apply, $mode === '--expirations'),
    };
    echo json_encode(['utc' => gmdate(DATE_ATOM), 'mode' => $mode, 'simulation' => !$apply, 'comptages' => $counts],
        JSON_THROW_ON_ERROR) . PHP_EOL;
    exit(isset($counts['transfert_requis']) || isset($counts['dernier_administrateur'])
        || isset($counts['rapprochement_requis']) ? 3 : 0);
} catch (Throwable $error) {
    // Sans SQL, adresse, cible, identifiant, contenu ou configuration.
    fwrite(STDERR, gmdate(DATE_ATOM) . " Échec de la maintenance : " . get_class($error) . PHP_EOL);
    exit(1);
}
