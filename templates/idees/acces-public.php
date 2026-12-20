<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Accéder à la liste</title>
    <?php include(__DIR__ . '/../../widgets/import/index.php'); ?>
</head>
<body>
<main class="container management-page" id="main-content">
    <h1>Accéder à la liste</h1>
    <form action="" method="post" id="acces-public">
        <?php csrf_field(); ?>
        <input type="hidden" name="acces_public" value="1">
        <button class="btn btn-primary" type="submit">Accéder à la liste</button>
    </form>
</main>
    <?php if ($autoSubmit) { ?>
        <script>document.getElementById('acces-public').submit();</script>
    <?php } ?>
</body></html>
