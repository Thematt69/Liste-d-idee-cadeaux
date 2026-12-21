<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');

$accountId = require_account($_SESSION['id_compte'] ?? null);

$controller = new \App\Controller\ListIndexController(new \App\Repository\AccessibleListRepository($bdd));
$cards = $controller->cardsForAccount($accountId);

require __DIR__ . '/../../templates/listes/index.php';
