<?php
// Vérifier que $bdd est disponible
if (!isset($bdd) || !($bdd instanceof PDO)) {
    return;
}

// Vérifier que la session est disponible
if (!isset($_SESSION['id_compte'])) {
    return;
}

$notificationRepository = new \App\Repository\NotificationRepository($bdd);
$notifications = $notificationRepository->unreadForAccount($_SESSION['id_compte']);

// Ne créer le conteneur que s'il y a des notifications
if (count($notifications) > 0) {
    echo '<section class="toast-container notification-container" aria-label="Notifications non lues">';

    foreach ($notifications as $notification) {
        $datetime = new DateTime($notification["created_to"]);
        $notifId = intval($notification["id"]);
        $notifTitre = notification_output($notification["titre"], $notification["content_format"]);
        $notifMessage = notification_output($notification["message"], $notification["content_format"]);
        $notifDate = $datetime->format("d/m/Y H:i");
?>
        <div class="toast show notification" role="status" aria-live="polite" aria-atomic="true" id="toast-<?php echo $notifId; ?>">
            <div class="toast-header">
                <i class="bi bi-bell" aria-hidden="true"></i>
                <strong class="me-auto"><?php echo $notifTitre; ?></strong>
                <small><?php echo $notifDate; ?></small>
            </div>
            <div class="toast-body">
                <p><?php echo $notifMessage; ?></p>
                <p class="notification-error" role="alert" hidden>Impossible de confirmer la lecture. Réessayez ou rechargez la page.</p>
                <form action="/scripts/mark-notif-read/" method="post" class="notification-read-form">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="notif_id" value="<?php echo $notifId; ?>">
                    <input type="hidden" name="response" value="html">
                    <button type="submit" class="btn btn-outline-primary notif-close-btn" aria-label="Marquer comme lue : <?php echo $notifTitre; ?>">Marquer comme lue</button>
                </form>
            </div>
        </div>
<?php
    }

    echo '</section>';
}

?>
