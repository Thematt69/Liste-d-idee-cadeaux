<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Mon compte</title>
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>

<body class="d-flex flex-column h-100">
    <?php include(__DIR__ . '/../../widgets/navbar/index.php'); ?>
    <main id="main-content" tabindex="-1">
        <div class="container management-page identity-page">
            <?php
            $donnees = $view['profile'];
            if (!$donnees) {
                exit('Compte indisponible.');
            }
            $valeurs = [
                'Prénom' => $alert && is_string($_POST['Prénom'] ?? null) ? htmlspecialchars($_POST['Prénom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : safe_output($donnees['prenom']),
                'Nom' => $alert && is_string($_POST['Nom'] ?? null) ? htmlspecialchars($_POST['Nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : safe_output($donnees['nom']),
                'Mail' => $alert && is_string($_POST['Mail'] ?? null) ? htmlspecialchars($_POST['Mail'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : safe_output($donnees['mail']),
            ];
            $erreurPrenom = $alert && !\App\Support\Validation::text($_POST['Prénom'] ?? null);
            $erreurNom = $alert && !\App\Support\Validation::text($_POST['Nom'] ?? null);
            $erreurMail = $alert && (!\App\Support\Validation::email($_POST['Mail'] ?? null) || $alert === 'Cette adresse mail est déjà utilisée.');
            $erreurMotDePasse = $alert && (!\App\Support\Validation::existingPassword($_POST['MDP'] ?? null) || $alert === 'Mot de passe incorrect !');
            $nouveauMotDePasse = $_POST['NewMDP'] ?? '';
            $erreurNouveau = $alert && (($nouveauMotDePasse !== '' && !\App\Support\Validation::newPassword($nouveauMotDePasse)) || $alert === 'Mots de passe identiques !');
            ?>
            <h1>Mon compte</h1>
            <p><?php echo safe_output($donnees['prenom'] . ' ' . strtoupper($donnees['nom'])); ?></p>
            <?php if ($alert) { ?>
                <div class="alert alert-danger" role="alert" id="erreur-compte" tabindex="-1" autofocus><?php echo safe_output($alert); ?></div>
            <?php } elseif ($info) { ?>
                <div class="alert alert-success" role="status" tabindex="-1" autofocus><?php echo safe_output($info); ?></div>
            <?php } ?>
            <section class="card management-panel" aria-labelledby="titre-profil">
                <div class="card-body">
                    <h2 id="titre-profil">Mes informations</h2>
                    <form action="" method="post">
                        <?php csrf_field(); ?>
                        <div class="identity-grid">
                            <div>
                                <label for="LabelPrénom" class="form-label">Prénom (obligatoire)</label>
                                <input name="Prénom" type="text" class="form-control" id="LabelPrénom" autocomplete="given-name" value="<?php echo $valeurs['Prénom']; ?>" required <?php if ($erreurPrenom) echo 'aria-invalid="true" aria-describedby="ErreurPrenom"'; ?>>
                                <?php if ($erreurPrenom) { ?><div id="ErreurPrenom" class="field-error">Indiquez un prénom valide.</div><?php } ?>
                            </div>
                            <div>
                                <label for="LabelNom" class="form-label">Nom (obligatoire)</label>
                                <input name="Nom" type="text" class="form-control" id="LabelNom" autocomplete="family-name" value="<?php echo $valeurs['Nom']; ?>" required <?php if ($erreurNom) echo 'aria-invalid="true" aria-describedby="ErreurNom"'; ?>>
                                <?php if ($erreurNom) { ?><div id="ErreurNom" class="field-error">Indiquez un nom valide.</div><?php } ?>
                            </div>
                            <div class="identity-wide">
                                <label for="LabelMail" class="form-label">Adresse e-mail (obligatoire)</label>
                                <input name="Mail" type="email" class="form-control" id="LabelMail" autocomplete="email" aria-describedby="DescriptionMail<?php if ($erreurMail) echo ' ErreurMail'; ?>" value="<?php echo $valeurs['Mail']; ?>" required <?php if ($erreurMail) echo 'aria-invalid="true"'; ?>>
                                <div id="DescriptionMail" class="form-hint">Cette adresse permet de vous transmettre les informations concernant votre compte.</div>
                                <?php if ($erreurMail) { ?><div id="ErreurMail" class="field-error"><?php echo $alert === 'Cette adresse mail est déjà utilisée.' ? 'Cette adresse est déjà utilisée.' : 'Indiquez une adresse e-mail valide.'; ?></div><?php } ?>
                            </div>
                            <div>
                                <label for="LabelMDP" class="form-label">Mot de passe actuel (obligatoire)</label>
                                <input name="MDP" type="password" class="form-control" id="LabelMDP" autocomplete="current-password" aria-describedby="DescriptionMDP<?php if ($erreurMotDePasse) echo ' ErreurMDP'; ?>" required <?php if ($erreurMotDePasse) echo 'aria-invalid="true"'; ?>>
                                <div id="DescriptionMDP" class="form-hint">Nécessaire pour enregistrer vos modifications.</div>
                                <?php if ($erreurMotDePasse) { ?><div id="ErreurMDP" class="field-error">Vérifiez votre mot de passe actuel.</div><?php } ?>
                            </div>
                            <div>
                                <label for="LabelNewMDP" class="form-label">Nouveau mot de passe (facultatif)</label>
                                <input name="NewMDP" type="password" class="form-control" id="LabelNewMDP" autocomplete="new-password" aria-describedby="DescriptionNewMDP<?php if ($erreurNouveau) echo ' ErreurNewMDP'; ?>" <?php if ($erreurNouveau) echo 'aria-invalid="true"'; ?>>
                                <div id="DescriptionNewMDP" class="form-hint">Laissez vide pour le conserver. Sinon, au moins 15 caractères, de 72 octets UTF-8 maximum, sans transformation.</div>
                                <?php if ($erreurNouveau) { ?><div id="ErreurNewMDP" class="field-error"><?php echo $alert === 'Mots de passe identiques !' ? 'Choisissez un mot de passe différent du mot de passe actuel.' : 'Vérifiez le nouveau mot de passe et saisissez-le à nouveau.'; ?></div><?php } ?>
                            </div>
                            <div class="identity-wide management-actions">
                                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
            <section class="card management-panel" aria-labelledby="historique-connexion">
                <div class="card-body">
                    <h2 id="historique-connexion">Historique de connexion</h2>
                    <p>Vos dix dernières connexions.</p>
                    <?php if (!$view['history']) { ?>
                        <p>Aucune connexion enregistrée.</p>
                    <?php } else { ?>
                        <div class="table-responsive">
                            <table class="table align-middle" aria-labelledby="historique-connexion">
                                <caption class="visually-hidden">Historique des dix dernières connexions</caption>
                                <thead>
                                    <tr><th scope="col">Date</th><th scope="col">Adresse IP</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($view['history'] as $connexion) {
                                        $date = new DateTime($connexion['connected_to']); ?>
                                        <tr>
                                            <td><?php echo safe_output($date->format('d/m/Y H:i:s')); ?></td>
                                            <td><?php echo safe_output($connexion['adresse_ip_v4']); ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php } ?>
                </div>
            </section>
        </div>
    </main>
    <?php include(__DIR__ . '/../../widgets/footer/index.php'); ?>
</body>
</html>
