<!DOCTYPE html>
<html lang="fr" class="h-100">
<head>
    <title>Listes d'idées cadeau - <?php echo safe_output($view['name'] ?? 'Idées de la liste'); ?></title>
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>
<body class="d-flex flex-column h-100">
    <?php include(__DIR__ . '/../../widgets/navbar/index.php'); ?>
    <main id="main-content" tabindex="-1">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 ideas-page-column ideas-page">
                    <?php if (isset($_SESSION['idea_result'])) { ?><div class="alert alert-success" role="status"><?php echo safe_output($_SESSION['idea_result']); unset($_SESSION['idea_result']); ?></div><?php } ?><div class="ideas-page-heading">
                        <p class="eyebrow">Vos idées, réunies</p>
                        <h1 class="mb-2"><?php echo safe_output($view['name']); ?></h1>
                        <p class="text-body-secondary mb-3">
                            <?php
                            switch ($view['sharing']) {
                                case 'public':
                                    echo '<span class="badge bg-primary-subtle text-primary-emphasis">Partage public</span>';
                                    break;
                                case 'limite':
                                    echo '<span class="badge bg-primary-subtle text-primary-emphasis">Partage limité</span>';
                                    break;
                                default:
                                    echo '<span class="badge bg-primary-subtle text-primary-emphasis">Liste privée</span>';
                                    break;
                            }
                            ?>
                            <span>de
                                <?php
                                foreach ($view['owners'] as $index => $owner) {
                                    if ($index > 0) echo ' et ';
                                    echo $owner['isCurrent'] ? '<strong>&thinsp;vous&thinsp;</strong>' : safe_output($owner['name']);
                                }
                                ?>
                            </span>
                        </p>
                        <div class="ideas-actions">
                            <?php if ($view['isOwner']) { ?>
                                <a class="btn btn-outline-primary" href="https://family.matthieudevilliers.fr/pages/modif-listes/?liste=<?php echo rawurlencode($shareLink); ?>"><i class="bi bi-pencil-fill me-2" aria-hidden="true"></i>Modifier la liste</a>
                            <?php } ?>
                            <a class="btn btn-outline-primary" href="https://family.matthieudevilliers.fr/pages/print-liste/?liste=<?php echo rawurlencode($shareLink); ?>"><i class="bi bi-printer-fill me-2" aria-hidden="true"></i>Imprimer la liste</a>
                            <?php if ($view['canEdit']) { ?>
                                <a class="btn btn-primary" href="https://family.matthieudevilliers.fr/pages/modif-idees/?liste=<?php echo rawurlencode($shareLink); ?>"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Ajouter une idée</a>
                            <?php } ?>
                        </div>
                    </div>
                    <?php if (!$view['ideas']) { ?>
                        <section class="ideas-empty" aria-labelledby="ideas-empty-title">
                            <h2 id="ideas-empty-title">Aucune idée pour le moment</h2>
                            <p><?php echo $view['canEdit'] ? 'Ajoutez une première idée pour commencer votre liste.' : 'Cette liste ne contient pas encore d’idée.'; ?></p>
                            <?php if ($view['canEdit']) { ?><a class="btn btn-primary" href="https://family.matthieudevilliers.fr/pages/modif-idees/?liste=<?php echo rawurlencode($shareLink); ?>">Ajouter une idée</a><?php } ?>
                        </section>
                    <?php } else { ?>
                        <ul class="ideas-grid list-unstyled" aria-label="Idées de la liste">
                            <?php foreach ($view['ideas'] as $idea) {
                                $ideaName = $idea['nom'] === null || $idea['nom'] === '' ? 'Idée sans nom' : $idea['nom'];
                                $ideaUrl = trim($idea['lien'] ?? '');
                                $safeIdeaUrl = validated_http_url($ideaUrl);
                                $urlParts = $safeIdeaUrl !== null ? parse_url($safeIdeaUrl) : false;
                            ?>
                                <li>
                                    <article class="idea-card">
                                        <?php if ($idea['is_buy']) { ?>
                                            <p class="idea-status">Acheté par <?php
                                                foreach ($view['owners'] as $index => $owner) {
                                                    if ($index > 0) echo ' et ';
                                                    echo safe_output($owner['name']);
                                                }
                                            ?></p>
                                        <?php } elseif (!$view['isOwner']) { ?>
                                            <p class="idea-status"><?php
                                                if ($idea['reservedByMe']) echo 'Réservé par vous';
                                                elseif ($idea['reserved']) echo $idea['reserver'] ? 'Réservé par ' . safe_output($idea['reserver']['prenom']) : 'Réservé';
                                                else echo 'Disponible';
                                            ?></p>
                                        <?php } ?>
                                        <h2><?php echo safe_output($ideaName); ?></h2>
                                        <?php if ($idea['commentaire'] !== null && $idea['commentaire'] !== '') { ?>
                                            <p class="idea-description"><?php echo safe_output($idea['commentaire']); ?></p>
                                        <?php } ?>
                                        <?php if ($idea['price'] !== null && $idea['price'] !== '') { ?>
                                            <p class="idea-price"><span class="visually-hidden">Prix : </span><?php echo safe_output($idea['price']); ?></p>
                                        <?php } ?>
                                        <?php if ($ideaUrl !== '' && !is_array($urlParts)) { ?>
                                            <p class="idea-description">Lien : <?php echo safe_output($ideaUrl); ?></p>
                                        <?php } ?>
                                        <div class="idea-actions">
                                            <?php if ($view['canEdit']) { ?>
                                                <a class="btn btn-outline-primary" href="https://family.matthieudevilliers.fr/pages/modif-idees/?idee=<?php echo (int) $idea['id']; ?>" aria-label="Modifier l'idée <?php echo safe_output($ideaName); ?>">Modifier</a>
                                            <?php } elseif ($idea['reservationDisabled']) { ?>
                                                <button class="btn btn-outline-primary" type="button" disabled>Réservation indisponible</button>
                                            <?php } else { ?>
                                                <form action="" method="post">
                                                    <?php csrf_field(); ?>
                                                    <input name="AchatFrom" value="<?php echo (int) $idea['id']; ?>" type="hidden">
                                                    <?php if (!$idea['reservedByMe']) { ?><input name="reservation" value="1" type="hidden"><?php } ?>
                                                    <button class="btn btn-primary" type="submit" aria-label="<?php echo $idea['reservedByMe'] ? 'Annuler ma réservation' : 'Réserver'; ?> : <?php echo safe_output($ideaName); ?>"><?php echo $idea['reservedByMe'] ? 'Annuler ma réservation' : 'Réserver'; ?></button>
                                                </form>
                                            <?php } ?>
                                            <?php if (is_array($urlParts)) { ?>
                                                <a class="btn btn-outline-primary" href="<?php echo htmlspecialchars($safeIdeaUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">Voir le lien<span class="visually-hidden"> de <?php echo safe_output($ideaName); ?> (nouvelle fenêtre)</span></a>
                                            <?php } ?>
                                        </div>
                                    </article>
                                </li>
                            <?php } ?>
                        </ul>
                    <?php } ?>
                </div>
            </div>
        </div>
    </main>
    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>
</html>
