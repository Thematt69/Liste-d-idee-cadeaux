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

// Définir le type de contenu JSON
header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['id_compte'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

// Vérifier que c'est une requête POST avec un ID de notification
if (\App\Http\RequestValidation::isPost($_SERVER) && isset($_POST['notif_id'])) {
    $notif_id = $_POST['notif_id'];
    
    // Valider que l'ID de notification est un entier strictement positif
    if (!\App\Support\Validation::id($notif_id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID de notification invalide']);
        exit();
    }
    
    $repository = new \App\Repository\NotificationRepository($bdd);
    $marked = $repository->markRead($notif_id, $_SESSION['id_compte']);
    
    if ($marked) {
        echo json_encode(['success' => true]);
        exit();
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Notification non trouvée ou déjà lue']);
        exit();
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Requête invalide']);
    exit();
}
?>
