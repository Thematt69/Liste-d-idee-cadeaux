<?php
require_once __DIR__ . '/../session/index.php';
require_once __DIR__ . '/../../build/phase3-vendor/autoload.php';
require_once __DIR__ . '/../csrf/index.php';
require_once __DIR__ . '/../auth/index.php';
require_once __DIR__ . '/../output/index.php';
require_once __DIR__ . '/../config/index.php';

if (($_SERVER['HTTPS'] ?? '') !== 'on') {
    header('Location: https://family.matthieudevilliers.fr' . $_SERVER['PHP_SELF'], true, 307);
    exit();
}

if (\App\Http\RequestValidation::isPost($_SERVER)
    && !csrf_request_is_valid($_SESSION['csrf_token'] ?? null, $_POST, $_SERVER)) {
    http_response_code(403);
    exit('Requête refusée. Rechargez la page et réessayez.');
}

$database = private_configuration()['database'];
$bdd = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $database['host'], $database['port'], $database['name']),
    $database['user'],
    $database['password'],
    array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false)
);
unset($database);
refresh_session_account(new \App\Repository\AuthenticationRepository($bdd), $_SESSION);
