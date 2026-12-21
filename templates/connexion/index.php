<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Connexion</title>
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>

<body class="d-flex flex-column h-100">
    <?php include(__DIR__ . '/../../widgets/navbar/index.php'); ?>
    <main id="main-content" tabindex="-1">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-md-9 col-lg-6 management-page identity-page">
                    <h1>Connexion</h1>
                    <p>Connectez-vous pour retrouver vos listes d'idées.</p>
                    <div class="card management-panel">
                        <div class="card-body">
                            <?php if ($alert) { ?>
                                <div class="alert alert-danger" role="alert" id="erreur-connexion" tabindex="-1" autofocus><?php echo safe_output($alert); ?></div>
                            <?php } ?>
                            <form action="" method="post">
                                <?php csrf_field(); ?>
                                <div class="identity-fields">
                                    <div>
                                        <label for="LabelMail" class="form-label">Adresse e-mail (obligatoire)</label>
                                        <input name="Mail" type="email" class="form-control" id="LabelMail" autocomplete="username" value="<?php echo htmlspecialchars(is_string($_POST['Mail'] ?? null) ? $_POST['Mail'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" required <?php if ($alert) echo 'aria-describedby="erreur-connexion"'; ?>>
                                    </div>
                                    <div>
                                        <label for="LabelMDP" class="form-label">Mot de passe (obligatoire)</label>
                                        <input name="MDP" type="password" class="form-control" id="LabelMDP" autocomplete="current-password" required <?php if ($alert) echo 'aria-describedby="erreur-connexion"'; ?>>
                                    </div>
                                    <a href="https://family.matthieudevilliers.fr/pages/reset-password/">Mot de passe oublié ?</a>
                                    <div class="management-actions">
                                        <button type="submit" class="btn btn-primary">Se connecter</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <p>Pas encore de compte ? <a href="https://family.matthieudevilliers.fr/pages/inscription/">Créer un compte</a></p>
                </div>
            </div>
        </div>
    </main>
    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>
</html>
