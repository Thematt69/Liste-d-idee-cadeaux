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
                <div class="col-md-12 col-lg-8 management-page">
                    <?php

                        if ($edition) {
                            echo ('<h1>Modifier une idée</h1><p>Modifiez les informations de cette idée.</p>');
                        } else {
                            echo ('<h1>Ajouter une idée</h1><p>Donnez un nom à votre idée ; les autres informations sont facultatives.</p>');
                        }
                    ?>
                        <?php if ($erreurChamps) { ?>
                            <div class="alert alert-danger" role="alert" id="erreur-idee" tabindex="-1" <?php if (!$nomInvalide && !$lienInvalide) echo 'autofocus'; ?>>Informations invalides. Vérifiez les champs : nom obligatoire, lien HTTP ou HTTPS, 255 caractères maximum par champ après encodage HTML (les accents et symboles peuvent occuper plusieurs caractères).</div>
                        <?php } ?>
                        <div class="card management-panel">
                            <div class="card-body">
                                <form action="" method="post">
                                    <?php csrf_field(); ?>
                                    <div class="row g-3">
                                        <div class="col-md-7">
                                            <label for="LabelNom" class="form-label">Nom de l'idée (obligatoire)</label>
                                            <input name="Nom" type="text" value="<?php echo safe_output($donnees['nom'] ?? ''); ?>" class="form-control" id="LabelNom" autocomplete="off" required <?php if ($erreurChamps && $nomInvalide) echo 'aria-invalid="true" aria-describedby="erreur-idee" autofocus'; ?>>
                                        </div>
                                        <div class="col-md-5">
                                            <label for="LabelPrix" class="form-label">Prix (facultatif)</label>
                                            <input name="Prix" type="text" value="<?php echo safe_output($donnees['price'] ?? ''); ?>" class="form-control" id="LabelPrix" autocomplete="off">
                                        </div>
                                        <div class="col-md-12">
                                            <label for="LabelCommentaire" class="form-label">Commentaire (facultatif)</label>
                                            <input name="Commentaire" type="text" value="<?php echo safe_output($donnees['commentaire'] ?? ''); ?>" class="form-control" id="LabelCommentaire" autocomplete="off">
                                        </div>
                                        <div class="col-md-7">
                                            <label for="LabelLien" class="form-label">Lien de l'idée (facultatif)</label>
                                            <input name="Lien" type="url" value="<?php echo safe_output($donnees['lien'] ?? ''); ?>" class="form-control" id="LabelLien" autocomplete="url" aria-describedby="aide-lien<?php if ($erreurChamps && $lienInvalide) echo ' erreur-idee'; ?>" <?php if ($erreurChamps && $lienInvalide) echo 'aria-invalid="true"' . (!$nomInvalide ? ' autofocus' : ''); ?>>
                                            <div id="aide-lien" class="form-hint">Utilisez une adresse commençant par http:// ou https://.</div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="form-check">
                                                <?php

                                                if ($form['isOwner']) {
                                                ?>
                                                    <input name="Achat" value="1" class="form-check-input" type="checkbox" id="LabelAchat" <?php echo $donnees['is_buy'] ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="LabelAchat">
                                                        J'ai acheté cette idée
                                                    </label>
                                                    <?php
                                                } else {
                                                    if ($donnees['is_buy']) {
                                                    ?>
                                                        <input class="form-check-input" type="checkbox" id="LabelAchat" checked disabled>
                                                        <label class="form-check-label" for="LabelAchat">
                                                            Déjà acheté par le propriétaire
                                                        </label>
                                                    <?php
                                                    } elseif ($form['reservedByOther']) {
                                                    ?>
                                                        <input name="AchatFrom" value="1" class="form-check-input" type="checkbox" id="LabelAchat" checked disabled>
                                                        <label class="form-check-label" for="LabelAchat">
                                                            Déjà réservé
                                                        </label>
                                                    <?php
                                                    } else {
                                                    ?>
                                                        <input name="AchatFrom" value="1" class="form-check-input" type="checkbox" id="LabelAchat" <?php echo $form['reservedByMe'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="LabelAchat">
                                                            Je réserve cette idée
                                                        </label>
                                                <?php
                                                    }
                                                }
                                                ?>
                                            </div>
                                        </div>
                                        <div class="management-actions">
                                            <button type="submit" name="save" value="<?php echo safe_output($donnees['id']) ?>" class="btn btn-primary">Enregistrer</button>
                                            <a class="btn btn-outline-secondary" href="https://family.matthieudevilliers.fr/pages/idees/?liste=<?php echo safe_output(rawurlencode((string) ($_GET['liste'] ?? $donnee['partage']))); ?>">
                                                Annuler
                                            </a>
                                            <?php
                                            if ($edition && $form['isOwner']) {
                                            ?>
                                                <div class="confirmation-group">
                                                    <button type="submit" name="delete" value="<?php echo (int) $donnees['id'] ?>" class="btn btn-danger confirmation-js" formnovalidate hidden data-confirm-title="<?php echo safe_output('Supprimer l’idée « ' . ($form['data']['nom'] ?? '') . ' » ?'); ?>" data-confirm-description="Elle ne sera plus visible sur la liste. Une personne l'ayant réservée pourra être informée.">Supprimer l'idée</button>
                                                    <details class="confirmation-fallback">
                                                        <summary class="btn btn-danger">Supprimer l'idée</summary>
                                                        <p>Supprimer « <?php echo safe_output($form['data']['nom'] ?? ''); ?> » ? Elle ne sera plus visible sur la liste. Une personne l'ayant réservée pourra être informée.</p>
                                                        <button type="submit" name="delete" value="<?php echo (int) $donnees['id'] ?>" class="btn btn-danger" formnovalidate>Confirmer la suppression</button>
                                                    </details>
                                                </div>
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
    <?php include(__DIR__ . '/../../widgets/management-confirm/index.php'); ?>
</body>

</html>
