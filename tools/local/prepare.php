<?php
// One-shot container, dedicated named volumes only. Never read host configuration.
umask(0077);
function localKey(string $path): string
{
    if (!is_file($path)) {
        file_put_contents($path, bin2hex(random_bytes(32)), LOCK_EX);
    }
    $key = file_get_contents($path);
    if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/D', $key)) {
        throw new RuntimeException('Invalid local key file');
    }
    return $key;
}
localKey('/run/dbkeys/root');
$config = [
    'database' => ['host' => 'db', 'port' => 3306, 'user' => 'lic_app', 'name' => 'lic_dev',
                   'password' => localKey('/run/dbkeys/app')],
    'recaptcha' => ['site_key' => 'fixture', 'secret_key' => 'local-only'],
    'mail' => ['from' => 'sender@example.invalid', 'reply_to' => 'reply@example.invalid',
               'webmaster' => 'admin@example.invalid', 'transport' => 'native'],
];
$file = '/run/lic/application.private.json';
file_put_contents($file, json_encode($config, JSON_THROW_ON_ERROR));
chgrp($file, 'www-data');
chmod($file, 0640);
localKey('/run/lic/fixture-password');
