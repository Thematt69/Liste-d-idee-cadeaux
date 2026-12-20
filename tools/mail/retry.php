<?php
// CLI uniquement ; lancement sur cible soumis a autorisation operationnelle.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(); }
require __DIR__ . '/../../build/phase3-vendor/autoload.php';
require __DIR__ . '/../../scripts/config/index.php';
require __DIR__ . '/../../scripts/mail/index.php';
$config = private_configuration()['database'];
$bdd = new PDO('mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';dbname=' . $config['name'] . ';charset=utf8mb4', $config['user'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$mailer = new App\Service\NotificationMailer(Closure::fromCallable('envoiMail'), static fn($value) => htmlspecialchars(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
echo (new App\Service\MailOutbox($bdd))->retryPending($mailer) . " courriel(s) confié(s) au transport.\n";
