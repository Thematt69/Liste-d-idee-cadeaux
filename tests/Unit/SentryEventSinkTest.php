<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Observability\SafeErrorReporter;
use App\Observability\SentryEventSink;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sentry\Event;
use Sentry\Options;
use Sentry\Serializer\PayloadSerializer;
use Tests\Support\FakeSentryTransport;

final class SentryEventSinkTest extends TestCase
{
    public function testDisabledDoesNotConstructAClientOrUseAnEnvironmentDsn(): void
    {
        $previous = $_SERVER['SENTRY_DSN'] ?? null;
        $_SERVER['SENTRY_DSN'] = 'https://fictional@example.invalid/1';
        $transport = new FakeSentryTransport();
        try {
            self::assertNull(SentryEventSink::fromSettings(['enabled' => false], $transport));
            self::assertSame([], $transport->events);
        } finally {
            if ($previous === null) {
                unset($_SERVER['SENTRY_DSN']);
            } else {
                $_SERVER['SENTRY_DSN'] = $previous;
            }
        }
    }

    public function testSdkUsesFakeTransportAndEmitsOnlySanitizedMetadata(): void
    {
        $directory = sys_get_temp_dir() . '/lic-sentry-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $transport = new FakeSentryTransport();
        $previousPost = $_POST;
        $_POST = ['password' => 'FICTIONAL_PRIVATE_FORM'];
        try {
            $sink = SentryEventSink::fromSettings(['enabled' => true,
                'dsn' => 'https://fictional@example.invalid/1', 'environment' => 'local'], $transport);
            self::assertInstanceOf(SentryEventSink::class, $sink);
            $reporter = new SafeErrorReporter($directory, dirname(__DIR__, 2), 5242880, $sink);
            $id = $reporter->report(new RuntimeException('FICTIONAL_PRIVATE_MESSAGE'), 'fixture.sentry');
            self::assertCount(1, $transport->events);
            $event = $transport->events[0];
            self::assertSame($id, (string) $event->getId());
            self::assertSame([], $event->getRequest());
            self::assertNull($event->getUser());
            self::assertSame([], $event->getExceptions());
            self::assertNull($event->getStacktrace());
            self::assertSame([], $event->getBreadcrumbs());
            self::assertSame([], $event->getContexts());
            self::assertSame('application', $event->getServerName());
            self::assertSame('local', $event->getEnvironment());
            $serialized = (new PayloadSerializer(new Options(['dsn' => null])))->serialize($event);
            self::assertStringNotContainsString('FICTIONAL_PRIVATE_', $serialized);
            self::assertStringNotContainsString('password', $serialized);
        } finally {
            $_POST = $previousPost;
            unlink($directory . '/events.jsonl');
            rmdir($directory);
        }
    }

    public function testFilterRebuildsAnEnrichedEventAndRejectsUnknownEvents(): void
    {
        $sink = SentryEventSink::fromSettings(['enabled' => true,
            'dsn' => 'https://fictional@example.invalid/1', 'environment' => 'local'], new FakeSentryTransport());
        self::assertInstanceOf(SentryEventSink::class, $sink);
        $event = Event::createEvent()->setMessage('FICTIONAL_SECRET_MESSAGE');
        self::assertNull($sink->filter($event));
        $event->setRequest(['cookies' => ['session' => 'FICTIONAL_SECRET_COOKIE']]);
        $event->setExtra(['private' => 'FICTIONAL_SECRET_EXTRA', 'diagnostic' => ['code' => 'fixture.sentry',
            'exception' => RuntimeException::class, 'file' => 'pages/compte/index.php',
            'line' => 1, 'fingerprint' => str_repeat('a', 64)]]);
        $clean = $sink->filter($event);
        self::assertInstanceOf(Event::class, $clean);
        $serialized = (new PayloadSerializer(new Options(['dsn' => null])))->serialize($clean);
        self::assertStringNotContainsString('FICTIONAL_SECRET_', $serialized);
        self::assertSame([], $clean->getRequest());
        self::assertSame(['error_code' => 'fixture.sentry'], $clean->getTags());
    }

    public function testRemoteFailureKeepsLocalEventWithoutLeakingTheTransportError(): void
    {
        $directory = sys_get_temp_dir() . '/lic-sentry-failure-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $previousLog = ini_get('error_log');
        ini_set('error_log', $directory . '/fallback.log');
        try {
            $transport = new FakeSentryTransport();
            $transport->fail = true;
            $sink = SentryEventSink::fromSettings(['enabled' => true,
                'dsn' => 'https://fictional@example.invalid/1', 'environment' => 'local'], $transport);
            $id = (new SafeErrorReporter($directory, dirname(__DIR__, 2), 5242880, $sink))
                ->report(new RuntimeException('FICTIONAL_PRIVATE_MESSAGE'), 'fixture.sentry');
            $local = file_get_contents($directory . '/events.jsonl');
            $fallback = file_get_contents($directory . '/fallback.log');
            self::assertIsString($local);
            self::assertIsString($fallback);
            self::assertStringContainsString($id, $local);
            self::assertStringContainsString($id, $fallback);
            self::assertStringNotContainsString('FICTIONAL_', $local . $fallback);
        } finally {
            ini_set('error_log', $previousLog === false ? '' : $previousLog);
            foreach (['events.jsonl', 'fallback.log'] as $file) {
                if (is_file($directory . '/' . $file)) {
                    unlink($directory . '/' . $file);
                }
            }
            rmdir($directory);
        }
    }
}
