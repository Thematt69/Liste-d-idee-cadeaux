<?php
include('../session/index.php');

// Vérifier HTTPS avant d'inclure verif/index.php pour éviter une redirection en GET
if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'HTTPS requis']);
    exit();
}

include('../verif/index.php');

$html = ($_POST['response'] ?? null) === 'html'
    && !str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
header('Content-Type: ' . ($html ? 'text/plain; charset=UTF-8' : 'application/json'));

function notification_read_error(int $status, string $message, bool $html): never
{
    http_response_code($status);
    echo $html ? $message : json_encode(['success' => false, 'message' => $message]);
    exit();
}

if (!isset($_SESSION['id_compte'])) {
    notification_read_error(401, 'Non autorisé', $html);
}

if (!\App\Http\RequestValidation::isPost($_SERVER) || !isset($_POST['notif_id'])) {
    notification_read_error(400, 'Requête invalide', $html);
}
if (!\App\Support\Validation::id($_POST['notif_id'])) {
    notification_read_error(400, 'ID de notification invalide', $html);
}

$repository = new \App\Repository\NotificationRepository($bdd);
if (!$repository->markRead($_POST['notif_id'], $_SESSION['id_compte'])) {
    notification_read_error(400, 'Notification non trouvée', $html);
}
if ($html) {
    header('Location: /pages/listes/', true, 303);
    exit();
}
echo json_encode(['success' => true]);
