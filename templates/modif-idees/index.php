<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Création / Modification d'une idée</title>

    <!-- Import -->
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>

<body class="d-flex flex-column h-100">

    <?php include(__DIR__ . '/../../widgets/navbar/index.php'); ?>

    <main id="main-content" tabindex="-1">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-12 col-lg-8">
                    <?php

                        if ($edition) {
                            echo ('<h1 class="text-center mb-4">Modification d\'une idée</h1>');
                        } else {
                            echo ('<h1 class="text-center mb-4">Création d\'une idée</h1>');
                        }
                    ?>
                        <div class="card">
                            <div class="card-body">
                                <form action="" method="post">
                                    <?php csrf_field(); ?>
                                    <div class="row g-3">
                                        <div class="col-md-7">
                                            <div class="form-floating">
                                                <input name="Nom" type="text" value="<?php echo safe_output($donnees['nom'] ?? ''); ?>" class="form-control" id="LabelNom" autocomplete="off" placeholder="Nom de l'idée" required>
                                                <label for="LabelNom">Nom de l'idée *</label>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="form-floating">
                                                <input name="Prix" type="text" value="<?php echo safe_output($donnees['price'] ?? ''); ?>" class="form-control" id="LabelPrix" autocomplete="off" placeholder="Prix de l'idée">
                                                <label for="LabelPrix">Prix de l'idée</label>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="form-floating">
                                                <input name="Commentaire" type="text" value="<?php echo safe_output($donnees['commentaire'] ?? ''); ?>" class="form-control" id="LabelCommentaire" autocomplete="off" placeholder="Commentaire">
                                                <label for="LabelCommentaire">Commentaire</label>
                                            </div>
                                        </div>
                                        <div class="col-md-7">
                                            <div class="form-floating">
                                                <input name="Lien" type="url" value="<?php echo safe_output($donnees['lien'] ?? ''); ?>" class="form-control" id="LabelLien" autocomplete="url" placeholder="Lien de l'idée">
                                                <label for="LabelLien">Lien de l'idée</label>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="form-field">
                                                <?php

                                                if ($form['isOwner']) {
                                                ?>
                                                    <input name="Achat" value="1" class="check" type="checkbox" id="LabelAchat" <?php echo $donnees['is_buy'] ? 'checked' : ''; ?>>
                                                    <label for="LabelAchat">
                                                        J'ai acheté cette idée
                                                    </label>
                                                    <?php
                                                } else {
                                                    if ($donnees['is_buy']) {
                                                    ?>
                                                        <input class="check" type="checkbox" id="LabelAchat" checked disabled>
                                                        <label for="LabelAchat">
                                                            Déjà acheté par le propriétaire
                                                        </label>
                                                    <?php
                                                    } elseif ($form['reservedByOther']) {
                                                    ?>
                                                        <input name="AchatFrom" value="1" class="check" type="checkbox" id="LabelAchat" checked disabled>
                                                        <label for="LabelAchat">
                                                            Déjà réservé
                                                        </label>
                                                    <?php
                                                    } else {
                                                    ?>
                                                        <input name="AchatFrom" value="1" class="check" type="checkbox" id="LabelAchat" <?php echo $form['reservedByMe'] ? 'checked' : ''; ?>>
                                                        <label for="LabelAchat">
                                                            Je réserve cette idée
                                                        </label>
                                                <?php
                                                    }
                                                }
                                                ?>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                                            <button type="submit" name="save" value="<?php echo safe_output($donnees['id']) ?>" class="btn btn-primary">Enregistrer</button>
                                            <a class="btn btn-secondary" href="https://family.matthieudevilliers.fr/pages/idees/?liste=<?php echo safe_output(rawurlencode((string) ($_GET['liste'] ?? $donnee['partage']))); ?>">
                                                Annuler
                                            </a>
                                            <?php
                                            if ($edition && $form['isOwner']) {
                                            ?>
                                                <button type="submit" name="delete" value="<?php echo (int) $donnees['id'] ?>" class="btn btn-danger">Supprimer</button>
                                            <?php
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                </div>
            </div>
        </div>
    </main>

    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>

</html>
