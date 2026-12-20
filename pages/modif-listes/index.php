<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');

$accountId = require_account($_SESSION['id_compte'] ?? null);

$alert = false;
$info = false;
$listeId = null;
$erreurNom = false;
$erreurVisibilite = false;
$erreurCoproprietaire = false;
$erreurPartage = false;
$erreurRole = false;
$erreurQuota = false;
// Quota consumed before any target email lookup, including invalid attempts.
$rechercheCompte = !isset($_POST['cancel']) && !isset($_POST['delete'])
    && (isset($_POST['share']) || (isset($_POST['Nom']) && !isset($_GET['liste'])
        && (isset($_POST['Co-propriétaire']) || ($_GET['type'] ?? '') === 'duo')));
if ($rechercheCompte && !(new \App\Security\AttemptLimiter($bdd))->allowSharing($accountId, connection_address($_SERVER['REMOTE_ADDR'] ?? null))) {
    $erreurQuota = true;
    $alert = 'Trop de demandes de partage. Réessayez dans 15 minutes.';
    header('Retry-After: 900');
}

if (!\App\Http\RequestValidation::listForm($_GET, $_POST)) {
    $sansNom = $_POST;
    unset($sansNom['Nom']);
    if (!isset($_POST['save']) || !is_string($_POST['Nom'] ?? null)
        || \App\Support\Validation::text($_POST['Nom'])
        || !\App\Http\RequestValidation::listForm($_GET, $sansNom)) {
        http_response_code(400);
        exit();
    }
    $erreurNom = true;
}

$creation = \App\Http\RequestValidation::isListCreation($_GET, $_POST);
$listes = new \App\Repository\ListManagementRepository($bdd);

// Toute mutation d'une liste existante doit viser la liste affichée et son propriétaire.
$modificationListe = isset($_POST['share_delete']) || isset($_POST['delete'])
    || (isset($_POST['Nom']) && isset($_POST['save']) && !$creation)
    || isset($_POST['share']) || isset($_POST['new_droit_auth_id']);

if ($modificationListe) {
    if (!isset($_GET['liste'])) {
        header('Location: https://family.matthieudevilliers.fr/pages/erreur/403.php');
        exit();
    }

    $listeAutorisee = $listes->findOwned($_GET['liste'], $accountId);

    if (!$listeAutorisee) {
        header('Location: https://family.matthieudevilliers.fr/pages/erreur/403.php');
        exit();
    }

    $listeId = (string) $listeAutorisee['id'];
    if (!\App\Http\RequestValidation::listRightsTarget($_POST)) {
        http_response_code(400);
        exit();
    }
    if (!\App\Http\RequestValidation::matchesListId($_POST, $listeId)) {
        header('Location: https://family.matthieudevilliers.fr/pages/erreur/403.php');
        exit();
    }
}
$serviceModification = new \App\Service\ListUpdateService($bdd, $listes);

if (isset($_POST['cancel'])) {
    if (!isset($_GET['liste'])) {
        header('Location: https://family.matthieudevilliers.fr/pages/listes/');
        exit();
    }
    header('Location: https://family.matthieudevilliers.fr/pages/idees/?liste=' . rawurlencode($_GET['liste']));
    exit();
} elseif (isset($_POST['delete'])) {
    if (!$serviceModification->delete($_GET['liste'], $accountId, $listeId)) {
        header('Location: https://family.matthieudevilliers.fr/pages/erreur/403.php');
        exit();
    }
    header('Location: https://family.matthieudevilliers.fr/pages/listes/');
    exit();
} elseif (isset($_POST['Nom'], $_POST['save']) && !$creation) {
    if (!\App\Support\Validation::visibility($_POST['Partage'] ?? null)) {
        $erreurVisibilite = true;
    }

    if (!$erreurNom && !$erreurVisibilite) {
        if (!$serviceModification->update(
            $_GET['liste'], $accountId, $listeId, $_POST['Nom'], $_POST['Partage']
        )) {
            header('Location: https://family.matthieudevilliers.fr/pages/erreur/403.php');
            exit();
        }
        header('Location: https://family.matthieudevilliers.fr/pages/idees/?liste=' . rawurlencode($_GET['liste']));
        exit();
    }
} elseif (isset($_POST['Nom']) && $creation) {

    $erreurVisibilite = !\App\Support\Validation::visibility($_POST['Partage'] ?? null);
    $erreurCoproprietaire = !\App\Http\RequestValidation::listCreation($_GET, $_POST) && !$erreurVisibilite;
    if (!$erreurNom && !$erreurVisibilite && !$erreurCoproprietaire && !$erreurQuota) {
        $coProprietaire = $_POST['Co-propriétaire'] ?? null;
        $service = new \App\Service\ListCreationService($bdd, $listes);
        $rand = $service->create($_POST['Nom'], $_POST['Partage'], $accountId, $coProprietaire);

        if ($rand !== false) {
            header('Location: https://family.matthieudevilliers.fr/pages/idees/?liste=' . $rand);
            exit();
        }
        $erreurCoproprietaire = true;
    }
} elseif (isset($_POST['share']) || isset($_POST['share_delete']) || isset($_POST['new_droit_auth_id'])) {
    if (!\App\Http\RequestValidation::listSharing($_POST)) {
        $erreurPartage = isset($_POST['share']);
        $erreurRole = isset($_POST['new_droit_auth_id']);
        $alert = $erreurPartage ? 'Saisissez une adresse e-mail valide.' : 'Choisissez un droit valide.';
    }

    if (!$erreurPartage && !$erreurRole && !$erreurQuota) {
        $action = isset($_POST['share']) ? 'add' : (isset($_POST['share_delete']) ? 'remove' : 'role');
        $value = $action === 'add' ? $_POST['share_email']
            : ($action === 'remove' ? $_POST['share_delete'] : $_POST['new_droit_auth_id']);
        $result = $serviceModification->share(
            $_GET['liste'], $accountId, $listeId, $action, $value,
            $action === 'role' ? $_POST['new_droit'] : ''
        );
        if (!$result['allowed']) {
            if ($result['redirect']) {
                header('Location: https://family.matthieudevilliers.fr/pages/erreur/403.php');
                exit();
            }
            http_response_code(403);
            exit();
        }
        $alert = $result['alert'] ?? false;
        $info = $result['info'] ?? false;
        if (isset($_POST['new_droit_auth_id'])) {
            header('Location: https://family.matthieudevilliers.fr/pages/modif-listes/?liste=' . rawurlencode($_GET['liste']));
            exit();
        }
    }
}

$controller = new \App\Controller\ListFormController($listes);
$form = $controller->prepare($_GET['liste'] ?? null, isset($_GET['type']) && $_GET['type'] == 'duo', $accountId);
$donnees = $form['data'];
if (($erreurNom || $erreurVisibilite || $erreurCoproprietaire || $erreurQuota) && isset($_POST['Nom']) && $form['canEdit']) {
    http_response_code(400);
    $donnees['nom'] = htmlentities($_POST['Nom']);
    $donnees['partage'] = $erreurVisibilite ? '' : $_POST['Partage'];
}
if ($erreurPartage || $erreurRole) http_response_code(400);
if ($erreurQuota) http_response_code(429);

require __DIR__ . '/../../templates/modif-listes/index.php';
