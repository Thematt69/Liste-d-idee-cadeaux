<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');

$accountId = require_account($_SESSION['id_compte'] ?? null);

$donnee = \App\Support\Validation::text($_GET['liste'] ?? null)
    ? (new \App\Repository\ListAccessRepository($bdd))->find($_GET['liste'], $accountId) : false;

$view = null;
if ($donnee && $donnee['droit'] !== null) {
    $controller = new \App\Controller\IdeaListController(
        new \App\Repository\AccessibleListRepository($bdd),
        new \App\Repository\IdeaViewRepository($bdd)
    );
    $view = $controller->forList($donnee, $accountId);
}

require __DIR__ . '/../../templates/print-liste/index.php';
