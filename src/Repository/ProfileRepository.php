<?php

namespace App\Repository;

use PDO;
use RuntimeException;

final class ProfileRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function lockAccount(int|string $id): array|false
    {
        $statement = $this->database->prepare(
            'SELECT password_format, motdepasse, mail FROM lic_compte WHERE id = ? AND deleted_to IS NULL FOR UPDATE'
        );
        if ($statement === false) {
            throw new RuntimeException('Lecture du profil impossible.');
        }
        try {
            $statement->execute([$id]);
            return $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function findProfile(int|string $id): array|false
    {
        $statement = $this->database->prepare('SELECT prenom,nom,mail
            FROM lic_compte
            WHERE id = ? AND deleted_to IS NULL');
        if ($statement === false) {
            throw new RuntimeException('Lecture du profil impossible.');
        }
        try {
            $statement->execute([$id]);
            return $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function connectionHistory(int|string $id): array
    {
        $statement = $this->database->prepare('SELECT connected_to,adresse_ip_v4
            FROM lic_connexion
            WHERE id_compte = ?
            ORDER BY connected_to DESC
            LIMIT 10');
        if ($statement === false) {
            throw new RuntimeException('Lecture des connexions impossible.');
        }
        try {
            $statement->execute([$id]);
            return $statement->fetchAll();
        } finally {
            $statement->closeCursor();
        }
    }

    public function emailExistsForAnotherAccount(string $email, int|string $id): bool
    {
        $statement = $this->database->prepare('SELECT id FROM lic_compte WHERE mail IN (?, ?) AND id != ?');
        if ($statement === false) {
            throw new RuntimeException('Lecture du compte impossible.');
        }
        try {
            $statement->execute([$email, htmlentities($email), $id]);
            return (bool) $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function update(
        int|string $id,
        string $firstName,
        string $lastName,
        string $email,
        ?string $hash
    ): bool {
        $params = [htmlentities($firstName), htmlentities($lastName)];
        if ($hash !== null) {
            $params[] = $hash;
            $sql = 'UPDATE lic_compte SET prenom = ?, nom = ?, motdepasse = ?, password_format = \'raw-v1\', mail = ?
                    WHERE id = ? AND deleted_to IS NULL';
        } else {
            $sql = 'UPDATE lic_compte SET prenom = ?, nom = ?, mail = ?
                    WHERE id = ? AND deleted_to IS NULL';
        }
        $statement = $this->database->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Modification du profil impossible.');
        }
        try {
            $statement->execute([...$params, $email, $id]);
            return $statement->rowCount() === 1;
        } finally {
            $statement->closeCursor();
        }
    }

    public function invalidateResets(int|string $id): void
    {
        $statement = $this->database->prepare('DELETE FROM lic_password_reset WHERE id_compte = ?');
        if ($statement === false) {
            throw new RuntimeException('Invalidation des demandes impossible.');
        }
        try {
            $statement->execute([$id]);
        } finally {
            $statement->closeCursor();
        }
    }
}
