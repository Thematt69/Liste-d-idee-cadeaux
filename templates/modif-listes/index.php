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
                <div class="col-md-12 col-lg-10">
                    <?php
                    if ($alert) {
                    ?>
                        <div class="alert alert-danger fade show" role="alert">
                            <strong><?php echo safe_output($alert); ?></strong>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    <?php
                    } elseif ($info) {
                    ?>
                        <div class="alert alert-success fade show" role="alert">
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
                                        <strong>Vous n'avez pas les droits !</strong> Nous sommes désolées, mais il semblerait que vous n'ayez pas les droits pour cette idée. Merci de revenir à <a href="https://family.matthieudevilliers.fr/pages/listes/" class="alert-link">vos listes</a>.
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php
                    } else {
                        if (isset($_GET['liste'])) {
                            echo ('<h1 class="text-center mb-4">Modification de liste</h1>');
                        } else {
                            echo ('<h1 class="text-center mb-4">Création de liste</h1>');
                        }
                    ?>
                        <div class="card">
                            <div class="card-body">
                                <form action="" method="post">
                                    <?php csrf_field(); ?>
                                    <div class="row g-3">
                                        <div class="col-md-8">
                                            <div class="form-floating">
                                                <input name="Nom" value="<?php echo safe_output($donnees['nom']) ?>" type="text" class="form-control" id="LabelNom" placeholder="Nom de la liste" required>
                                                <label for="LabelNom">Nom de la liste</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-floating">
                                                <select class="form-select" id="Partage" name="Partage">
                                                    <option <?php if ($donnees['partage'] == 'prive') echo ('selected') ?> value="prive">Privé</option>
                                                    <option <?php if ($donnees['partage'] == 'limite') echo ('selected') ?> value="limite">Limité</option>
                                                    <option <?php if ($donnees['partage'] == 'public') echo ('selected') ?> value="public">Public</option>
                                                </select>
                                                <label for="Partage">Paramètres de partage</label>
                                            </div>
                                        </div>
                                        <?php if (isset($_GET['type']) && $_GET['type'] == 'duo') { ?>
                                            <div class="col-md-6">
                                                <label for="Co-proprietaire" class="form-label">Co-propriétaire</label>
                                                <select class="form-select" id="Co-proprietaire" name="Co-propriétaire">
                                                    <?php

                                                    foreach ($form['candidates'] as $compte) {
                                                    ?>
                                                        <option value="<?php echo (int) $compte['id'] ?>"><?php echo safe_output($compte['prenom'] . " " . strtoupper($compte['nom']) . " - " . $compte['mail']); ?></option>
                                                    <?php
                                                    }

                                                    ?>
                                                </select>
                                            </div>
                                        <?php } ?>
                                        <div class="col-12">
                                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                                <button type="submit" name="save" value="<?php echo safe_output($donnees['id']) ?>" class="btn btn-primary">Enregistrer</button>
                                                <button type="submit" name="cancel" value="<?php echo (int) $donnees['id'] ?>" class="btn btn-secondary">Annuler</button>
                                                <?php if (isset($_GET['liste']) && $donnees != null) { ?>
                                                    <button type="submit" name="delete" value="<?php echo (int) $donnees['id'] ?>" class="btn btn-danger">Supprimer</button>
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
                    <div class="card mt-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <h3>Type de partage</h3>
                                    <p>Les administrateurs ont un accès par défaut pour tout partage de type "Limité" ou "Public".</p>
                                    <ul>
                                        <li><strong>Privé</strong> - La liste n'est accessible que par vous.</li>
                                        <li><strong>Limité</strong> - Seules les personnes que vous avez autorisées pourront avoir accès à votre liste.</li>
                                        <li><strong>Public</strong> - Toutes les personnes disposants du lien pourront accéder à votre liste.</li>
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
                        <div class="card">
                            <div class="card-body text-center">
                                <h2 id="personnes-partage-liste" class="h4 text-center mb-3">Les personnes à qui vous partagez votre liste</h2>
                                <?php
                                if ($donnees['partage'] == 'limite') {
                                ?>
                                    <form action="" method="post">
                                        <?php csrf_field(); ?>
                                        <div class="input-group">
                                            <input type="email" class="form-control" name="share_email" placeholder="Adresse mail" autocomplete="email" aria-label="Adresse e-mail de la personne à inviter" required>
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
                                                                <select class="form-select" name="new_droit" aria-label="Droit d'accès de <?php echo safe_output($donnees1['mail']); ?>" <?php if ($donnees1['disableRole']) echo "disabled"; ?>>
                                                                    <option disabled <?php if ($donnees1['isOwner']) echo "selected"; ?> value="proprietaire">Propriétaire</option>
                                                                    <option <?php if ($donnees1['droit'] == 'moderateur') echo "selected"; ?> value="moderateur">Modérateur</option>
                                                                    <option <?php if ($donnees1['droit'] == 'lecteur') echo "selected"; ?> value="lecteur">Lecteur</option>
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
                                                            <form action="" method="post">
                                                                <?php csrf_field(); ?>
                                                                <button type="submit" name="share_delete" value="<?php echo (int) $donnees1['authId'] ?>" class="btn btn-outline-danger" aria-label="Supprimer l'accès de <?php echo safe_output($donnees1['mail']); ?>" <?php if ($donnees1['disableRemoval']) echo ('disabled'); ?>>
                                                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                                                </button>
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
</body>

</html>
