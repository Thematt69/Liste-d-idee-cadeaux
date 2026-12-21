<?php

namespace App\Repository;

use PDO;
use PDOStatement;
use RuntimeException;

final class PasswordResetRepository
{
    public function __construct(private PDO $database)
    {
    }

    private function prepare(string $sql): PDOStatement
    {
        $statement = $this->database->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Operation de recuperation impossible.');
        }
        return $statement;
    }

    public function findToken(string $hash, ?string $email = null): array|false
    {
        $sql = 'SELECT lic_compte.id FROM lic_password_reset
            INNER JOIN lic_compte ON lic_compte.id = lic_password_reset.id_compte
            WHERE lic_password_reset.token_hash = ? AND lic_password_reset.expires_at > UTC_TIMESTAMP()';
        $parameters = [$hash];
        if ($email !== null) {
            $sql .= ' AND lic_compte.mail IN (?, ?)';
            array_push($parameters, $email, htmlentities($email));
        }
        $sql .= ' AND lic_compte.deleted_to IS NULL' . ($email !== null ? ' FOR UPDATE' : '');
        $statement = $this->prepare($sql);
        try {
            $statement->execute($parameters);
            return $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function lockAccountByEmail(string $email): array|false
    {
        $statement = $this->prepare('SELECT id, mail FROM lic_compte
            WHERE mail IN (?, ?) AND deleted_to IS NULL LIMIT 2 FOR UPDATE');
        try {
            $statement->execute([$email, htmlentities($email)]);
            $account = $statement->fetch();
            $ambiguous = $statement->fetch();
            return $account && !$ambiguous ? $account : false;
        } finally {
            $statement->closeCursor();
        }
    }

    public function createToken(string $hash, int|string $accountId): void
    {
        $statement = $this->prepare('INSERT INTO lic_password_reset (token_hash, id_compte, expires_at)
            VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE))');
        try {
            $statement->execute([$hash, $accountId]);
        } finally {
            $statement->closeCursor();
        }
    }

    public function recentlyIssued(int|string $accountId): bool
    {
        $statement = $this->prepare('SELECT token_hash FROM lic_password_reset WHERE id_compte = ?
            AND expires_at > DATE_ADD(UTC_TIMESTAMP(), INTERVAL 29 MINUTE) LIMIT 1');
        try {
            $statement->execute([$accountId]);
            return (bool) $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function deleteToken(string $hash): void
    {
        $statement = $this->prepare('DELETE FROM lic_password_reset WHERE token_hash = ?');
        try {
            $statement->execute([$hash]);
        } finally {
            $statement->closeCursor();
        }
    }

    public function changePassword(int|string $accountId, string $password): void
    {
        $statement = $this->prepare('UPDATE lic_compte SET motdepasse = ?, password_format = \'raw-v1\' WHERE id = ? AND deleted_to IS NULL');
        try {
            $statement->execute([password_hash($password, PASSWORD_DEFAULT), $accountId]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Modification impossible.');
            }
        } finally {
            $statement->closeCursor();
        }
    }

    public function consumeTokens(int|string $accountId): void
    {
        $statement = $this->prepare('DELETE FROM lic_password_reset WHERE id_compte = ?');
        try {
            $statement->execute([$accountId]);
            if ($statement->rowCount() < 1) {
                throw new RuntimeException('Invalidation impossible.');
            }
        } finally {
            $statement->closeCursor();
        }
    }

    public function notifyPasswordChange(int|string $accountId): void
    {
        $statement = $this->prepare('INSERT INTO lic_notif (id_compte, titre, message) VALUES (?, ?, ?)');
        try {
            $statement->execute([
                $accountId,
                'Mot de passe modifié',
                "Votre mot de passe a été modifié. Si vous n'êtes pas à l'origine de ce changement, contactez le support."
            ]);
        } finally {
            $statement->closeCursor();
        }
    }
}
