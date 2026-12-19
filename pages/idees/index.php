<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');

$accountId = require_account($_SESSION['id_compte'] ?? null);

// Validate required GET parameter
if (!\App\Support\Validation::text($_GET['liste'] ?? null)) {
    header('Location: https://family.matthieudevilliers.fr/pages/listes/');
    exit();
}

if (isset($_POST['AchatFrom'])) {
    if (!\App\Http\RequestValidation::reservation($_POST)) {
        http_response_code(400);
        exit();
    }

    $repository = new \App\Repository\ReservationRepository($bdd);
    $modificationEffectuee = $repository->change(
        $_POST['AchatFrom'],
        $_GET['liste'],
        $accountId,
        isset($_POST['reservation'])
    );

    if (!$modificationEffectuee) {
        http_response_code(409);
        exit('Cette réservation ne peut pas être modifiée. Rechargez la liste et vérifiez vos droits.');
    }
}

$accesPublic = \App\Http\RequestValidation::isPost($_SERVER) && ($_POST['acces_public'] ?? null) === '1';
$donnee = (new \App\Repository\ListAccessRepository($bdd))->find($_GET['liste'], $accountId, $accesPublic);
if (!$donnee) {
    header('Location: https://family.matthieudevilliers.fr/pages/erreur/404.php');
    exit();
}
if ($accesPublic) {
    header('Location: https://family.matthieudevilliers.fr/pages/idees/?liste=' . rawurlencode($_GET['liste']), true, 303);
    exit();
}
if ($donnee['droit'] === null) {
    // Conserver l'inscription automatique à la première visite, mais jamais par un GET.
    $autoSubmit = in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'none', array('same-origin', 'none'), true);
    require __DIR__ . '/../../templates/idees/acces-public.php';
    exit();
}

$shareLink = $_GET['liste'];
$controller = new \App\Controller\IdeaListController(
    new \App\Repository\AccessibleListRepository($bdd),
    new \App\Repository\IdeaViewRepository($bdd)
);
$view = $controller->forList($donnee, $accountId);

require __DIR__ . '/../../templates/idees/index.php';
