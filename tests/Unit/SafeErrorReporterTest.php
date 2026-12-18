<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Observability\SafeErrorReporter;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SafeErrorReporterTest extends TestCase
{
    public function testRecordsOnlyAllowedMetadataAndGroupsErrorsWithoutSensitiveMessage(): void
    {
        $directory = sys_get_temp_dir() . '/lic-diagnostics-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $path = $directory . '/events.jsonl';
        try {
            $reporter = new SafeErrorReporter($directory, dirname(__DIR__, 2));
            $message = 'password=FICTIONAL_PRIVATE_DATA; reset=https://example.invalid/?reset=secret';
            $error = new RuntimeException($message);
            $first = $reporter->report($error, 'fixture.failed');
            $second = $reporter->report($error, 'fixture.failed');
            self::assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $first);
            self::assertNotSame($first, $second);
            $contents = file_get_contents($path);
            self::assertIsString($contents);
            self::assertStringNotContainsString('FICTIONAL_PRIVATE_DATA', $contents);
            self::assertStringNotContainsString('https:', $contents);
            self::assertStringNotContainsString('reset=', $contents);
            $events = array_map(
                static fn (string $line): mixed => json_decode($line, true),
                explode("\n", trim($contents))
            );
            self::assertCount(2, $events);
            self::assertSame($events[0]['fingerprint'], $events[1]['fingerprint']);
            self::assertSame($first, $events[0]['id']);
            $keys = ['id', 'time', 'level', 'code', 'exception', 'file', 'line', 'fingerprint'];
            self::assertSame($keys, array_keys($events[0]));
            self::assertStringNotContainsString(str_replace('\\', '/', dirname(__DIR__, 2)), $contents);
            $reporter->report(new class ('sensitive') extends RuntimeException {
            }, "unsafe\ncode");
            $lines = file($path, FILE_IGNORE_NEW_LINES);
            self::assertIsArray($lines);
            $last = json_decode($lines[2], true);
            self::assertSame('uncaught', $last['code']);
            self::assertSame('Throwable', $last['exception']);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
            rmdir($directory);
        }
    }

    public function testUnavailableLogFallsBackWithoutBreakingTheRequest(): void
    {
        $oldLog = ini_get('error_log');
        $path = sys_get_temp_dir() . '/lic-diagnostic-fallback-' . bin2hex(random_bytes(8)) . '.log';
        ini_set('error_log', $path);
        try {
            $reporter = new SafeErrorReporter($path . '/nonexistent', dirname(__DIR__, 2));
            $id = $reporter->report(new RuntimeException('FICTIONAL_SECRET'), 'fixture.failed');
            $contents = file_get_contents($path);
            self::assertIsString($contents);
            self::assertStringContainsString($id, $contents);
            self::assertStringNotContainsString('FICTIONAL_SECRET', $contents);
        } finally {
            ini_set('error_log', $oldLog === false ? '' : $oldLog);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function testSizeBoundPreservesExistingEventsWithoutDeletingOrTruncating(): void
    {
        $directory = sys_get_temp_dir() . '/lic-diagnostic-limit-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $file = $directory . '/events.jsonl';
        $fallback = $directory . '/fallback.log';
        $oldLog = ini_get('error_log');
        ini_set('error_log', $fallback);
        try {
            $reporter = new SafeErrorReporter($directory, dirname(__DIR__, 2), 1024);
            $error = new RuntimeException('never include this');
            $first = $reporter->report($error, 'fixture.failed');
            for ($i = 0; $i < 10; $i++) {
                $reporter->report($error, 'fixture.failed');
            }
            $contents = file_get_contents($file);
            self::assertIsString($contents);
            self::assertLessThanOrEqual(1024, strlen($contents));
            self::assertStringContainsString($first, $contents);
            self::assertFileExists($fallback);
        } finally {
            ini_set('error_log', $oldLog === false ? '' : $oldLog);
            foreach ([$file, $fallback] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            rmdir($directory);
        }
    }
}
