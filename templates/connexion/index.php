<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Connexion</title>

    <!-- Import -->
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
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
                    }
                    ?>
                    <h1 class="text-center mb-4">Connexion</h1>
                    <div class="card">
                        <div class="card-body">
                            <form action="" method="post">
                                <?php csrf_field(); ?>
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <div class="form-floating">
                                            <input name="Mail" type="email" class="form-control" id="LabelMail"
                                                autocomplete="email" placeholder="name@example.com" required>
                                            <label for="LabelMail">Adresse mail</label>
                                        </div>
                                        <div class="form-floating">
                                            <input name="MDP" type="password" class="form-control" id="LabelMDP"
                                                autocomplete="current-password" aria-describedby="DescriptionMDP" placeholder="Mot de passe" required>
                                            <label for="LabelMDP">Mot de passe</label>
                                        </div>
                                        <div id="DescriptionMDP" class="form-text mb-3"><a
                                                href="https://family.matthieudevilliers.fr/pages/reset-password/">Mot
                                                de passe oublié</a></div>
                                        <div class="text-center">
                                            <button type="submit" class="btn btn-primary">Se connecter</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="text-center mt-3">
                        <a href="https://family.matthieudevilliers.fr/pages/inscription/">
                            Pas de compte ? Je m'inscris
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>

</html>
