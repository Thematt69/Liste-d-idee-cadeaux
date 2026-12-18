<?php

require_once __DIR__ . '/../autoload/index.php';

function app_configuration(): \App\Support\PrivateConfiguration
{
    static $configuration = null;
    if ($configuration === null) {
        $path = getenv('LIC_CONFIG_FILE');
        $configuration = \App\Support\PrivateConfiguration::load(
            is_string($path) ? $path : '',
            dirname(__DIR__, 2),
            $_SERVER['DOCUMENT_ROOT'] ?? ''
        );
    }
    return $configuration;
}
