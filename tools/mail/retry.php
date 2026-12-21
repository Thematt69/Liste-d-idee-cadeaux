<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

ini_set('display_errors', '0');
ini_set('log_errors', '0');
ini_set('zend.exception_ignore_args', '1');
ini_set('mail.log', '');
set_error_handler(static function (int $severity): bool {
    if (error_reporting() & $severity) {
        throw new RuntimeException('Erreur du worker de courriels.');
    }
    return true;
});

try {
    if (ini_get('mail.log')) {
        throw new RuntimeException('Journalisation du transport PHP active.');
    }
    require __DIR__ . '/../../build/phase3-vendor/autoload.php';
    require __DIR__ . '/../../scripts/config/index.php';
    require __DIR__ . '/../../scripts/output/index.php';
    require __DIR__ . '/../../scripts/mail/index.php';
    $config = private_configuration()['database'];
    $database = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['name']),
        $config['user'], $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $mailer = new App\Service\NotificationMailer(Closure::fromCallable('transmettreMail'), Closure::fromCallable('safe_output'));
    echo (new App\Service\MailOutbox($database))->retryPending($mailer) . " courriel(s) confié(s) au transport.\n";
} catch (Throwable) {
    fwrite(STDERR, "Échec de la reprise des courriels.\n");
    exit(1);
}
