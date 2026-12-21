<?php

namespace App\Service;

use App\Repository\AuthenticationRepository;
use PDO;
use Throwable;

final class AuthenticationService
{
    public function __construct(
        private PDO $database,
        private AuthenticationRepository $accounts
    ) {
    }

    public function authenticate(string $email, string $password, string $address): array|false
    {
        $account = $this->accounts->findByEmail($email);
        if (!$account) {
            return false;
        }

        $hash = $account['motdepasse'];
        if (!\App\Security\Password::verify($password, $account)) {
            return false;
        }

        $this->database->beginTransaction();
        try {
            $current = $this->accounts->lockCredentials($account['id']);
            if (!$current || $current['mail'] !== $account['mail'] || !hash_equals($hash, $current['motdepasse'])
                || ($current['password_format'] ?? 'legacy-unknown') !== ($account['password_format'] ?? 'legacy-unknown')) {
                $this->database->rollBack();
                return false;
            }
            $this->accounts->recordConnection($account['id'], $address);
            $this->database->commit();
            return ['id' => $account['id'], 'hash' => $hash];
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }
}
