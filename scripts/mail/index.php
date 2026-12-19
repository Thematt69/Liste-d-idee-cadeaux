<?php

function envoiMail(string $to, string $subject, string $message, bool $copieWebmaster = true): bool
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

    try {
        return @mail($to, $subject, $message, implode("\r\n", $headers));
    } catch (Throwable $e) {
        return false;
    }
}
