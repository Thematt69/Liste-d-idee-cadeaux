<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class PrivateConfiguration
{
    /** @param array<string, mixed> $values */
    private function __construct(private array $values, private string $applicationRoot)
    {
    }

    public static function load(string $path, string $applicationRoot, string $documentRoot = ''): self
    {
        $resolved = realpath($path);
        if ($resolved === false || !is_file($resolved) || !is_readable($resolved)) {
            throw new RuntimeException('Configuration privée indisponible.');
        }
        foreach ([$applicationRoot, $documentRoot] as $root) {
            if ($root !== '' && self::isWithin($resolved, $root)) {
                throw new RuntimeException('La configuration doit être hors du répertoire web et de l’application.');
            }
        }
        $contents = @file_get_contents($resolved);
        $values = $contents === false ? null : json_decode($contents, true);
        if (!is_array($values)) {
            throw new RuntimeException('Configuration privée invalide.');
        }
        $configuration = new self($values, $applicationRoot);
        $configuration->database();
        $configuration->recaptchaSiteKey();
        $configuration->recaptchaSecret();
        $configuration->mailTransport();
        $configuration->sentry();
        if ($configuration->mailTransport() === 'capture') {
            $directory = $configuration->captureDirectory();
            if ($documentRoot !== '' && self::isWithin($directory, $documentRoot)) {
                throw new RuntimeException('Le courrier capturé doit rester hors du répertoire web.');
            }
        }
        $logDirectory = $configuration->logDirectory();
        if ($logDirectory !== null && $documentRoot !== '' && self::isWithin($logDirectory, $documentRoot)) {
            throw new RuntimeException('Les diagnostics doivent rester hors du répertoire web.');
        }
        return $configuration;
    }

    /** @return array{host: string, port: int, name: string, user: string, password: string} */
    public function database(): array
    {
        $host = $this->string('database', 'host');
        $name = $this->string('database', 'name');
        $section = $this->values['database'];
        $port = is_array($section) ? ($section['port'] ?? null) : null;
        if (
            !preg_match('/\A[a-zA-Z0-9.:-]+\z/', $host) || !preg_match('/\A[a-zA-Z0-9_]+\z/', $name)
            || !is_int($port) || $port < 1 || $port > 65535
        ) {
            throw new RuntimeException('Configuration de base invalide.');
        }
        return ['host' => $host, 'port' => $port, 'name' => $name,
            'user' => $this->string('database', 'user'), 'password' => $this->string('database', 'password')];
    }

    public function recaptchaSiteKey(): string
    {
        return $this->string('recaptcha', 'site_key');
    }

    public function recaptchaSecret(): string
    {
        return $this->string('recaptcha', 'secret_key');
    }

    public function mailTransport(): string
    {
        $transport = $this->string('mail', 'transport');
        if (!in_array($transport, ['native', 'capture'], true)) {
            throw new RuntimeException('Transport de courrier invalide.');
        }
        return $transport;
    }

    public function captureDirectory(): string
    {
        $directory = realpath($this->string('mail', 'capture_directory'));
        if (
            $directory === false || !is_dir($directory) || !is_writable($directory)
            || self::isWithin($directory, $this->applicationRoot)
        ) {
            throw new RuntimeException('Répertoire de capture privé indisponible.');
        }
        return $directory;
    }

    public function logDirectory(): ?string
    {
        if (!isset($this->values['observability'])) {
            return null;
        }
        $directory = realpath($this->string('observability', 'log_directory'));
        if (
            $directory === false || !is_dir($directory) || !is_writable($directory)
            || self::isWithin($directory, $this->applicationRoot)
        ) {
            throw new RuntimeException('Répertoire de diagnostics privé indisponible.');
        }
        return $directory;
    }

    /** @return array{enabled: false}|array{enabled: true, dsn: string, environment: string} */
    public function sentry(): array
    {
        $observability = $this->values['observability'] ?? null;
        $settings = is_array($observability) ? ($observability['sentry'] ?? null) : null;
        if ($settings === null) {
            return ['enabled' => false];
        }
        if (!is_array($settings) || !is_bool($settings['enabled'] ?? null)) {
            throw new RuntimeException('Configuration Sentry invalide.');
        }
        if (!$settings['enabled']) {
            return ['enabled' => false];
        }
        $dsn = $settings['dsn'] ?? null;
        $environment = $settings['environment'] ?? null;
        $parts = is_string($dsn) ? parse_url($dsn) : false;
        if (
            !is_string($dsn) || !is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || !preg_match('/\A(?:o[0-9]+\.)?ingest(?:\.[a-z]{2})?\.sentry\.io\z/', $parts['host'] ?? '')
            || !preg_match('/\A[a-zA-Z0-9]+\z/', $parts['user'] ?? '')
            || !preg_match('~\A/[0-9]+\z~', $parts['path'] ?? '')
            || isset($parts['pass']) || isset($parts['query'])
            || isset($parts['fragment']) || ($parts['port'] ?? 443) !== 443
            || !in_array($environment, ['local', 'staging', 'production'], true)
        ) {
            throw new RuntimeException('Destination Sentry hébergée invalide.');
        }
        return ['enabled' => true, 'dsn' => $dsn, 'environment' => $environment];
    }

    private function string(string $section, string $key): string
    {
        $group = $this->values[$section] ?? null;
        $value = is_array($group) ? ($group[$key] ?? null) : null;
        if (!is_string($value) || $value === '' || str_contains($value, "\0")) {
            throw new RuntimeException('Configuration privée incomplète.');
        }
        return $value;
    }

    private static function isWithin(string $path, string $root): bool
    {
        $resolvedRoot = realpath($root);
        if ($resolvedRoot === false) {
            throw new RuntimeException('Répertoire de référence indisponible.');
        }
        $normalizedPath = str_replace('\\', '/', $path);
        $normalizedRoot = rtrim(str_replace('\\', '/', $resolvedRoot), '/');
        if (PHP_OS_FAMILY === 'Windows') {
            $normalizedPath = strtolower($normalizedPath);
            $normalizedRoot = strtolower($normalizedRoot);
        }
        return $normalizedPath === $normalizedRoot || str_starts_with($normalizedPath, $normalizedRoot . '/');
    }
}
