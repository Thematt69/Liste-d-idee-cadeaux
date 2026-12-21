<?php

require __DIR__ . '/../../scripts/output/index.php';
require __DIR__ . '/../../src/Service/NotificationMailer.php';

$sent = [];
$mailer = new \App\Service\NotificationMailer(
    static function (string $to, string $subject, string $body, bool $bcc) use (&$sent): bool {
        $sent[] = compact('to', 'subject', 'body', 'bcc');
        return count($sent) !== 4;
    },
    Closure::fromCallable('safe_output')
);

if (!$mailer->passwordReset('fixture@example.invalid', str_repeat('a', 64))
    || !$mailer->reservation('fixture@example.invalid', '<script>', 'list&test', true)
    || !$mailer->reservation('fixture@example.invalid', 'Autre', 'list', false)
    || $mailer->administrative('fixture@example.invalid', '<script>', "Bonjour\n<script>")) {
    throw new RuntimeException('Unexpected mail transport result.');
}
if ($sent[0]['bcc'] || $sent[1]['bcc'] || $sent[2]['bcc'] || !$sent[3]['bcc']
    || !str_contains($sent[0]['body'], 'reset=' . str_repeat('a', 64))
    || !str_contains($sent[1]['body'], '&lt;script&gt;')
    || !str_contains($sent[1]['body'], 'liste=list%26test')
    || !str_contains($sent[2]['body'], 'achetée par le propriétaire')
    || !str_contains($sent[3]['body'], '&lt;script&gt;')
    || str_contains($sent[1]['body'] . $sent[3]['body'], '<script>')) {
    throw new RuntimeException('Mail privacy or escaping regression.');
}
if (notification_output('Été &eacute; &amp; <strong>', 'legacy') !== 'Été é &amp; &lt;strong&gt;'
    || notification_output('Été 🎁 &copy; &amp; <strong>', 'plain-v1') !== 'Été 🎁 &amp;copy; &amp;amp; &lt;strong&gt;') {
    throw new RuntimeException('Notification format or escaping regression.');
}
echo "OK mail templates, privacy and transport failure\n";
