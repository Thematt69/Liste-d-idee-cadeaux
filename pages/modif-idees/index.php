<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');
include('../../scripts/mail/index.php');

$accountId = require_account($_SESSION['id_compte'] ?? null);

$edition = isset($_GET['idee']);
$suppression = isset($_POST['delete']);
$ecriture = \App\Http\RequestValidation::isPost($_SERVER);
if (!\App\Http\RequestValidation::ideaTarget($_GET, $_POST, $ecriture)) {
    http_response_code(400);
    exit();
}

if ($ecriture && !$suppression) {
    $lienIdea = $_POST['Lien'] ?? '';
    if (!\App\Http\RequestValidation::ideaFields($_POST)) {
        http_response_code(400);
        exit('Informations invalides. Vérifiez les champs et le lien HTTP ou HTTPS.');
    }
    $nom = htmlentities($_POST['Nom']);
    $commentaire = htmlentities($_POST['Commentaire']);
    $lien = htmlentities(trim($lienIdea));
    $prix = htmlentities($_POST['Prix']);
}

$service = new \App\Service\IdeaEditService($bdd, new \App\Repository\IdeaEditRepository($bdd));
$result = $service->process($accountId, $_GET['idee'] ?? $_GET['liste'], $edition, $ecriture, $suppression, array(
    'name' => $nom ?? '', 'comment' => $commentaire ?? '', 'link' => $lien ?? '', 'price' => $prix ?? '',
    'bought' => isset($_POST['Achat']) ? 1 : 0, 'reserve' => isset($_POST['AchatFrom'])
));
if (!$result) {
    header('Location: https://family.matthieudevilliers.fr/pages/erreur/403.php');
    exit();
}
$donnee = $result['idea'];
$destinataire = $result['recipient'];
if ($ecriture) {
    $lienListe = rawurlencode($donnee['partage']);
    if ($destinataire && $destinataire['mail']) {
        $mailer = new \App\Service\NotificationMailer(
            \Closure::fromCallable('envoiMail'),
            \Closure::fromCallable('safe_output')
        );
        if (!$mailer->reservation($destinataire['mail'], $suppression ? $donnee['nom'] : $nom, $donnee['partage'], $suppression)) {
            error_log('Échec de notification de réservation.');
        }
    }
    header('Location: https://family.matthieudevilliers.fr/pages/idees/?liste=' . $lienListe);
    exit();
}
$controller = new \App\Controller\IdeaFormController();
$form = $controller->prepare($donnee, $edition, $accountId);
$donnees = $form['data'];

require __DIR__ . '/../../templates/modif-idees/index.php';
