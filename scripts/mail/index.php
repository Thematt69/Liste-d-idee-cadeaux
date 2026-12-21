<?php

function envoiMail(string $to, string $subject, string $message, bool $copieWebmaster = true): bool
{
    try {
        return transmettreMail($to, $subject, $message, $copieWebmaster);
    } catch (Throwable) {
        // La récupération conserve sa réponse générique même si le transport échoue.
        return false;
    }
}

/** Un refus explicite vaut false ; une exception laisse la remise incertaine. */
function transmettreMail(string $to, string $subject, string $message, bool $copieWebmaster): bool
{
    $to = html_entity_decode($to, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || strpbrk($subject, "\r\n\0") !== false) {
        return false;
    }

    $config = private_configuration()['mail'];
    $headers = array(
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'Reply-To: ' . $config['reply_to'],
        'From: ' . $config['from'],
    );
    if ($copieWebmaster) {
        $headers[] = 'Bcc: ' . $config['webmaster'];
    }

    // Ne pas confondre un diagnostic émis pendant la remise avec un refus certain.
    set_error_handler(static function (): never {
        throw new RuntimeException('Résultat du transport de courriel incertain.');
    }, E_WARNING);
    try {
        return mail($to, $subject, $message, implode("\r\n", $headers));
    } finally {
        restore_error_handler();
    }
}
