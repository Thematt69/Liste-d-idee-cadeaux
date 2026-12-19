<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - <?php echo safe_output($view['name'] ?? 'Idées de la liste'); ?></title>

    <!-- Import -->
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>

<body class="d-flex flex-column h-100">

    <?php
    include(__DIR__ . '/../../widgets/navbar/index.php');
    ?>

    <main id="main-content" tabindex="-1">
        <?php

            $renderEmpty = static function () {
                echo '<span aria-hidden="true">—</span><span class="visually-hidden">Non renseigné</span>';
            };
        ?>
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-12 ideas-page-column">
                        <div class="text-center mb-4">
                            <h1 class="mb-2"><?php echo safe_output($view['name']); ?></h1>
                            <p class="text-body-secondary mb-3">
                                <?php
                                switch ($view['sharing']) {
                                    case 'public':
                                        echo '<span class="badge bg-primary-subtle text-primary-emphasis" title="Partage public"><i class="bi bi-people-fill" aria-hidden="true"></i><span class="visually-hidden">Partage public</span></span> ';
                                        break;

                                    case 'limite':
                                        echo '<span class="badge bg-primary-subtle text-primary-emphasis" title="Partage limité"><i class="bi bi-person-lock" aria-hidden="true"></i><span class="visually-hidden">Partage limité</span></span> ';
                                        break;

                                    default:
                                        echo '<span class="badge bg-primary-subtle text-primary-emphasis" title="Liste privée"><i class="bi bi-lock-fill" aria-hidden="true"></i><span class="visually-hidden">Liste privée</span></span> ';
                                        break;
                                }
                                ?>
                                <span>de
                                    <?php
                                    for ($i = 0; $i < count($view['owners']); $i++) {
                                        if ($i > 0) {
                                            echo " et ";
                                        }
                                        if ($view['owners'][$i]['isCurrent']) {
                                            echo "<strong>&thinsp;vous&thinsp;</strong>";
                                        } else {
                                            echo safe_output($view['owners'][$i]['name']);
                                        }
                                    }
                                    ?>
                                </span>
                            </p>
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <?php if ($view['isOwner']) { ?>
                                    <a class="btn btn-outline-primary" href="https://family.matthieudevilliers.fr/pages/modif-listes/?liste=<?php echo rawurlencode($shareLink); ?>">
                                        <i class="bi bi-pencil-fill me-2" aria-hidden="true"></i>Modifier la liste
                                    </a>
                                <?php } ?>
                                <a class="btn btn-outline-primary" href="https://family.matthieudevilliers.fr/pages/print-liste/?liste=<?php echo rawurlencode($shareLink); ?>">
                                    <i class="bi bi-printer-fill me-2" aria-hidden="true"></i>Imprimer la liste
                                </a>
                                <?php if ($view['canEdit']) { ?>
                                    <a class="btn btn-primary" href="https://family.matthieudevilliers.fr/pages/modif-idees/?liste=<?php echo rawurlencode($shareLink); ?>">
                                        <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Ajouter une idée
                                    </a>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle text-center ideas-table">
                                        <caption class="visually-hidden">Idées de la liste <?php echo safe_output($view['name']); ?></caption>
                                        <thead>
                                            <tr>
                                                <th scope="col">Nom</th>
                                                <th scope="col">Commentaire</th>
                                                <th scope="col">Lien</th>
                                                <th scope="col">Prix</th>
                                                <th scope="col">Infos</th>
                                                <?php
                                                if ($view['canEdit']) {
                                                    echo '<th scope="col">Actions</th>';
                                                } else {
                                                    echo '<th scope="col">Réservation</th>';
                                                }
                                                ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php

                                            foreach ($view['ideas'] as $donnees) {
                                            ?>
                                                <tr<?php echo ($donnees['is_buy'] || $donnees['reserved']) ? ' class="idea-row-reserved"' : ''; ?>>
                                                    <th scope="row">
                                                        <?php
                                                        if ($donnees['nom'] == null || $donnees['nom'] === '') $renderEmpty();
                                                        else echo safe_output($donnees['nom']);
                                                        ?>
                                                    </th>
                                                    <td class="idea-cell-wide">
                                                        <?php
                                                        if ($donnees['commentaire'] == null || $donnees['commentaire'] === '') $renderEmpty();
                                                        else echo safe_output($donnees['commentaire']);
                                                        ?>
                                                    </td>
                                                    <td class="idea-cell-wide">
                                                        <?php
                                                        $ideaUrl = trim($donnees['lien'] ?? '');
                                                        $safeIdeaUrl = validated_http_url($ideaUrl);
                                                        $urlParts = $safeIdeaUrl !== null ? parse_url($safeIdeaUrl) : false;
                                                        if (is_array($urlParts)) {
                                                            $domain = preg_replace('/^www\./i', '', $urlParts['host']);
                                                        ?>
                                                            <a class="idea-link" href="<?php echo htmlspecialchars($safeIdeaUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($safeIdeaUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">
                                                                <?php echo safe_output($domain); ?><i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i><span class="visually-hidden"> : lien externe pour <?php echo safe_output($donnees['nom'] ?: 'cette idée'); ?> (nouvelle fenêtre)</span>
                                                            </a>
                                                        <?php
                                                        } elseif ($ideaUrl !== '') {
                                                            echo safe_output(function_exists('mb_substr') ? mb_substr($ideaUrl, 0, 60) : substr($ideaUrl, 0, 60));
                                                            if ((function_exists('mb_strlen') ? mb_strlen($ideaUrl) : strlen($ideaUrl)) > 60) echo '…';
                                                        } else {
                                                            $renderEmpty();
                                                        }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        if ($donnees['price'] == null || $donnees['price'] === '') $renderEmpty();
                                                        else echo safe_output($donnees['price']);
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        if ($donnees['is_buy']) {

                                                            echo '<span class="badge bg-secondary-subtle text-secondary-emphasis">Acheté par ';

                                                            for ($i = 0; $i < count($view['owners']); $i++) {
                                                                if ($i > 0) echo " et ";
                                                                echo safe_output($view['owners'][$i]['name']);
                                                            }

                                                            echo '</span>';
                                                        } elseif ($donnees['reserved']) {
                                                            if ($donnees['reserver']) {
                                                                echo '<span class="badge bg-secondary-subtle text-secondary-emphasis">Réservé par ' . safe_output($donnees['reserver']['prenom']) . '</span>';
                                                            }

                                                        } else {
                                                            $renderEmpty();
                                                        }
                                                        ?>
                                                    </td>
                                                    <?php
                                                    if ($view['canEdit']) {
                                                    ?>
                                                        <td>
                                                            <a class="btn btn-outline-primary" href="https://family.matthieudevilliers.fr/pages/modif-idees/?idee=<?php echo (int) $donnees['id']; ?>" aria-label="Modifier l'idée <?php echo safe_output($donnees['nom'] ?: 'sans nom'); ?>">
                                                                <i class="bi bi-pencil-square me-2" aria-hidden="true"></i>Modifier
                                                            </a>
                                                        </td>
                                                        <?php
                                                    } else {
                                                        if ($donnees['reservationDisabled']) {
                                                        ?>
                                                            <td>
                                                                <div class="form-check form-switch d-flex justify-content-center">
                                                                    <input class="form-check-input" id="reservation-<?php echo (int) $donnees['id']; ?>" type="checkbox" checked disabled>
                                                                    <label class="form-check-label visually-hidden" for="reservation-<?php echo (int) $donnees['id']; ?>">Réservation de <?php echo safe_output($donnees['nom'] ?: 'cette idée'); ?> : déjà achetée ou réservée</label>
                                                                </div>
                                                            </td>
                                                        <?php
                                                        } else {
                                                        ?>
                                                            <td>
                                                                <form action="" method="post" class="d-flex justify-content-center">
                                                                    <?php csrf_field(); ?>
                                                                    <input name='AchatFrom' value="<?php echo (int) $donnees['id']; ?>" type='hidden'>
                                                                    <div class="form-check form-switch">
                                                                        <input name="reservation" value="1" class="form-check-input" id="reservation-<?php echo (int) $donnees['id']; ?>" type="checkbox" onchange="this.form.submit()" <?php if ($donnees['reservedByMe']) echo 'checked'; ?>>
                                                                        <label class="form-check-label" for="reservation-<?php echo (int) $donnees['id']; ?>">Réserver<span class="visually-hidden"> <?php echo safe_output($donnees['nom']); ?></span></label>
                                                                        <noscript><button class="btn btn-sm btn-outline-primary ms-2" type="submit">Enregistrer</button></noscript>
                                                                    </div>
                                                                </form>
                                                            </td>
                                                        <?php
                                                        }
                                                        ?>

                                                    <?php
                                                    }
                                                    ?>
                                                    </tr>
                                                <?php
                                            }

                                                ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
    </main>

    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>

</html>
