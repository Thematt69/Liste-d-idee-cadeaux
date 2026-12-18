<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\PrivateConfiguration;
use Throwable;

final class ConfiguredMailer
{
    public function __construct(private PrivateConfiguration $configuration)
    {
    }

    public function send(string $to, string $subject, string $message, bool $copyWebmaster = true): bool
    {
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false || preg_match('/[\r\n\x00]/', $subject)) {
            return false;
        }
        $headers = ['MIME-Version: 1.0', 'Content-type: text/html; charset=utf-8',
            'Reply-To: Matthieu Devilliers <webmaster@matthieudevilliers.fr>',
            'From: Service Client <webmaster@matthieudevilliers.fr>'];
        if ($copyWebmaster) {
            $headers[] = 'Bcc: Matthieu Devilliers <webmaster@matthieudevilliers.fr>';
        }
        $headers[] = 'X-Mailer: PHP/' . PHP_VERSION;
        if ($this->configuration->mailTransport() === 'native') {
            return mail($to, $subject, $message, implode("\r\n", $headers));
        }
        // Capture is an explicit transport: a failed write never falls back to mail().
        try {
            $path = $this->configuration->captureDirectory() . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16)) . '.eml';
        } catch (Throwable) {
            return false;
        }
        $handle = @fopen($path, 'xb');
        if ($handle === false) {
            return false;
        }
        $contents = 'To: ' . $to . "\r\nSubject: " . $subject . "\r\n"
            . implode("\r\n", $headers) . "\r\n\r\n" . $message;
        $written = fwrite($handle, $contents);
        fclose($handle);
        return $written === strlen($contents);
    }
}
