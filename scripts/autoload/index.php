<?php

$autoloadPath = __DIR__ . '/../../vendor/autoload.php';
if (!is_file($autoloadPath)) {
    http_response_code(503);
    exit('Service temporairement indisponible.');
}

require_once $autoloadPath;
