<?php

declare(strict_types=1);

namespace App\Observability;

use Sentry\Client;
use Sentry\ClientBuilder;
use Sentry\ClientInterface;
use Sentry\Event;
use Sentry\EventId;
use Sentry\Severity;
use Sentry\Transport\TransportInterface;
use RuntimeException;

final class SentryEventSink implements DiagnosticSink
{
    private ClientInterface $client;

    private function __construct(private string $environment)
    {
    }

    /** @param array{enabled: false}|array{enabled: true, dsn: string, environment: string} $settings */
    public static function fromSettings(array $settings, ?TransportInterface $transport = null): ?self
    {
        // Do not initialize a client or consult SENTRY_DSN when explicitly disabled.
        if (!$settings['enabled']) {
            return null;
        }
        $sink = new self($settings['environment']);
        $builder = ClientBuilder::create(['dsn' => $settings['dsn'], 'environment' => $settings['environment'],
            'server_name' => 'application', 'release' => null, 'default_integrations' => false, 'integrations' => [],
            'send_default_pii' => false, 'send_client_reports' => false, 'attach_stacktrace' => false,
            'enable_logs' => false, 'enable_tracing' => false,
            'traces_sample_rate' => 0.0, 'profiles_sample_rate' => 0.0,
            'http_connect_timeout' => 0.5, 'http_timeout' => 1.0, 'http_ssl_verify_peer' => true,
            'before_send' => [$sink, 'filter']]);
        if ($transport !== null) {
            $builder->setTransport($transport);
        }
        $sink->client = $builder->getClient();
        return $sink;
    }

    /** @param array<string, int|string> $event */
    public function capture(array $event): void
    {
        $payload = Event::createEvent(new EventId((string) $event['id']));
        $payload->setExtra(['diagnostic' => $event]);
        if ($this->client->captureEvent($payload) === null) {
            throw new RuntimeException('Reporting distant indisponible.');
        }
    }

    public function filter(Event $incoming): ?Event
    {
        $data = $incoming->getExtra()['diagnostic'] ?? null;
        if (!is_array($data)) {
            return null;
        }
        $patterns = ['code' => '/\A[a-z0-9._-]{1,64}\z/',
            'exception' => '/\A[a-zA-Z_][a-zA-Z0-9_\\\\]{0,200}\z/',
            'file' => '/\A[a-zA-Z0-9_.\/-]{1,200}\z/', 'fingerprint' => '/\A[a-f0-9]{64}\z/'];
        foreach ($patterns as $key => $pattern) {
            if (!is_string($data[$key] ?? null) || preg_match($pattern, $data[$key]) !== 1) {
                return null;
            }
        }
        if (!is_int($data['line'] ?? null) || $data['line'] < 0) {
            return null;
        }
        // Rebuild after SDK enrichment, so request/user/stack/breadcrumb additions cannot escape.
        $clean = Event::createEvent($incoming->getId());
        $clean->setSdkIdentifier(Client::SDK_IDENTIFIER)->setSdkVersion(Client::SDK_VERSION);
        $clean->setLevel(Severity::error())->setMessage('Application error: ' . $data['code']);
        $clean->setServerName('application')->setEnvironment($this->environment);
        $clean->setTags(['error_code' => $data['code']])->setFingerprint([$data['fingerprint']]);
        $clean->setExtra(['diagnostic' => ['exception' => $data['exception'],
            'file' => $data['file'], 'line' => $data['line']]]);
        return $clean;
    }
}
