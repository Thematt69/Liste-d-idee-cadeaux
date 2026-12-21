<?php

namespace App\Security;

use PDO;
use Throwable;

final class AttemptLimiter
{
    public function __construct(private PDO $database)
    {
    }

    public function allow(string $purpose, string $address): bool
    {
        if (!in_array($purpose, ['login', 'recovery', 'registration', 'sharing-ip'], true)) {
            throw new \InvalidArgumentException('Finalité invalide.');
        }
        $packed = @inet_pton($address);
        if ($packed === false) {
            $packed = inet_pton('0.0.0.0');
        }
        // IPv4 mappée = même source ; IPv6 regroupée au /64 contre la rotation locale.
        if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            $packed = substr($packed, 12);
        } elseif (strlen($packed) === 16) {
            $packed = substr($packed, 0, 8) . str_repeat("\0", 8);
        }
        return $this->reserve($purpose, $packed, $purpose === 'login' ? 30 : 5);
    }

    public function allowSharing(int|string $accountId, string $address): bool
    {
        // Account survives IP/session rotation; network budget limits multi-account abuse.
        $accountAllowed = $this->reserve('sharing-account', pack('J', (int) $accountId), 5);
        $networkAllowed = $this->allow('sharing-ip', $address);
        return $accountAllowed && $networkAllowed;
    }

    private function reserve(string $purpose, string $source, int $limit): bool
    {
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare('INSERT INTO lic_auth_limit (purpose, source, attempts, expires_at)
                VALUES (?, ?, 1, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE))
                ON DUPLICATE KEY UPDATE
                attempts = IF(expires_at <= UTC_TIMESTAMP(), 1, LEAST(attempts + 1, 1000000)),
                expires_at = IF(expires_at <= UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE), expires_at)');
            try {
                $statement->execute([$purpose, $source]);
            } finally {
                $statement->closeCursor();
            }
            $statement = $this->database->prepare('SELECT attempts FROM lic_auth_limit WHERE purpose = ? AND source = ? FOR UPDATE');
            try {
                $statement->execute([$purpose, $source]);
                $allowed = (int) $statement->fetch(PDO::FETCH_ASSOC)['attempts'] <= $limit;
            } finally {
                $statement->closeCursor();
            }
            $this->database->commit();
            return $allowed;
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }
}
