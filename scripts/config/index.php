<?php

// Résoudre les liens symboliques avant de vérifier les frontières de publication.
function private_configuration(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $path = getenv('LIC_CONFIG_FILE');
    if (!$path || !preg_match('~\A(?:/|[A-Za-z]:[\\\\/])~', $path)) {
        throw new RuntimeException('Configuration privée absente.');
    }
    $file = realpath($path);
    if (!$file || !is_file($file) || !is_readable($file)) {
        throw new RuntimeException('Configuration privée inaccessible.');
    }
    $roots = array(dirname(__DIR__, 2));
    if (PHP_SAPI !== 'cli' || !empty($_SERVER['DOCUMENT_ROOT'])) {
        $roots[] = $_SERVER['DOCUMENT_ROOT'] ?? '';
    }
    foreach ($roots as $root) {
        $directory = $root === '' ? false : realpath($root);
        if (!$directory || str_starts_with(strtolower($file), strtolower(rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('Emplacement de configuration interdit.');
        }
    }

    $values = json_decode(file_get_contents($file), true, 16, JSON_THROW_ON_ERROR);
    $required = array(
        'database' => array('host', 'name', 'user', 'password'),
        'recaptcha' => array('site_key', 'secret_key'),
        'mail' => array('from', 'reply_to', 'webmaster'),
    );
    foreach ($required as $section => $keys) {
        foreach ($keys as $key) {
            $value = $values[$section][$key] ?? null;
            if (!is_string($value) || trim($value) === '' || str_contains($value, "\0")
                || ($section === 'mail' && !filter_var($value, FILTER_VALIDATE_EMAIL))) {
                throw new RuntimeException('Paramètre privé invalide.');
            }
        }
    }
    $db = $values['database'];
    if (!preg_match('/\A[a-zA-Z0-9._:-]+\z/', $db['host']) || !preg_match('/\A[a-zA-Z0-9_-]+\z/', $db['name'])
        || !is_int($db['port'] ?? null) || $db['port'] < 1 || $db['port'] > 65535
        || ($values['mail']['transport'] ?? null) !== 'native') {
        throw new RuntimeException('Configuration privée invalide.');
    }

    return $config = $values;
}
