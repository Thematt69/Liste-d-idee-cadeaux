<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');
include('../../scripts/mail/index.php');

$accountId = require_account($_SESSION['id_compte'] ?? null);
if (!is_administrator($_SESSION['fonction'] ?? null)) {
    header('Location: https://family.matthieudevilliers.fr/pages/listes/');
    exit();
}

$notifications = new \App\Repository\AdminNotificationRepository($bdd);

$alert = false;
$info = false;

if (\App\Http\RequestValidation::isPost($_SERVER)) {
    $ids = $_POST['Comptes'] ?? null;
    $tous = $ids === array('tous');
    if (!\App\Http\RequestValidation::adminNotification($_POST)) {
        http_response_code(400);
        exit('Destinataires ou contenu invalides.');
    }

    $service = new \App\Service\AdminNotificationService($bdd, $notifications);
    $result = $service->create($accountId, $ids, $tous, $_POST['Titre'], $_POST['Message']);
    if ($result['status'] !== 200) {
        http_response_code($result['status']);
        exit($result['status'] === 400 ? 'Destinataire indisponible.' : '');
    }
    $mailer = new \App\Service\NotificationMailer(
        \Closure::fromCallable('envoiMail'),
        \Closure::fromCallable('safe_output')
    );
    if (!$service->sendEmails($result['accounts'], $_POST['Titre'], $_POST['Message'], $mailer)) {
        $alert = 'Notifications enregistrées, mais au moins un courriel n’a pas pu être envoyé.';
    } else {
        $info = 'Les notifications ont bien été envoyées.';
    }
}

$comptes = $notifications->activeAccounts();
require __DIR__ . '/../../templates/admin/index.php';
