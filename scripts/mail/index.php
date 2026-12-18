<?php

require_once __DIR__ . '/../config/index.php';

function envoiMail(string $to, string $subject, string $message, bool $copieWebmaster = true): bool
{
    return (new \App\Mail\ConfiguredMailer(app_configuration()))->send($to, $subject, $message, $copieWebmaster);
}
