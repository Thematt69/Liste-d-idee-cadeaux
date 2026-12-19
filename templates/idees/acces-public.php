<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><title>Accéder à la liste</title></head>
<body>
    <form action="" method="post" id="acces-public">
        <?php csrf_field(); ?>
        <input type="hidden" name="acces_public" value="1">
        <button type="submit">Accéder à la liste</button>
    </form>
    <?php if ($autoSubmit) { ?>
        <script>document.getElementById('acces-public').submit();</script>
    <?php } ?>
</body></html>
