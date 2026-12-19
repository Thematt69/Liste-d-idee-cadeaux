<?php

namespace App\Service;

use App\Repository\AuthenticationRepository;
use App\Support\Validation;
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
        $valid = password_verify($password, $hash);
        $legacy = !$valid && password_verify(htmlentities($password), $hash);
        if (!$valid && !$legacy) {
            return false;
        }

        $this->database->beginTransaction();
        try {
            $current = $this->accounts->lockPassword($account['id']);
            if (!$current || !hash_equals($hash, $current['motdepasse'])) {
                $this->database->rollBack();
                return false;
            }
            if ($legacy && Validation::newPassword($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $this->accounts->updatePassword($account['id'], $hash);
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
