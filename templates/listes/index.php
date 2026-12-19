<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Mes listes</title>

    <!-- Import -->
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>

<body class="d-flex flex-column h-100">

    <?php include(__DIR__ . '/../../widgets/navbar/index.php'); ?>

    <main id="main-content" tabindex="-1">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-12 col-lg-10">
                    <h1 class="text-center mb-4">Mes listes</h1>
                    <div class="d-flex flex-wrap justify-content-center gap-3 mb-4">
                        <a class="btn btn-primary btn-lg" href="https://family.matthieudevilliers.fr/pages/modif-listes/?type=solo">
                            <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Créer une liste
                        </a>
                        <a class="btn btn-outline-primary btn-lg" href="https://family.matthieudevilliers.fr/pages/modif-listes/?type=duo">
                            <i class="bi bi-people me-2" aria-hidden="true"></i>Créer une liste en duo
                        </a>
                    </div>
                    <ul class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3 list-unstyled">
                        <?php foreach ($cards as $card): ?>
                            <li class="col">
                                <div class="card h-100">
                                    <div class="card-body d-flex align-items-center justify-content-center text-center">
                                        <p class="card-text mb-0">
                                            <a href="https://family.matthieudevilliers.fr/pages/idees/?liste=<?php echo rawurlencode($card['shareLink']) ?>" class="stretched-link list-card-link"><span class="fw-bold"><?php echo safe_output($card['name']) ?></span></a>
                                            <small class="d-block text-body-secondary">de
                                                <?php
                                                foreach ($card['owners'] as $index => $owner) {
                                                    if ($index > 0) {
                                                        echo ' et ';
                                                    }
                                                    echo $owner['isCurrent']
                                                        ? '<strong>&thinsp;vous&thinsp;</strong>'
                                                        : safe_output($owner['name']);
                                                }
                                                if ($card['remainingOwners'] > 0) {
                                                    echo ' et ' . $card['remainingOwners'] . ' autres';
                                                }
                                                ?>
                                            </small>
                                        </p>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>

                    </ul>
                </div>
            </div>
        </div>
    </main>

    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>

</html>
