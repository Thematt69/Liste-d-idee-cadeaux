<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');

$accountId = require_account($_SESSION['id_compte'] ?? null);

$profiles = new \App\Repository\ProfileRepository($bdd);

$alert = false;
$info = false;

if (isset($_POST['Mail'])) {
    $mail = $_POST['Mail'];
    $password = $_POST['MDP'] ?? null;
    $newPassword = $_POST['NewMDP'] ?? '';
    if (!\App\Http\RequestValidation::profile($_POST)) {
        $alert = 'Informations invalides. Noms : 255 caractères maximum après encodage HTML (accents et symboles compris). Vérifiez les champs du formulaire.';
    } elseif ($newPassword === $password) {
        $alert = 'Mots de passe identiques !';
    } else {
        $service = new \App\Service\ProfileService($bdd, $profiles);
        $result = $service->update($accountId, $_POST['Prénom'], $_POST['Nom'], $mail, $password, $newPassword);
        if ($result['error'] !== null) {
            $alert = $result['error'];
        } else {
            if ($result['hash'] !== null) {
                renew_account_session($_SESSION, $accountId, $result['hash']);
            }
            $info = 'Vos informations ont bien été modifiées.';
        }
    }
}

$controller = new \App\Controller\ProfileController($profiles);
$view = $controller->prepare($accountId);

require __DIR__ . '/../../templates/compte/index.php';
