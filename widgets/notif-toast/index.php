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
    // Conteneur pour les toasts (position fixe en bas à droite)
    echo '<div class="toast-container position-fixed bottom-0 end-0 p-5">';

    foreach ($notifications as $notification) {
        $datetime = new DateTime($notification["created_to"]);
        $notifId = intval($notification["id"]);
        $notifTitre = safe_output($notification["titre"]);
        $notifMessage = safe_output($notification["message"]);
        $notifDate = $datetime->format("d/m/Y H:i");
?>
        <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true" id="toast-<?php echo $notifId; ?>" data-notif-id="<?php echo $notifId; ?>">
            <div class="toast-header bg-info-subtle text-info-emphasis">
                <i class="bi bi-bell me-3"></i>
                <strong class="me-auto"><?php echo $notifTitre; ?></strong>
                <small><?php echo $notifDate; ?></small>
                <button type="button" class="btn-close ms-3 notif-close-btn" aria-label="Fermer"></button>
            </div>
            <div class="toast-body">
                <?php echo $notifMessage; ?>
            </div>
        </div>
<?php
    }

    echo '</div>';
}

?>