<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Inscription</title>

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
                    if ($alert) {
                    ?>
                        <div class="alert alert-danger fade show" role="alert">
                            <strong><?php echo safe_output($alert); ?></strong>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    <?php
                    }
                    ?>
                    <h1 class="text-center mb-4">Inscription</h1>
                    <div class="card">
                        <div class="card-body">
                            <form action="" method="post">
                                <?php csrf_field(); ?>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input name="Prénom" type="text" class="form-control" id="LabelPrénom"
                                                autocomplete="given-name" placeholder="Prénom" required>
                                            <label for="LabelPrénom">Prénom</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input name="Nom" type="text" class="form-control" id="LabelNom"
                                                autocomplete="family-name" placeholder="Nom" required>
                                            <label for="LabelNom">Nom</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input name="MDP" type="password" class="form-control" id="LabelMDP"
                                                autocomplete="new-password" aria-describedby="DescriptionMDP" placeholder="Mot de passe" required>
                                            <label for="LabelMDP">Mot de passe</label>
                                        </div>
                                        <div id="DescriptionMDP" class="form-text mb-3">Votre mot de passe
                                            est enregistré dans un format haché, il est impossible pour nous de le
                                            récupérer.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input name="Mail" type="email" class="form-control" id="LabelMail"
                                                autocomplete="email" aria-describedby="DescriptionMail" placeholder="Adresse mail" required>
                                            <label for="LabelMail">Adresse mail</label>
                                        </div>
                                        <div id="DescriptionMail" class="form-text mb-3">Votre adresse mail
                                            nous permet de vous transmet toutes les informations vous
                                            concernant.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-field">
                                            <input name="CGU" class="check" type="checkbox" id="LabelCGU"
                                                required>
                                            <label for="LabelCGU">
                                                J'accepte les <a
                                                    href="https://family.matthieudevilliers.fr/pages/cgu/">Conditions
                                                    Général d'Utilisation</a>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-12 text-center">
                                        <p class="small text-body-secondary">
                                            Les informations sur le traitement de vos données personnelles et vos droits sont disponibles dans les <a href="https://family.matthieudevilliers.fr/pages/mentions-legales/#donnees-personnelles">mentions légales</a>.
                                        </p>
                                        <button type="submit" class="btn btn-primary">S'inscrire</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="text-center mt-3">
                        <a href="https://family.matthieudevilliers.fr/pages/connexion/">
                            Déjà un compte ? Je me connecte
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>

</html>
