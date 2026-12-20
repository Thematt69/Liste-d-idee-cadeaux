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
                <div class="alert alert-danger" role="alert" tabindex="-1" autofocus><?php echo safe_output($alert); ?></div>
            <?php } elseif ($info) { ?>
                <div class="alert alert-success" role="status" tabindex="-1" autofocus><?php echo safe_output($info); ?></div>
            <?php } ?>
            <section class="card management-panel" aria-labelledby="titre-notification">
                <div class="card-body">
                    <h2 id="titre-notification">Notification</h2>
                    <form action="" method="post">
                        <?php csrf_field(); ?>
                        <div class="admin-fields">
                            <div>
                                <label for="LabelTitre" class="form-label">Titre (obligatoire)</label>
                                <input name="Titre" type="text" class="form-control" id="LabelTitre" required>
                            </div>
                            <div>
                                <label for="Comptes" class="form-label">Destinataires (obligatoire)</label>
                                <select class="form-select" id="Comptes" name="Comptes[]" multiple size="7" aria-describedby="aide-destinataires" required>
                                    <option selected value="tous">Tous les comptes</option>
                                    <?php foreach ($comptes as $donnees) { ?>
                                        <option value="<?php echo (int) $donnees['id']; ?>"><?php echo safe_output($donnees['prenom'] . " " . strtoupper($donnees['nom']) . " - " . $donnees['mail']); ?></option>
                                    <?php } ?>
                                </select>
                                <div id="aide-destinataires" class="form-hint">Choisissez « Tous les comptes » seul, ou sélectionnez un ou plusieurs comptes. Au clavier, utilisez Ctrl ou Commande pour sélectionner plusieurs destinataires.</div>
                            </div>
                            <div>
                                <label for="LabelMessage" class="form-label">Message (obligatoire)</label>
                                <textarea name="Message" class="form-control" id="LabelMessage" rows="5" required></textarea>
                            </div>
                        </div>
                        <div class="management-actions">
                            <button type="submit" class="btn btn-primary">Créer et envoyer</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </main>
    <?php include('../../widgets/footer/index.php'); ?>
</body>
</html>
