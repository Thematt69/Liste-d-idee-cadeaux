<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Imprimer une liste</title>

    <!-- Import -->
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>

<body onload="window.print()">

    <?php if ($view === null) { ?>
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <br>
                    <div class="alert alert-danger" role="alert">
                        Nous sommes désolées, mais nous n'avons pas trouvé votre liste. Merci de revenir à <a href="https://family.matthieudevilliers.fr/pages/listes/" class="alert-link">vos listes</a>.<br>
                        Il se peut aussi que vous n'ayez pas les droits nécessaires pour y accéder.
                    </div>
                    <br>
                </div>
            </div>
        </div>
    <?php } else { ?>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12">
                    <br>
                    <div class="card bg-body">
                        <div class="card-body text-center">
                            <div class="table-responsive">
                                <table class="table text-center align-middle">
                                    <thead>
                                        <tr>
                                            <th>Nom</th>
                                            <th style="max-width: 30rem;">Commentaire</th>
                                            <th style="min-width: 8rem;">Prix</th>
                                            <th>Infos</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php

                                        foreach ($view['ideas'] as $donnees) {
                                        ?>
                                            <tr>
                                                <td>
                                                    <?php
                                                    if ($donnees['nom'] == null) echo ('//');
                                                    else echo safe_output($donnees['nom']);
                                                    ?>
                                                </td>
                                                <td style=" max-width: 40rem">
                                                    <?php
                                                    if ($donnees['commentaire'] == null) echo ('//');
                                                    else echo safe_output($donnees['commentaire']);
                                                    ?>
                                                </td>
                                                <td style="min-width: 8rem;">
                                                    <?php
                                                    if ($donnees['price'] == null) echo ('//');
                                                    else echo safe_output($donnees['price']);
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    if ($donnees['is_buy']) {

                                                        echo 'Acheté par ';

                                                        for ($i = 0; $i < count($view['owners']); $i++) {
                                                            if ($i > 0) echo " et ";
                                                            echo safe_output($view['owners'][$i]['name']);
                                                        }

                                                    } elseif ($donnees['reserved']) {
                                                        if ($donnees['reserver']) {
                                                            echo 'Réservé par ' . safe_output($donnees['reserver']['prenom']);
                                                        }

                                                    } else {
                                                        echo '//';
                                                    }
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php
                                        }

                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <br>
                </div>
            </div>
        </div>
    <?php
    }

    ?>

</body>

</html>
