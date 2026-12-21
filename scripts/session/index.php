<?php

require_once __DIR__ . '/lifetime.php';

// Les pages n'affichent ni exception PDO, ni paramètres, ni trace technique.
ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');
set_exception_handler(static function (Throwable $error) {
    error_log('Échec de la requête : ' . get_class($error));
    if (!headers_sent()) {
        http_response_code(503);
        header('Cache-Control: no-store');
    }
    exit('Service temporairement indisponible.');
});

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', '1');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '86400');
    if (!session_start()) {
        throw new RuntimeException('Session indisponible.');
    }
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    throw new RuntimeException('Session indisponible.');
}

$sessionNow = time();
if (session_lifetime_expired($_SESSION, $sessionNow)) {
    // Une ancienne session non datée n'est pas prolongée par la mise à jour.
    if ($_SESSION !== [] && !session_regenerate_id(true)) {
        throw new RuntimeException('Renouvellement de session impossible.');
    }
    $_SESSION = ['session_started_at' => $sessionNow];
}
$_SESSION['session_seen_at'] = $sessionNow;
unset($sessionNow);
