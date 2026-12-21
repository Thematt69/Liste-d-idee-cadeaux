<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Inscription</title>
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>

<body class="d-flex flex-column h-100">
    <?php include(__DIR__ . '/../../widgets/navbar/index.php'); ?>
    <main id="main-content" tabindex="-1">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-8 management-page identity-page">
                    <?php
                    $erreurPrenom = $alert && !\App\Support\Validation::text($_POST['Prénom'] ?? null);
                    $erreurNom = $alert && !\App\Support\Validation::text($_POST['Nom'] ?? null);
                    $erreurMail = $alert && (!\App\Support\Validation::email($_POST['Mail'] ?? null) || str_starts_with($alert, 'Création indisponible'));
                    $erreurMotDePasse = $alert && !\App\Support\Validation::newPassword($_POST['MDP'] ?? null);
                    $erreurCgu = $alert && ($_POST['CGU'] ?? null) !== 'on';
                    ?>
                    <h1>Créer un compte</h1>
                    <p>Renseignez vos informations pour créer votre compte.</p>
                    <div class="card management-panel">
                        <div class="card-body">
                            <?php if ($alert) { ?>
                                <div class="alert alert-danger" role="alert" id="erreur-inscription" tabindex="-1" autofocus><?php echo safe_output($alert); ?></div>
                            <?php } ?>
                            <form action="" method="post">
                                <?php csrf_field(); ?>
                                <div class="identity-grid">
                                    <div>
                                        <label for="LabelPrénom" class="form-label">Prénom (obligatoire)</label>
                                        <input name="Prénom" type="text" class="form-control" id="LabelPrénom" autocomplete="given-name" value="<?php echo htmlspecialchars(is_string($_POST['Prénom'] ?? null) ? $_POST['Prénom'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" required <?php if ($erreurPrenom) echo 'aria-invalid="true" aria-describedby="ErreurPrenom"'; ?>>
                                        <?php if ($erreurPrenom) { ?><div id="ErreurPrenom" class="field-error">Indiquez un prénom valide.</div><?php } ?>
                                    </div>
                                    <div>
                                        <label for="LabelNom" class="form-label">Nom (obligatoire)</label>
                                        <input name="Nom" type="text" class="form-control" id="LabelNom" autocomplete="family-name" value="<?php echo htmlspecialchars(is_string($_POST['Nom'] ?? null) ? $_POST['Nom'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" required <?php if ($erreurNom) echo 'aria-invalid="true" aria-describedby="ErreurNom"'; ?>>
                                        <?php if ($erreurNom) { ?><div id="ErreurNom" class="field-error">Indiquez un nom valide.</div><?php } ?>
                                    </div>
                                    <div>
                                        <label for="LabelMail" class="form-label">Adresse e-mail (obligatoire)</label>
                                        <input name="Mail" type="email" class="form-control" id="LabelMail" autocomplete="email" value="<?php echo htmlspecialchars(is_string($_POST['Mail'] ?? null) ? $_POST['Mail'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" required <?php if ($erreurMail) echo 'aria-invalid="true" aria-describedby="ErreurMail"'; ?>>
                                        <?php if ($erreurMail) { ?><div id="ErreurMail" class="field-error"><?php echo str_starts_with($alert, 'Création indisponible') ? "Création indisponible avec ces informations." : "Indiquez une adresse e-mail valide."; ?></div><?php } ?>
                                    </div>
                                    <div>
                                        <label for="LabelMDP" class="form-label">Mot de passe (obligatoire)</label>
                                        <input name="MDP" type="password" class="form-control" id="LabelMDP" autocomplete="new-password" aria-describedby="DescriptionMDP<?php if ($erreurMotDePasse) echo ' ErreurMDP'; ?>" required <?php if ($erreurMotDePasse) echo 'aria-invalid="true"'; ?>>
                                        <div id="DescriptionMDP" class="form-hint">Choisissez une phrase de passe d’au moins 15 caractères, de 72 octets UTF-8 maximum. Les espaces et caractères spéciaux sont acceptés, sans transformation.</div>
                                        <?php if ($erreurMotDePasse) { ?><div id="ErreurMDP" class="field-error">Vérifiez le mot de passe et saisissez-le à nouveau.</div><?php } ?>
                                    </div>
                                    <div class="identity-wide">
                                        <div class="form-check">
                                            <input name="CGU" class="form-check-input" type="checkbox" id="LabelCGU" required <?php if (($_POST['CGU'] ?? null) === 'on') echo 'checked'; ?> <?php if ($erreurCgu) echo 'aria-invalid="true" aria-describedby="ErreurCGU"'; ?>>
                                            <label class="form-check-label" for="LabelCGU">J'accepte les <a href="https://family.matthieudevilliers.fr/pages/cgu/">conditions générales d'utilisation</a> (obligatoire)</label>
                                        </div>
                                        <?php if ($erreurCgu) { ?><div id="ErreurCGU" class="field-error">Acceptez les conditions pour créer votre compte.</div><?php } ?>
                                    </div>
                                    <div class="identity-wide">
                                        <p>Les informations sur vos données personnelles et vos droits sont disponibles dans les <a href="https://family.matthieudevilliers.fr/pages/mentions-legales/#donnees-personnelles">mentions légales</a>.</p>
                                        <div class="management-actions"><button type="submit" class="btn btn-primary">Créer mon compte</button></div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <p>Vous avez déjà un compte ? <a href="https://family.matthieudevilliers.fr/pages/connexion/">Se connecter</a></p>
                </div>
            </div>
        </div>
    </main>
    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>
</html>
