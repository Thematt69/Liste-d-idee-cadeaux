<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');

if (!isset($_SESSION['id_compte'])) {
    header('Location: https://family.matthieudevilliers.fr/pages/connexion/');
    exit();
}

require_once __DIR__ . '/../../scripts/autoload/index.php';
try {
    $accountId = (int) $_SESSION['id_compte'];
    $listes = (new \App\Repository\ListReadRepository($bdd))->accessibleTo($accountId);
} catch (Throwable $e) {
    app_report_error($e, 'lists.read');
    http_response_code(503);
    exit('Service temporairement indisponible.');
}

require __DIR__ . '/../../templates/listes/index.php';
