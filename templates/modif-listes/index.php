<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Création / Modification de liste</title>

    <!-- Import -->
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>

<body class="d-flex flex-column h-100">

    <?php include(__DIR__ . '/../../widgets/navbar/index.php'); ?>

    <main id="main-content" tabindex="-1">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-12 col-lg-10 management-page">
                    <?php
                    if ($alert) {
                    ?>
                        <div class="alert alert-danger fade show" role="alert" id="erreur-partage">
                            <strong><?php echo safe_output($alert); ?></strong>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    <?php
                    } elseif ($info) {
                    ?>
                        <div class="alert alert-success fade show" role="status">
                            <?php echo safe_output($info); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    <?php
                    }

                    if (!$form['canEdit']) {
                    ?>
                        <div class="container">
                            <div class="row">
                                <div class="col-sm-12">
                                    <div class="alert alert-danger" role="alert">
                                        <strong>Vous n'avez pas les droits !</strong> Vous ne pouvez pas modifier cette liste. Merci de revenir à <a href="https://family.matthieudevilliers.fr/pages/listes/" class="alert-link">vos listes</a>.
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php
                    } else {
                        if (isset($_GET['liste'])) {
                            echo ('<h1>Modifier la liste</h1><p>Modifiez son nom ou sa visibilité.</p>');
                        } else {
                            echo isset($_GET['type']) && $_GET['type'] == 'duo'
                                ? '<h1>Créer une liste en duo</h1><p>Choisissez un nom, une visibilité et un copropriétaire.</p>'
                                : '<h1>Créer une liste</h1><p>Choisissez un nom et une visibilité.</p>';
                        }
                    ?>
                        <div class="card management-panel">
                            <div class="card-body">
                                <form action="" method="post">
                                    <?php csrf_field(); ?>
                                    <?php if ($erreurNom) { ?>
                                        <div class="alert alert-danger" role="alert" id="erreur-nom-liste">Saisissez un nom de liste valide et non vide : 255 caractères maximum après encodage HTML (les accents et symboles peuvent occuper plusieurs caractères).</div>
                                    <?php } ?>
                                    <?php if ($erreurVisibilite) { ?>
                                        <div class="alert alert-danger" role="alert" id="erreur-visibilite">Choisissez une visibilité valide.</div>
                                    <?php } ?>
                                    <?php if ($erreurCoproprietaire) { ?>
                                        <div class="alert alert-danger" role="alert" id="erreur-coproprietaire">Choisissez un copropriétaire valide.</div>
                                    <?php } ?>
                                    <div class="row g-3">
                                        <div class="col-md-8">
                                            <label for="LabelNom" class="form-label">Nom de la liste <span>(obligatoire)</span></label>
                                            <input name="Nom" value="<?php echo safe_output($donnees['nom']) ?>" type="text" class="form-control" id="LabelNom" required <?php if ($erreurNom) echo 'aria-invalid="true" aria-describedby="erreur-nom-liste" autofocus'; ?>>
                                        </div>
                                        <div class="col-md-4">
                                                <label for="Partage" class="form-label">Visibilité</label>
                                                <select class="form-select" id="Partage" name="Partage" <?php if ($erreurVisibilite) echo 'aria-invalid="true" aria-describedby="erreur-visibilite"' . (!$erreurNom ? ' autofocus' : ''); ?>>
                                                    <?php if ($erreurVisibilite) { ?><option value="" selected disabled>Choisissez une visibilité</option><?php } ?>
                                                    <option <?php if ($donnees['partage'] == 'prive') echo ('selected') ?> value="prive">Privé</option>
                                                    <option <?php if ($donnees['partage'] == 'limite') echo ('selected') ?> value="limite">Limité</option>
                                                    <option <?php if ($donnees['partage'] == 'public') echo ('selected') ?> value="public">Public</option>
                                                </select>
                                        </div>
                                        <?php if (isset($_GET['type']) && $_GET['type'] == 'duo') { ?>
                                            <div class="col-md-6">
                                                <label for="Co-proprietaire" class="form-label">Copropriétaire</label>
                                                <select class="form-select" id="Co-proprietaire" name="Co-propriétaire" <?php if ($erreurCoproprietaire) echo 'aria-invalid="true" aria-describedby="erreur-coproprietaire"' . (!$erreurNom && !$erreurVisibilite ? ' autofocus' : ''); ?>>
                                                    <?php if ($erreurCoproprietaire) { ?><option value="" selected disabled>Choisissez un copropriétaire</option><?php } ?>
                                                    <?php

                                                    foreach ($form['candidates'] as $compte) {
                                                    ?>
                                                        <option value="<?php echo (int) $compte['id'] ?>" <?php if (($erreurNom || $erreurVisibilite || $erreurCoproprietaire) && is_scalar($_POST['Co-propriétaire'] ?? null) && (string) $compte['id'] === (string) $_POST['Co-propriétaire']) echo 'selected'; ?>><?php echo safe_output($compte['prenom'] . " " . strtoupper($compte['nom']) . " - " . $compte['mail']); ?></option>
                                                    <?php
                                                    }

                                                    ?>
                                                </select>
                                            </div>
                                        <?php } ?>
                                        <div class="col-12">
                                            <div class="management-actions">
                                                <button type="submit" name="save" value="<?php echo safe_output($donnees['id']) ?>" class="btn btn-primary">Enregistrer</button>
                                                <button type="submit" name="cancel" value="<?php echo (int) $donnees['id'] ?>" class="btn btn-outline-secondary" formnovalidate>Annuler</button>
                                                <?php if (isset($_GET['liste']) && $donnees != null) { ?>
                                                    <div class="confirmation-group">
                                                        <button type="submit" name="delete" value="<?php echo (int) $donnees['id'] ?>" class="btn btn-danger confirmation-js" formnovalidate hidden data-confirm-title="<?php echo safe_output('Supprimer la liste « ' . $donnees['nom'] . ' » ?'); ?>" data-confirm-description="La liste ne sera plus accessible et ses accès seront retirés.">Supprimer la liste</button>
                                                        <details class="confirmation-fallback">
                                                            <summary class="btn btn-danger">Supprimer la liste</summary>
                                                            <p>Supprimer « <?php echo safe_output($donnees['nom']); ?> » ? La liste ne sera plus accessible et ses accès seront retirés.</p>
                                                            <button type="submit" name="delete" value="<?php echo (int) $donnees['id'] ?>" class="btn btn-danger" formnovalidate>Confirmer la suppression</button>
                                                        </details>
                                                    </div>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php
                    }
                    ?>
                    <div class="card management-panel mt-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <h2>Comprendre la visibilité</h2>
                                    <p>Les administrateurs ont un accès par défaut pour tout partage de type "Limité" ou "Public".</p>
                                    <ul>
                                        <li><strong>Privé</strong> - La liste est accessible uniquement aux propriétaires.</li>
                                        <li><strong>Limité</strong> - Seules les personnes que vous avez autorisées pourront avoir accès à votre liste.</li>
                                        <li><strong>Public</strong> - Les personnes connectées disposant du lien peuvent demander l'accès à votre liste.</li>
                                    </ul>
                                    <?php
                                    if (isset($_GET['liste'])) {
                                        echo ("<p>Un modérateur a la possibilité d'ajouter et modifier les idées de votre liste ; par contre, il ne pourra pas gérer, modifier ou supprimer votre liste.</p>");
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php
                    if ($form['showRights']) {
                    ?>
                        <div class="card management-panel">
                            <div class="card-body">
                                <h2 id="personnes-partage-liste">Personnes autorisées</h2>
                                <?php
                                if ($form['data']['partage'] == 'limite') {
                                ?>
                                    <form action="" method="post">
                                        <?php csrf_field(); ?>
                                        <label for="share-email" class="form-label">Adresse e-mail de la personne à inviter (obligatoire)</label>
                                        <div class="input-group">
                                            <input type="email" class="form-control" id="share-email" name="share_email" value="<?php echo safe_output($alert && is_string($_POST['share_email'] ?? null) ? htmlentities($_POST['share_email']) : ''); ?>" autocomplete="email" required <?php if ($alert && !$erreurRole) echo 'aria-invalid="true" aria-describedby="erreur-partage" autofocus'; ?>>
                                            <button type="submit" name="share" value="<?php echo (int) $donnees['id'] ?>" class="btn btn-outline-primary">Ajouter</button>
                                        </div>
                                    </form>
                                <?php
                                }
                                ?>
                                <div class="table-responsive">
                                    <table class="table text-center align-middle" aria-labelledby="personnes-partage-liste">
                                        <caption class="visually-hidden">Personnes autorisées à consulter cette liste</caption>
                                        <thead>
                                            <tr>
                                                <th class="col" scope="col">Adresse mail</th>
                                                <th class="col" scope="col">Droit</th>
                                                <th class="col" scope="col">Depuis le</th>
                                                <?php
                                                if ($donnees['droit'] != "lecteur") {
                                                ?>
                                                    <th scope="col">Actions</th>
                                                <?php
                                                }
                                                ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php

                                            foreach ($form['rights'] as $donnees1) {
                                                $datetime = new DateTime($donnees1['created_to']);
                                                $roleInvalide = $erreurRole && (string) $donnees1['authId'] === (string) $_POST['new_droit_auth_id'];
                                            ?>
                                                <tr>
                                                    <th scope="row">
                                                        <?php
                                                        echo safe_output($donnees1['mail']);
                                                        if ($donnees1['isAdmin']) {
                                                            echo ('  <span class="badge rounded-pill bg-danger">ADMIN</span>');
                                                        }
                                                        ?>
                                                    </th>
                                                    <td>
                                                        <form action="" method="post">
                                                            <?php csrf_field(); ?>
                                                            <div class="input-group input-group-sm">
                                                                <select class="form-select" name="new_droit" aria-label="Droit d'accès de <?php echo safe_output($donnees1['mail']); ?>" <?php if ($donnees1['disableRole']) echo "disabled"; ?> <?php if ($roleInvalide) echo 'aria-invalid="true" aria-describedby="erreur-partage" autofocus'; ?>>
                                                                    <?php if ($roleInvalide) { ?><option value="" selected disabled>Choisissez un droit</option><?php } ?>
                                                                    <option disabled <?php if ($donnees1['isOwner']) echo "selected"; ?> value="proprietaire">Propriétaire</option>
                                                                    <option <?php if (!$roleInvalide && $donnees1['droit'] == 'moderateur') echo "selected"; ?> value="moderateur">Modérateur</option>
                                                                    <option <?php if (!$roleInvalide && $donnees1['droit'] == 'lecteur') echo "selected"; ?> value="lecteur">Lecteur</option>
                                                                </select>

                                                                <button class="btn btn-outline-secondary" name="new_droit_auth_id" value="<?php echo (int) $donnees1['authId'] ?>" aria-label="Enregistrer le rôle de <?php echo safe_output($donnees1['mail']); ?>" <?php if ($donnees1['disableRole']) echo "disabled"; ?> type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i></button>
                                                            </div>
                                                        </form>
                                                    </td>
                                                    <td><?php echo ($datetime->format('d/m/Y H:i:s')) ?></td>
                                                    <?php
                                                    if ($donnees['droit'] != "lecteur") {
                                                    ?>
                                                        <td>
                                                            <form action="" method="post" class="confirmation-group">
                                                                <?php csrf_field(); ?>
                                                                <?php if (!$donnees1['disableRemoval']) { ?>
                                                                        <button type="submit" name="share_delete" value="<?php echo (int) $donnees1['authId'] ?>" class="btn btn-outline-danger confirmation-js" hidden aria-label="Supprimer l'accès de <?php echo safe_output($donnees1['mail']); ?>" data-confirm-title="<?php echo safe_output('Retirer l’accès de ' . $donnees1['mail'] . ' ?'); ?>" data-confirm-description="Cette personne ne pourra plus accéder à la liste avec ce droit."><i class="bi bi-trash" aria-hidden="true"></i></button>
                                                                        <details class="confirmation-fallback">
                                                                            <summary class="btn btn-outline-danger">Retirer l'accès</summary>
                                                                            <p>Retirer l'accès de <?php echo safe_output($donnees1['mail']); ?> ? Cette personne ne pourra plus accéder à la liste avec ce droit.</p>
                                                                            <button type="submit" name="share_delete" value="<?php echo (int) $donnees1['authId'] ?>" class="btn btn-outline-danger">Confirmer le retrait</button>
                                                                        </details>
                                                                <?php } else { ?>
                                                                    <button type="submit" name="share_delete" value="<?php echo (int) $donnees1['authId'] ?>" class="btn btn-outline-danger" disabled aria-label="Retrait de l'accès indisponible"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                                                <?php } ?>
                                                            </form>
                                                        </td>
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
                    <?php
                    }
                    ?>
                </div>
            </div>
        </div>
    </main>

    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
    <?php include(__DIR__ . '/../../widgets/management-confirm/index.php'); ?>
</body>

</html>
