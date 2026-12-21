<!DOCTYPE html>
<html lang="fr" class="h-100">

<head>
    <title>Listes d'idées cadeau - Panel Admin</title>
    <?php include('../../widgets/import/index.php'); ?>
</head>

<body class="d-flex flex-column h-100">
    <?php include('../../widgets/navbar/index.php'); ?>
    <main id="main-content" tabindex="-1">
        <div class="container management-page admin-page">
            <h1>Panel Admin</h1>
            <p>Créez une notification et envoyez-la aux comptes sélectionnés.</p>
            <?php if ($alert) { ?>
                <div class="alert alert-danger" id="erreur-admin" role="alert" tabindex="-1" autofocus><?php echo safe_output($alert); ?></div>
            <?php } elseif ($info) { ?>
                <div class="alert alert-success" role="status" tabindex="-1" autofocus><?php echo safe_output($info); ?></div>
            <?php } ?>
            <section class="card management-panel" aria-labelledby="titre-notification">
                <div class="card-body">
                    <h2 id="titre-notification">Notification</h2>
                    <form action="" method="post" <?php if ($alert) echo 'aria-describedby="erreur-admin"'; ?>>
                        <?php csrf_field(); ?><input type="hidden" name="submission" value="<?php echo safe_output($submission); ?>">
                        <p id="aide-admin" class="form-hint">Titre : 255 caractères maximum. Message : 65 535 octets UTF-8 maximum.<?php if ($alert) echo ' Corrigez les informations signalées ci-dessus.'; ?></p><div class="admin-fields">
                            <div>
                                <label for="LabelTitre" class="form-label">Titre (obligatoire)</label>
                                <input name="Titre" type="text" class="form-control" id="LabelTitre" maxlength="255" value="<?php echo htmlspecialchars($values['Titre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" aria-describedby="aide-admin" required>
                            </div>
                            <div>
                                <label for="Comptes" class="form-label">Destinataires (obligatoire)</label>
                                <select class="form-select" id="Comptes" name="Comptes[]" multiple size="7" aria-describedby="aide-destinataires" required>
                                    <option <?php if (in_array('tous', $values['Comptes'], true)) echo 'selected'; ?> value="tous">Tous les comptes</option>
                                    <?php foreach ($comptes as $donnees) { ?>
                                        <option <?php if (in_array((string) $donnees['id'], $values['Comptes'], true)) echo 'selected'; ?> value="<?php echo (int) $donnees['id']; ?>"><?php echo safe_output($donnees['prenom'] . " " . strtoupper($donnees['nom']) . " - " . $donnees['mail']); ?></option>
                                    <?php } ?>
                                    <?php $unavailable = array_diff($values['Comptes'], ['tous'], array_column($comptes, 'id'));
                                    foreach ($unavailable as $selected) { ?>
                                        <option selected value="<?php echo htmlspecialchars($selected, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">Compte n°<?php echo htmlspecialchars($selected, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> — indisponible</option>
                                    <?php } ?>
                                </select>
                                <div id="aide-destinataires" class="form-hint">Choisissez « Tous les comptes » seul, ou sélectionnez un ou plusieurs comptes. Au clavier, utilisez Ctrl ou Commande pour sélectionner plusieurs destinataires.<?php if ($unavailable) echo ' Désélectionnez explicitement les comptes indisponibles pour continuer.'; ?></div>
                            </div>
                            <div>
                                <label for="LabelMessage" class="form-label">Message (obligatoire)</label>
                                <textarea name="Message" class="form-control" id="LabelMessage" rows="5" aria-describedby="aide-admin" required><?php echo htmlspecialchars($values['Message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></textarea>
                            </div>
                        </div>
                        <div class="management-actions">
                            <button type="submit" class="btn btn-primary">Enregistrer la notification</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </main>
    <?php include('../../widgets/footer/index.php'); ?>
</body>
</html>
