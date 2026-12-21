<?php

namespace App\Repository;

use PDO;
use RuntimeException;

final class AuthenticationRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function findActiveForSession(int|string $accountId): array|false
    {
        $statement = $this->database->prepare(
            'SELECT id, fonction, motdepasse FROM lic_compte WHERE id = ? AND deleted_to IS NULL'
        );
        if ($statement === false) {
            throw new RuntimeException('Lecture du compte impossible.');
        }
        try {
            $statement->execute([$accountId]);
            return $statement->fetch(PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }
    }

    public function findByEmail(string $email): array|false
    {
        $statement = $this->database->prepare('SELECT id, mail, password_format, motdepasse FROM lic_compte
            WHERE mail IN (?, ?) AND deleted_to IS NULL LIMIT 2');
        if ($statement === false) {
            throw new RuntimeException('Lecture du compte impossible.');
        }
        try {
            $statement->execute([$email, htmlentities($email)]);
            $account = $statement->fetch();
            $ambiguous = $statement->fetch();
            return $account && !$ambiguous ? $account : false;
        } finally {
            $statement->closeCursor();
        }
    }

    public function recordActivity(int|string $accountId): void
    {
        $statement = $this->database->prepare('UPDATE lic_compte SET last_activity_at = CURRENT_TIMESTAMP
            WHERE id = ? AND deleted_to IS NULL
            AND (last_activity_at IS NULL OR last_activity_at <= CURRENT_TIMESTAMP - INTERVAL 1 HOUR)');
        try {
            $statement->execute([$accountId]);
        } finally {
            $statement->closeCursor();
        }
    }

    public function lockCredentials(int|string $accountId): array|false
    {
        $statement = $this->database->prepare(
            'SELECT mail, password_format, motdepasse FROM lic_compte WHERE id = ? AND deleted_to IS NULL FOR UPDATE'
        );
        if ($statement === false) {
            throw new RuntimeException('Lecture du mot de passe impossible.');
        }
        try {
            $statement->execute([$accountId]);
            return $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function updatePassword(int|string $accountId, string $hash): void
    {
        $statement = $this->database->prepare(
            'UPDATE lic_compte SET motdepasse = ?, password_format = \'raw-v1\' WHERE id = ? AND deleted_to IS NULL'
        );
        if ($statement === false) {
            throw new RuntimeException('Migration du hachage impossible.');
        }
        try {
            $statement->execute([$hash, $accountId]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Migration du hachage impossible.');
            }
        } finally {
            $statement->closeCursor();
        }
    }

    public function emailExists(string $email): bool
    {
        $statement = $this->database->prepare('SELECT id FROM lic_compte WHERE mail IN (?, ?)');
        if ($statement === false) {
            throw new RuntimeException('Lecture du compte impossible.');
        }
        try {
            $statement->execute([$email, htmlentities($email)]);
            return (bool) $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function createAccount(string $firstName, string $lastName, string $hash, string $email): string|false
    {
        $statement = $this->database->prepare('INSERT INTO lic_compte (prenom,nom,motdepasse,mail,password_format) VALUES (?,?,?,?, \'raw-v1\')');
        if ($statement === false) {
            throw new RuntimeException('Creation du compte impossible.');
        }
        try {
            $statement->execute([htmlentities($firstName), htmlentities($lastName), $hash, $email]);
            return $this->database->lastInsertId();
        } finally {
            $statement->closeCursor();
        }
    }

    public function recordConnection(int|string $accountId, string $address): void
    {
        $statement = $this->database->prepare('INSERT INTO lic_connexion (id_compte, adresse_ip_v4) VALUES (?, ?)');
        if ($statement === false) {
            throw new RuntimeException('Enregistrement de la connexion impossible.');
        }
        try {
            $statement->execute([$accountId, $address]);
        } finally {
            $statement->closeCursor();
        }
    }
}
