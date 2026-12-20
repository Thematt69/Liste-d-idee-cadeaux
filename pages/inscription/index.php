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
    } elseif (!(new \App\Security\AttemptLimiter($bdd))->allow('registration', connection_address($_SERVER['REMOTE_ADDR'] ?? null))) {
        http_response_code(429);
        header('Retry-After: 900');
        $alert = 'Trop de demandes. Réessayez dans 15 minutes.';
    } else {
        $service = new \App\Service\RegistrationService(
            $bdd,
            new \App\Repository\AuthenticationRepository($bdd)
        );
        $account = $service->register($_POST['Prénom'], $_POST['Nom'], $mail, $_POST['MDP'], connection_address($_SERVER['REMOTE_ADDR'] ?? null));
        if (!$account) {
            $alert = "Création indisponible avec ces informations. Vérifiez vos saisies ou utilisez la récupération d’accès.";
        } else {
            renew_account_session($_SESSION, $account['id'], $account['hash']);
            header('Location: https://family.matthieudevilliers.fr/pages/listes/');
            exit();
        }
    }
}

require __DIR__ . '/../../templates/inscription/index.php';
