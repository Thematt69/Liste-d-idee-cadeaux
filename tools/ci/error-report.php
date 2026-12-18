<?php

declare(strict_types=1);

// Read-only local reporting; this tool does not initialize SQL, mail or an external transport.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require dirname(__DIR__, 2) . '/scripts/config/index.php';
try {
    $directory = app_configuration()->logDirectory();
    if ($directory === null) {
        throw new RuntimeException('Configure observability.log_directory.');
    }
    $path = $directory . '/events.jsonl';
    $groups = [];
    $invalid = 0;
    if (is_file($path)) {
        $file = new SplFileObject($path, 'r');
        while (!$file->eof()) {
            $line = $file->fgets();
            if (trim($line) === '') {
                continue;
            }
            $event = json_decode($line, true);
            if (
                !is_array($event) || !is_string($event['code'] ?? null)
                || preg_match('/\A[a-z0-9._-]{1,64}\z/', $event['code']) !== 1
            ) {
                $invalid++;
                continue;
            }
            $code = $event['code'];
            $groups[$code] = ($groups[$code] ?? 0) + 1;
        }
    }
    ksort($groups);
    echo json_encode(['errors_by_code' => $groups, 'invalid_lines' => $invalid], JSON_PRETTY_PRINT) . "\n";
} catch (Throwable) {
    fwrite(STDERR, "Diagnostics privés indisponibles ou non configurés.\n");
    exit(1);
}
