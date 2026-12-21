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
                <div class="col-md-12 col-lg-10 lists-page">
                    <div class="lists-page-heading">
                        <div>
                            <p class="eyebrow">Vos idées, réunies</p>
                            <h1>Mes listes</h1>
                        </div>
                        <div class="lists-actions">
                            <a class="btn btn-primary" href="https://family.matthieudevilliers.fr/pages/modif-listes/?type=solo">Créer une liste</a>
                            <a class="btn btn-outline-primary" href="https://family.matthieudevilliers.fr/pages/modif-listes/?type=duo">Créer une liste en duo</a>
                        </div>
                    </div>
                    <?php if ($cards): ?>
                    <ul class="lists-grid list-unstyled">
                        <?php foreach ($cards as $card): ?>
                            <li class="col">
                                <article class="list-card">
                                    <a href="https://family.matthieudevilliers.fr/pages/idees/?liste=<?php echo rawurlencode($card['shareLink']) ?>" class="list-card-link"><span class="list-card-title"><?php echo safe_output($card['name']) ?></span>
                                            <small class="list-card-owners">de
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
                                            </small></a>
                                </article>
                            </li>
                        <?php endforeach; ?>

                    </ul>
                    <?php else: ?>
                        <section class="lists-empty" aria-labelledby="lists-empty-title">
                            <h2 id="lists-empty-title">Aucune liste pour le moment</h2>
                            <p>Créez une liste pour commencer à réunir vos idées de cadeaux.</p>
                        </section>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>

</html>
