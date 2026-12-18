<?php
require_once __DIR__ . '/../csrf/index.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !csrf_request_is_valid()) {
    http_response_code(403);
    exit('Requête refusée. Rechargez la page et réessayez.');
}

if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
    header('Location: https://family.matthieudevilliers.fr' . $_SERVER['PHP_SELF'], true, 307);
    exit();
}

require_once __DIR__ . '/../config/index.php';
require_once __DIR__ . '/../observability/index.php';
try {
    $database = app_configuration()->database();
    $bdd = new PDO(
        'mysql:host=' . $database['host'] . ';port=' . $database['port'] . ';dbname=' . $database['name'] . ';charset=utf8mb4',
        $database['user'],
        $database['password'],
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci')
    );
    unset($database);
} catch (Throwable $e) {
    app_report_error($e, 'bootstrap.database');
    http_response_code(503);
    exit('Service temporairement indisponible.');
}

require_once __DIR__ . '/../auth/index.php';
try {
    refresh_session_account($bdd);
} catch (Throwable $e) {
    app_report_error($e, 'bootstrap.identity');
    http_response_code(503);
    exit('Service temporairement indisponible.');
}

require_once __DIR__ . '/../output/index.php';
