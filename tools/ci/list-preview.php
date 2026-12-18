<?php

declare(strict_types=1);

// Synthetic rendering only: no session, database, configuration or mail bootstrap.
require dirname(__DIR__, 2) . '/scripts/output/index.php';
$accountId = 1;
$listes = ($argv[1] ?? '') === 'empty' ? [] : [
    ['id' => 1, 'nom' => 'Idées pour Noël', 'lien_partage' => 'fictional-link',
        'proprietaires' => [['id' => 1, 'prenom' => 'Alice']]],
    ['id' => 2, 'nom' => str_repeat('Une idée très longue ', 10), 'lien_partage' => 'fictional-duo',
        'proprietaires' => [['id' => 1, 'prenom' => 'Alice'], ['id' => 2, 'prenom' => 'Bob']]],
    ['id' => 3, 'nom' => 'Une liste partagée', 'lien_partage' => 'fictional-public',
        'proprietaires' => [['id' => 2, 'prenom' => 'Bob'], ['id' => 3, 'prenom' => 'Claire'],
            ['id' => 4, 'prenom' => 'Dan']]],
];
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fixture fictive — Mes listes</title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<main id="main-content" tabindex="-1">
    <?php require dirname(__DIR__, 2) . '/templates/listes/content.php'; ?>
</main>
</body>
</html>
