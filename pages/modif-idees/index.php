<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');
include('../../scripts/mail/index.php');

$accountId = require_account($_SESSION['id_compte'] ?? null);

$edition = isset($_GET['idee']);
$suppression = isset($_POST['delete']);
$ecriture = \App\Http\RequestValidation::isPost($_SERVER);
$erreurChamps = false;
if (!\App\Http\RequestValidation::ideaTarget($_GET, $_POST, $ecriture)) {
    http_response_code(400);
    exit();
}

if ($ecriture && !$suppression) {
    $lienIdea = $_POST['Lien'] ?? '';
    $erreurChamps = !\App\Http\RequestValidation::ideaFields($_POST);
    if (!$erreurChamps) {
        $nom = htmlentities($_POST['Nom']);
        $commentaire = htmlentities($_POST['Commentaire']);
        $lien = htmlentities(trim($lienIdea));
        $prix = htmlentities($_POST['Prix']);
    }
}

$service = new \App\Service\IdeaEditService($bdd, new \App\Repository\IdeaEditRepository($bdd));
$result = $service->process($accountId, $_GET['idee'] ?? $_GET['liste'], $edition, $ecriture && !$erreurChamps, $suppression, array(
    'name' => $nom ?? '', 'comment' => $commentaire ?? '', 'link' => $lien ?? '', 'price' => $prix ?? '',
    'bought' => isset($_POST['Achat']) ? 1 : 0, 'reserve' => isset($_POST['AchatFrom'])
));
if (!$result) {
    header('Location: https://family.matthieudevilliers.fr/pages/erreur/403.php');
    exit();
}
$donnee = $result['idea'];
$destinataire = $result['recipient'];
if ($ecriture && !$erreurChamps) {
    $lienListe = rawurlencode($donnee['partage']);
    // Même message pour toutes les actions, avec ou sans réservataire : aucun canal latéral.
    $_SESSION['idea_result'] = 'Action enregistrée. Les éventuels courriels sont traités séparément ; les envois non confirmés sont conservés pour reprise ou rapprochement.';
    if ($result['mailId'] !== null) {
        try {
            $mailer = new \App\Service\NotificationMailer(\Closure::fromCallable('envoiMail'), \Closure::fromCallable('safe_output'));
            (new \App\Service\MailOutbox($bdd))->deliver($result['mailId'], $mailer);
        } catch (\Throwable $error) { error_log('Courriel conservé pour rapprochement.'); }
    }
    header('Location: https://family.matthieudevilliers.fr/pages/idees/?liste=' . $lienListe);
    exit();
}
$controller = new \App\Controller\IdeaFormController();
$form = $controller->prepare($donnee, $edition, $accountId);
$donnees = $form['data'];
if ($erreurChamps) {
    http_response_code(400);
    foreach (['Nom' => 'nom', 'Commentaire' => 'commentaire', 'Lien' => 'lien', 'Prix' => 'price'] as $champ => $cle) {
        $donnees[$cle] = is_string($_POST[$champ] ?? null) ? htmlentities($_POST[$champ]) : '';
    }
    $nomInvalide = !\App\Support\Validation::text($_POST['Nom'] ?? null);
    $lienInvalide = !is_string($lienIdea) || ($lienIdea !== '' && !\App\Support\Validation::httpUrl($lienIdea));
    if ($form['isOwner']) {
        $donnees['is_buy'] = ($_POST['Achat'] ?? null) === '1';
    } elseif (!$donnees['is_buy'] && !$form['reservedByOther']) {
        $form['reservedByMe'] = ($_POST['AchatFrom'] ?? null) === '1';
    }
}

require __DIR__ . '/../../templates/modif-idees/index.php';
