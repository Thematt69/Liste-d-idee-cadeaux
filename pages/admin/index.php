<?php
include('../../scripts/session/index.php');
include('../../scripts/verif/index.php');
include('../../scripts/mail/index.php');
$accountId = require_account($_SESSION['id_compte'] ?? null);
$notifications = new \App\Repository\AdminNotificationRepository($bdd);
if (!is_administrator($_SESSION['fonction'] ?? null)) {
    header('Location: https://family.matthieudevilliers.fr/pages/listes/');
    exit();
}
$alert = false;
$info = $_SESSION['admin_result'] ?? false;
unset($_SESSION['admin_result']);
$values = ['Titre' => '', 'Message' => '', 'Comptes' => ['tous']];
$now = time();
$forms = array_filter($_SESSION['admin_forms'] ?? [], static fn (int $until): bool => $until > $now);
$submission = '';
if (\App\Http\RequestValidation::isPost($_SERVER)) {
    foreach (['Titre', 'Message'] as $field) $values[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
    $values['Comptes'] = is_array($_POST['Comptes'] ?? null) ? array_values(array_filter($_POST['Comptes'], 'is_string')) : [];
    $submission = is_string($_POST['submission'] ?? null) ? $_POST['submission'] : '';
    if (!isset($forms[$submission])) {
        http_response_code(400);
        $alert = 'Ce formulaire a expiré. Vérifiez vos saisies avant de les envoyer à nouveau.';
    } elseif (!\App\Http\RequestValidation::adminNotification($_POST)) {
        http_response_code(400);
        $alert = 'Vérifiez les destinataires (Tous seul, ou des comptes individuels), le titre (1 à 255 caractères) et le message (1 à 65 535 octets UTF-8).';
    } else {
        try {
            $service = new \App\Service\AdminNotificationService($bdd, $notifications);
            $result = $service->create($accountId, $_POST['Comptes'], $_POST['Comptes'] === ['tous'], $values['Titre'], $values['Message'], $submission);
            if ($result['status'] === 403) {
                http_response_code(403);
                exit();
            }
            if ($result['status'] !== 200) {
                http_response_code(400);
                $alert = 'Un destinataire est indisponible. Vérifiez votre sélection.';
            } else {
                $mailer = new \App\Service\NotificationMailer(\Closure::fromCallable('envoiMail'), \Closure::fromCallable('safe_output'));
                $ok = true;
                foreach ($result['mailIds'] as $mailId) {
                    try { $ok = (new \App\Service\MailOutbox($bdd))->deliver($mailId, $mailer) && $ok; }
                    catch (\Throwable $error) { $ok = false; error_log('Courriel en attente de rapprochement.'); }
                }
                $_SESSION['admin_result'] = $ok ? 'Notifications enregistrées. Les courriels sont traités séparément ; une soumission déjà enregistrée n’est pas renvoyée.' : 'Notifications enregistrées. Certains courriels restent en attente de reprise ou de rapprochement.';
                header('Location: https://family.matthieudevilliers.fr/pages/admin/', true, 303);
                exit();
            }
        } catch (\Throwable $error) {
            http_response_code(503);
            $alert = 'Enregistrement indisponible. Vos saisies sont conservées ; réessayez avec ce formulaire.';
        }
    }
}
if (!isset($forms[$submission])) {
    $forms = array_slice($forms, -31, null, true);
    $submission = bin2hex(random_bytes(32));
    $forms[$submission] = $now + 3600;
}
$_SESSION['admin_forms'] = $forms;
try {
    $comptes = $notifications->activeAccounts();
} catch (\Throwable $error) {
    $comptes = [];
    http_response_code(503);
    $alert = 'Destinataires temporairement indisponibles. Vos saisies sont conservées ; réessayez plus tard.';
}
require __DIR__ . '/../../templates/admin/index.php';
