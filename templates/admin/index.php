<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Panel Admin</title>

    <!-- Import -->
    <?php include('../../widgets/import/index.php'); ?>
</head>

<body class="d-flex flex-column h-100">

    <?php include('../../widgets/navbar/index.php'); ?>

    <main id="main-content" tabindex="-1">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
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
                    ?>
                    <h1 class="text-center mb-4">Panel Admin</h1>
                    <h2 class="h4 text-center mb-3">Notification</h2>
                    <div class="card">
                        <div class="card-body">
                            <form action="" method="post">
                                <?php csrf_field(); ?>
                                <div class="row g-3">
                                    <div class="col-md-5 mb-3">
                                        <div class="form-floating">
                                            <input name="Titre" type="text" class="form-control" id="LabelTitre" placeholder="Titre" required>
                                            <label for="LabelTitre">Titre</label>
                                        </div>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label for="Comptes" class="form-label">Destinataires</label>
                                        <select class="form-select" id="Comptes" name="Comptes[]" multiple required>
                                            <option selected value="tous">Tous les comptes</option>
                                            <?php

                                            foreach ($comptes as $donnees) {
                                            ?>
                                                <option value="<?php echo (int) $donnees['id'] ?>"><?php echo safe_output($donnees['prenom'] . " " . strtoupper($donnees['nom']) . " - " . $donnees['mail']); ?></option>
                                            <?php
                                            }

                                            ?>
                                        </select>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <div class="form-floating">
                                            <textarea name="Message" class="form-control" id="LabelMessage" placeholder="Message" required></textarea>
                                            <label for="LabelMessage">Message</label>
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="text-center">
                                            <button type="submit" class="btn btn-primary">Créer & Envoyer</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include('../../widgets/footer/index.php'); ?>
</body>

</html>
