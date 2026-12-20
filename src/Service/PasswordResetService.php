<?php

namespace App\Service;

use App\Repository\PasswordResetRepository;
use PDO;
use Throwable;

final class PasswordResetService
{
    public function __construct(private PDO $database, private PasswordResetRepository $resets)
    {
    }

    public function isValid(string $token): bool
    {
        return (bool) $this->resets->findToken(hash('sha256', $token));
    }

    public function complete(string $token, string $email, string $password): bool
    {
        if (!\App\Support\Validation::newPassword($password)) {
            return false;
        }
        $this->database->beginTransaction();
        try {
            $account = $this->resets->findToken(hash('sha256', $token), $email);
            if (!$account) {
                $this->database->rollBack();
                return false;
            }
            $this->resets->changePassword($account['id'], $password);
            $this->resets->consumeTokens($account['id']);
            $this->resets->notifyPasswordChange($account['id']);
            $this->database->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }

    /** @return array{mail: string, token: string, hash: string}|null */
    public function issue(string $email): ?array
    {
        $this->database->beginTransaction();
        try {
            $account = $this->resets->lockAccountByEmail($email);
            $result = null;
            if ($account && !$this->resets->recentlyIssued($account['id'])) {
                $token = bin2hex(random_bytes(32));
                $hash = hash('sha256', $token);
                $this->resets->createToken($hash, $account['id']);
                $result = ['mail' => $account['mail'], 'token' => $token, 'hash' => $hash];
            }
            $this->database->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }
}
