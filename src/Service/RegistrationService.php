<?php

namespace App\Service;

use App\Repository\AuthenticationRepository;
use App\Support\Validation;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final class RegistrationService
{
    public function __construct(
        private PDO $database,
        private AuthenticationRepository $accounts
    ) {
    }

    public function register(
        string $firstName,
        string $lastName,
        string $email,
        string $password,
        string $address
    ): array|false
    {
        if (!Validation::newPassword($password)) {
            throw new \InvalidArgumentException('Nouveau mot de passe invalide.');
        }
        if ($this->accounts->emailExists($email)) {
            return false;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->database->beginTransaction();
        try {
            $id = $this->accounts->createAccount($firstName, $lastName, $hash, $email);
            if (!Validation::id($id)) {
                throw new RuntimeException('Identifiant de compte invalide.');
            }
            $this->accounts->recordConnection($id, $address);
            $this->database->commit();
            return ['id' => $id, 'hash' => $hash];
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062) {
                return false;
            }
            throw $error;
        }
    }
}
