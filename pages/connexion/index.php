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
    $password = $_POST['MDP'] ?? null;
    $alert = 'Adresse mail ou mot de passe incorrect !';
    $allowed = (new \App\Security\AttemptLimiter($bdd))->allow('login', connection_address($_SERVER['REMOTE_ADDR'] ?? null));
    if (!$allowed) {
        http_response_code(429);
        header('Retry-After: 900');
        $alert = 'Trop de tentatives depuis cette connexion. Réessayez plus tard.';
    }
    if ($allowed && \App\Support\Validation::email($mail) && \App\Support\Validation::existingPassword($password)) {
        require_once __DIR__ . '/../../build/phase3-vendor/autoload.php';
        $service = new \App\Service\AuthenticationService(
            $bdd,
            new \App\Repository\AuthenticationRepository($bdd)
        );
        $account = $service->authenticate($mail, $password, connection_address($_SERVER['REMOTE_ADDR'] ?? null));
        if ($account) {
            renew_account_session($_SESSION, $account['id'], $account['hash']);
            header('Location: https://family.matthieudevilliers.fr/pages/listes/');
            exit();
        }
    }
}

require __DIR__ . '/../../templates/connexion/index.php';
