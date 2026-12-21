<?php

include('../../scripts/session/index.php');

include('../../scripts/verif/index.php');
include('../../scripts/mail/index.php');

if (isset($_SESSION['id_compte'])) {
    header('Location: https://family.matthieudevilliers.fr/pages/listes/');
    exit();
}

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$resetRepository = new \App\Repository\PasswordResetRepository($bdd);
$resetService = new \App\Service\PasswordResetService($bdd, $resetRepository);

$alert = false;
$info = false;
$invalide = false;
$indisponible = false;
$token = isset($_GET['reset']) && is_string($_GET['reset']) ? $_GET['reset'] : '';

try {
    if (isset($_POST['reset'])) {
        $tokenPost = $_POST['reset'];
        $mail = $_POST['Mail'] ?? null;
        $motDePasse = $_POST['MDP'] ?? null;
        if (\App\Http\RequestValidation::passwordReset($token, $_POST)
            && $resetService->complete($tokenPost, $mail, $motDePasse)) {
            $info = 'Votre mot de passe a bien été modifié. Vous pouvez vous connecter.';
            $token = '';
        } else {
            $invalide = !\App\Support\Validation::resetToken($token) || !$resetService->isValid($token);
            $alert = $invalide ? "Le lien n'est plus valide !" : 'Vérifiez votre adresse e-mail et votre nouveau mot de passe.';
        }
    } elseif (isset($_GET['reset'])) {
        $invalide = !\App\Support\Validation::resetToken($token);
        if (!$invalide) {
            $invalide = !$resetService->isValid($token);
        }
        if ($invalide) {
            $alert = "Le lien n'est plus valide !";
        }
    } elseif (isset($_POST['Mail'])) {
        $mail = $_POST['Mail'];
        $captcha = $_POST['g-recaptcha-response'] ?? null;
        $allowed = (new \App\Security\AttemptLimiter($bdd))->allow('recovery', connection_address($_SERVER['REMOTE_ADDR'] ?? null));
        if (!$allowed) {
            http_response_code(429);
            header('Retry-After: 900');
            $alert = 'Trop de demandes depuis cette connexion. Réessayez plus tard.';
        } elseif (!\App\Support\Validation::email($mail) || !is_string($captcha) || trim($captcha) === '') {
            $alert = 'Adresse mail ou CAPTCHA invalide.';
        } else {
            $url = 'https://www.google.com/recaptcha/api/siteverify';
            $data = array('secret' => private_configuration()['recaptcha']['secret_key'], 'response' => $captcha);
            $options = array('http' => array(
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($data),
                'follow_location' => 0,
                'timeout' => 5
            ));
            $result = @file_get_contents($url, false, stream_context_create($options));
            $captchaResult = $result === false ? null : json_decode($result);
            if (($captchaResult->success ?? false) !== true) {
                $alert = 'CAPTCHA invalide ou indisponible.';
            } else {
                $demande = $resetService->issue($mail);
                if ($demande) {
                    // La collation SQL peut rapprocher deux adresses : envoyer à celle enregistrée.
                    $mailer = new \App\Service\NotificationMailer(
                        \Closure::fromCallable('envoiMail'),
                        \Closure::fromCallable('safe_output')
                    );
                    if (!$mailer->passwordReset($demande['mail'], $demande['token'])) {
                        $resetRepository->deleteToken($demande['hash']);
                    }
                }
                $info = "Si cette adresse correspond à un compte, un lien de réinitialisation sera envoyé.";
            }
        }
    }
} catch (Throwable $e) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    error_log('Échec de la récupération de compte.');
    http_response_code(503);
    $info = false;
    $invalide = true;
    $indisponible = true;
    $alert = 'Service temporairement indisponible. Réessayez plus tard.';
}

require __DIR__ . '/../../templates/reset-password/index.php';
