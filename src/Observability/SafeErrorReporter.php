<?php

declare(strict_types=1);

namespace App\Observability;

use Throwable;

final class SafeErrorReporter
{
    public function __construct(
        private ?string $directory,
        private string $applicationRoot,
        private int $maxBytes = 5242880,
        private ?DiagnosticSink $sink = null
    ) {
    }

    public function report(Throwable $error, string $code): string
    {
        $id = bin2hex(random_bytes(16));
        $code = preg_match('/\A[a-z0-9._-]{1,64}\z/', $code) ? $code : 'uncaught';
        $file = str_replace('\\', '/', $error->getFile());
        $root = rtrim(str_replace('\\', '/', $this->applicationRoot), '/') . '/';
        $inside = PHP_OS_FAMILY === 'Windows'
            ? str_starts_with(strtolower($file), strtolower($root)) : str_starts_with($file, $root);
        $file = $inside ? substr($file, strlen($root)) : 'external';
        if (!preg_match('/\A[a-zA-Z0-9_.\/-]{1,200}\z/', $file)) {
            $file = 'external';
        }
        $class = get_class($error);
        if (!preg_match('/\A[a-zA-Z_][a-zA-Z0-9_\\\\]*\z/', $class)) {
            $class = 'Throwable';
        }
        // Explicit allowlist. Never include message, trace arguments, request, identity or configuration.
        $event = ['id' => $id, 'time' => gmdate('c'), 'level' => 'error', 'code' => $code,
            'exception' => $class, 'file' => $file, 'line' => $error->getLine(),
            'fingerprint' => hash('sha256', $code . ':' . $class . ':' . $file . ':' . $error->getLine())];
        $line = json_encode($event, JSON_THROW_ON_ERROR) . "\n";
        $this->writeLocal($line, $id);
        try {
            $this->sink?->capture($event);
        } catch (Throwable) {
            error_log('Reporting distant indisponible ; reference=' . $id);
        }
        return $id;
    }

    private function writeLocal(string $line, string $id): void
    {
        if ($this->directory === null) {
            error_log(rtrim($line));
            return;
        }
        $path = $this->directory . DIRECTORY_SEPARATOR . 'events.jsonl';
        $handle = is_link($path) ? false : @fopen($path, 'ab');
        if ($handle === false) {
            error_log('Diagnostic indisponible ; reference=' . $id);
            return;
        }
        @chmod($path, 0600);
        try {
            if (!flock($handle, LOCK_EX)) {
                error_log('Diagnostic indisponible ; reference=' . $id);
                return;
            }
            $stat = fstat($handle);
            if ($stat === false || $stat['size'] + strlen($line) > $this->maxBytes) {
                // Bound growth without truncating or deleting any existing event.
                error_log('Diagnostic sature ; reference=' . $id);
                return;
            }
            if (fwrite($handle, $line) !== strlen($line)) {
                error_log('Diagnostic incomplet ; reference=' . $id);
            }
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
