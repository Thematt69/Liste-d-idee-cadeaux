<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Mail\ConfiguredMailer;
use App\Support\PrivateConfiguration;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PrivateConfigurationTest extends TestCase
{
    private string $directory;
    private string $web;
    private string $file;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/lic-config-' . bin2hex(random_bytes(8));
        mkdir($this->directory);
        $this->web = $this->directory . '/web';
        mkdir($this->web);
        mkdir($this->directory . '/mail');
        mkdir($this->directory . '/logs');
        $this->file = $this->directory . '/private.json';
        $example = file_get_contents(dirname(__DIR__, 2) . '/config/application.example.json');
        self::assertIsString($example);
        $values = json_decode($example, true, 512, JSON_THROW_ON_ERROR);
        $values['mail']['capture_directory'] = $this->directory . '/mail';
        $values['observability']['log_directory'] = $this->directory . '/logs';
        file_put_contents($this->file, json_encode($values, JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        // Only this test's freshly created, non-recursive temporary tree is removed.
        foreach ([$this->directory, $this->web, $this->directory . '/mail', $this->directory . '/logs'] as $directory) {
            foreach (glob($directory . '/*') ?: [] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
        rmdir($this->web);
        rmdir($this->directory . '/mail');
        rmdir($this->directory . '/logs');
        rmdir($this->directory);
    }

    public function testLoadsExternalConfigurationAndCapturesMailWithoutBcc(): void
    {
        $configuration = PrivateConfiguration::load($this->file, $this->web);
        self::assertSame('127.0.0.1', $configuration->database()['host']);
        self::assertSame('FICTIONAL-SECRET-KEY', $configuration->recaptchaSecret());
        $mailer = new ConfiguredMailer($configuration);
        self::assertTrue($mailer->send('test@example.invalid', 'Test', '<p>fictional</p>', false));
        $messages = glob($this->directory . '/mail/*.eml') ?: [];
        self::assertCount(1, $messages);
        $contents = file_get_contents($messages[0]);
        self::assertIsString($contents);
        self::assertStringNotContainsString('Bcc:', $contents);
        self::assertStringContainsString('<p>fictional</p>', $contents);
        self::assertFalse($mailer->send("test@example.invalid\r\nBcc: other@example.invalid", 'Test', 'body'));
        self::assertFalse($mailer->send('test@example.invalid', "Test\r\nBcc: other@example.invalid", 'body'));
    }

    public function testRejectsMissingConfiguration(): void
    {
        $this->expectException(RuntimeException::class);
        PrivateConfiguration::load($this->directory . '/missing.json', $this->web);
    }

    public function testCaptureFailureDoesNotFallBackToNativeMail(): void
    {
        $configuration = PrivateConfiguration::load($this->file, $this->web);
        rmdir($this->directory . '/mail');
        try {
            self::assertFalse((new ConfiguredMailer($configuration))->send('test@example.invalid', 'Test', 'body'));
        } finally {
            mkdir($this->directory . '/mail');
        }
    }

    public function testRejectsConfigurationInsideWebRoot(): void
    {
        copy($this->file, $this->web . '/private.json');
        $this->expectException(RuntimeException::class);
        PrivateConfiguration::load($this->web . '/private.json', $this->web);
    }

    public function testRejectsMalformedConfigurationWithoutEchoingContents(): void
    {
        file_put_contents($this->file, 'fictional-sensitive-value');
        try {
            PrivateConfiguration::load($this->file, $this->web);
            self::fail('Malformed configuration accepted');
        } catch (RuntimeException $exception) {
            self::assertStringNotContainsString('fictional-sensitive-value', $exception->getMessage());
        }
    }

    public function testRejectsDsnInjectionAndUnknownTransport(): void
    {
        $invalid = ['database' => ['host' => 'localhost;dbname=other'], 'mail' => ['transport' => 'unknown']];
        foreach ($invalid as $key => $bad) {
            $original = file_get_contents($this->file);
            self::assertIsString($original);
            $values = json_decode($original, true, 512, JSON_THROW_ON_ERROR);
            $values[$key] = array_replace($values[$key], $bad);
            file_put_contents($this->file, json_encode($values, JSON_THROW_ON_ERROR));
            try {
                PrivateConfiguration::load($this->file, $this->web);
                self::fail('Invalid configuration accepted');
            } catch (RuntimeException $exception) {
                self::assertNotSame('', $exception->getMessage());
            } finally {
                file_put_contents($this->file, $original);
            }
        }
    }

    public function testSentryIsDisabledByDefaultAndRejectsAnUnapprovedDestination(): void
    {
        $configuration = PrivateConfiguration::load($this->file, $this->web);
        self::assertSame(['enabled' => false], $configuration->sentry());
        $contents = file_get_contents($this->file);
        self::assertIsString($contents);
        $values = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        $approved = ['enabled' => true, 'dsn' => 'https://fictional@o1.ingest.de.sentry.io/1',
            'environment' => 'local'];
        $values['observability']['sentry'] = $approved;
        file_put_contents($this->file, json_encode($values, JSON_THROW_ON_ERROR));
        self::assertSame($approved, PrivateConfiguration::load($this->file, $this->web)->sentry());
        $values['observability']['sentry'] = ['enabled' => true, 'dsn' => 'http://fictional@127.0.0.1/1',
            'environment' => 'local'];
        file_put_contents($this->file, json_encode($values, JSON_THROW_ON_ERROR));
        $this->expectException(RuntimeException::class);
        PrivateConfiguration::load($this->file, $this->web);
    }
}
