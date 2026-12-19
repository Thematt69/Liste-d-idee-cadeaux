<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Réinitialiser votre mot de passe</title>

    <!-- Import -->
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>

    <?php if (!isset($_GET['reset'])) { ?>
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <?php } ?>
</head>

<body class="d-flex flex-column h-100">

    <?php include(__DIR__ . '/../../widgets/navbar/index.php'); ?>

    <main id="main-content" tabindex="-1">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-md-9 col-lg-6">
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
                    <h1 class="text-center mb-4">Mot de passe oublié</h1>
                    <?php
                    if (isset($_GET['reset']) && !$info) {
                    ?>
                        <div class="card">
                            <div class="card-body">
                                <form action="" method="post">
                                    <?php csrf_field(); ?>
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <div class="form-floating">
                                                <input name="Mail" type="email" class="form-control" id="LabelMail" autocomplete="email" placeholder="name@example.com" required <?php if ($invalide) echo 'disabled aria-disabled="true"' ?>>
                                                <label for="LabelMail">Adresse mail</label>
                                            </div>
                                            <div class="form-floating">
                                                <input name="MDP" type="password" class="form-control" id="LabelMDP" autocomplete="new-password" placeholder="Mot de passe" required <?php if ($invalide) echo 'disabled aria-disabled="true"' ?>>
                                                <label for="LabelMDP">Nouveau mot de passe</label>
                                            </div>
                                            <div class="text-center">
                                                <button type="submit" name="reset" value="<?php echo $invalide ? '' : safe_output($token); ?>" class="btn btn-primary" <?php echo $invalide ? 'disabled aria-disabled="true"' : ''; ?>>Réinitialiser le mot de passe</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php
                    } elseif (!isset($_GET['reset'])) {
                    ?>
                        <div class="card">
                            <div class="card-body">
                                <form action="" method="post">
                                    <?php csrf_field(); ?>
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <div class="form-floating">
                                                <input name="Mail" type="email" class="form-control" id="LabelMail" autocomplete="email" placeholder="name@example.com" required <?php if ($invalide) echo 'disabled aria-disabled="true"' ?>>
                                                <label for="LabelMail">Adresse mail</label>
                                            </div>
                                            <div class="d-flex justify-content-center mb-3">
                                                <div class="g-recaptcha" data-sitekey="<?php echo safe_output(private_configuration()['recaptcha']['site_key']); ?>"></div>
                                            </div>
                                            <div class="text-center">
                                                <button type="submit" class="btn btn-primary" <?php echo $invalide ? 'disabled aria-disabled="true"' : ''; ?>>Demander la réinitialisation</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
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
