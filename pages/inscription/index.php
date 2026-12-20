<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');

if (isset($_SESSION['id_compte'])) {
    header('Location: https://family.matthieudevilliers.fr/pages/listes/');
    exit();
}

$alert = false;

if (isset($_POST['Mail'])) {
    $mail = $_POST['Mail'];
    if (!\App\Http\RequestValidation::registration($_POST)) {
        $alert = 'Informations invalides. Noms : 255 caractères maximum après encodage HTML (accents et symboles compris). Vérifiez les champs et votre acceptation des conditions.';
    } else {
        $service = new \App\Service\RegistrationService(
            $bdd,
            new \App\Repository\AuthenticationRepository($bdd)
        );
        $account = $service->register($_POST['Prénom'], $_POST['Nom'], $mail, $_POST['MDP'], connection_address($_SERVER['REMOTE_ADDR'] ?? null));
        if (!$account) {
            $alert = "L'adresse mail est déjà utilisée !";
        } else {
            renew_account_session($_SESSION, $account['id'], $account['hash']);
            header('Location: https://family.matthieudevilliers.fr/pages/listes/');
            exit();
        }
    }
}

require __DIR__ . '/../../templates/inscription/index.php';
