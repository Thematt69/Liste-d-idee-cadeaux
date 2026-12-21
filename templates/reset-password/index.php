<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Réinitialiser votre mot de passe</title>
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
                <div class="col-12 col-md-9 col-lg-6 management-page identity-page">
                    <h1>Mot de passe oublié</h1>
                    <?php if ($alert) { ?>
                        <div class="alert alert-danger" role="alert" id="erreur-recuperation" tabindex="-1" autofocus><?php echo safe_output($alert); ?></div>
                    <?php } elseif ($info) { ?>
                        <div class="alert alert-success" role="status" tabindex="-1" autofocus><?php echo safe_output($info); ?></div>
                    <?php } ?>
                    <?php if (isset($_GET['reset']) && !$info) { ?>
                        <p>Indiquez l'adresse e-mail de votre compte et choisissez un nouveau mot de passe.</p>
                        <div class="card management-panel">
                            <div class="card-body">
                                <form action="" method="post">
                                    <?php csrf_field(); ?>
                                    <div class="identity-fields">
                                        <div>
                                            <label for="LabelMail" class="form-label">Adresse e-mail (obligatoire)</label>
                                            <input name="Mail" type="email" class="form-control" id="LabelMail" autocomplete="email" value="<?php echo htmlspecialchars(is_string($_POST['Mail'] ?? null) ? $_POST['Mail'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" required <?php if ($invalide) echo 'disabled aria-disabled="true" aria-describedby="erreur-recuperation"'; ?>>
                                        </div>
                                        <div>
                                            <label for="LabelMDP" class="form-label">Nouveau mot de passe (obligatoire)</label>
                                            <input name="MDP" type="password" class="form-control" id="LabelMDP" autocomplete="new-password" aria-describedby="DescriptionMDP<?php if ($invalide) echo ' erreur-recuperation'; ?>" required <?php if ($invalide) echo 'disabled aria-disabled="true"'; ?>>
                                            <div id="DescriptionMDP" class="form-hint">Choisissez une phrase de passe d’au moins 15 caractères, de 72 octets UTF-8 maximum. Les espaces et caractères spéciaux sont acceptés, sans transformation.</div>
                                        </div>
                                        <div class="management-actions">
                                            <button type="submit" name="reset" value="<?php echo $invalide ? '' : safe_output($token); ?>" class="btn btn-primary" <?php echo $invalide ? 'disabled aria-disabled="true"' : ''; ?>>Réinitialiser le mot de passe</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php if ($invalide && !$indisponible) { ?><p><a href="https://family.matthieudevilliers.fr/pages/reset-password/">Demander un nouveau lien</a></p><?php } ?>
                    <?php } elseif (!isset($_GET['reset'])) { ?>
                        <p>Indiquez votre adresse e-mail. Si elle correspond à un compte, nous vous enverrons un lien de réinitialisation.</p>
                        <div class="card management-panel">
                            <div class="card-body">
                                <form action="" method="post">
                                    <?php csrf_field(); ?>
                                    <div class="identity-fields">
                                        <div>
                                            <label for="LabelMail" class="form-label">Adresse e-mail (obligatoire)</label>
                                            <input name="Mail" type="email" class="form-control" id="LabelMail" autocomplete="email" value="<?php echo htmlspecialchars(is_string($_POST['Mail'] ?? null) ? $_POST['Mail'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" required <?php if ($invalide) echo 'disabled aria-disabled="true"'; ?> <?php if ($alert) echo 'aria-describedby="erreur-recuperation"'; ?>>
                                        </div>
                                        <div class="identity-captcha">
                                            <div class="g-recaptcha" data-sitekey="<?php echo safe_output(private_configuration()['recaptcha']['site_key']); ?>"></div>
                                        </div>
                                        <div class="management-actions">
                                            <button type="submit" class="btn btn-primary" <?php echo $invalide ? 'disabled aria-disabled="true"' : ''; ?>>Demander la réinitialisation</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php } ?>
                    <p><a href="https://family.matthieudevilliers.fr/pages/connexion/">Retour à la connexion</a></p>
                </div>
            </div>
        </div>
    </main>
    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>
</html>
