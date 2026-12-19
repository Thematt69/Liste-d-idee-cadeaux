<?php

namespace App\Repository;

use App\Security\ListPermissions;
use PDO;
use PDOStatement;
use RuntimeException;

final class ListManagementRepository
{
    public function __construct(private PDO $database)
    {
    }

    private function prepare(string $sql): PDOStatement
    {
        $statement = $this->database->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Operation sur une liste impossible.');
        }
        return $statement;
    }

    public function findOwned(string $link, int|string $accountId, bool $lock = false): array|false
    {
        $sql = 'SELECT lic_liste.id, lic_liste.partage
            FROM lic_liste
            INNER JOIN lic_autorisation ON lic_autorisation.id_liste = lic_liste.id
            INNER JOIN lic_compte ON lic_compte.id = lic_autorisation.id_compte
            WHERE lic_liste.lien_partage = ? AND lic_liste.deleted_to IS NULL
              AND lic_compte.id = ? AND lic_compte.deleted_to IS NULL
              AND ' . ListPermissions::OWNER_SQL;
        $statement = $this->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
        try {
            $statement->execute([$link, $accountId]);
            return $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function findEditable(string $link, int|string $accountId): array|false
    {
        $statement = $this->prepare('SELECT lic_liste.id, lic_liste.nom, lic_liste.partage,
            lic_autorisation.type as droit
            FROM lic_autorisation INNER JOIN lic_liste ON lic_liste.id = lic_autorisation.id_liste
            WHERE lic_autorisation.id_compte = ? AND lic_liste.lien_partage = ?
              AND lic_liste.deleted_to IS NULL AND ' . ListPermissions::OWNER_SQL);
        try {
            $statement->execute([$accountId, $link]);
            return $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function coOwnerCandidates(int|string $accountId): array
    {
        $statement = $this->prepare('SELECT id,prenom,nom,mail FROM lic_compte
            WHERE id != ? AND deleted_to IS NULL');
        try {
            $statement->execute([$accountId]);
            return $statement->fetchAll();
        } finally {
            $statement->closeCursor();
        }
    }

    public function listRights(int|string $listId): array
    {
        $statement = $this->prepare('SELECT lic_compte.id as compteId, lic_autorisation.id as authId,
            lic_compte.mail as mail, lic_autorisation.type as droit,
            lic_autorisation.created_to as created_to, lic_compte.fonction as fonction
            FROM lic_compte
            INNER JOIN lic_autorisation ON lic_autorisation.id_compte = lic_compte.id
            WHERE lic_autorisation.id_liste = ? AND lic_compte.deleted_to IS NULL');
        try {
            $statement->execute([$listId]);
            return $statement->fetchAll();
        } finally {
            $statement->closeCursor();
        }
    }

    public function deleteRights(int|string $listId, bool $keepOwners): void
    {
        $sql = 'DELETE FROM lic_autorisation WHERE id_liste = ?';
        $statement = $this->prepare($sql . ($keepOwners ? ' AND type != "proprietaire"' : ''));
        try {
            $statement->execute([$listId]);
        } finally {
            $statement->closeCursor();
        }
    }

    public function softDelete(int|string $listId): void
    {
        $statement = $this->prepare('UPDATE lic_liste SET deleted_to = ? WHERE id = ? AND deleted_to IS NULL');
        try {
            $statement->execute([(new \DateTime())->format('Y-m-d H:i:s'), $listId]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Liste indisponible.');
            }
        } finally {
            $statement->closeCursor();
        }
    }

    public function update(int|string $listId, string $name, string $visibility): void
    {
        $statement = $this->prepare('UPDATE lic_liste SET nom = ?, partage = ? WHERE id = ? AND deleted_to IS NULL');
        try {
            $statement->execute([$name, $visibility, $listId]);
        } finally {
            $statement->closeCursor();
        }
    }

    public function lockAccountByEmail(string $email): array|false
    {
        $statement = $this->prepare(
            'SELECT id FROM lic_compte WHERE mail IN (?, ?) AND deleted_to IS NULL LIMIT 2 FOR UPDATE'
        );
        try {
            $statement->execute([$email, htmlentities($email)]);
            $account = $statement->fetch();
            $ambiguous = $statement->fetch();
            return $account && !$ambiguous ? $account : false;
        } finally {
            $statement->closeCursor();
        }
    }

    public function hasRight(int|string $accountId, int|string $listId): bool
    {
        $statement = $this->prepare('SELECT id FROM lic_autorisation WHERE id_compte = ? AND id_liste = ? FOR UPDATE');
        try {
            $statement->execute([$accountId, $listId]);
            return (bool) $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function addReader(int|string $accountId, int|string $listId): void
    {
        $statement = $this->prepare(
            'INSERT INTO lic_autorisation (id_compte, id_liste, type) VALUES (?, ?, "lecteur")'
        );
        try {
            $statement->execute([$accountId, $listId]);
        } finally {
            $statement->closeCursor();
        }
    }

    public function removeRight(int|string $rightId, int|string $listId, int|string $ownerId): void
    {
        $statement = $this->prepare('DELETE FROM lic_autorisation
            WHERE id = ? AND id_liste = ? AND type != "proprietaire" AND id_compte != ?');
        try {
            $statement->execute([$rightId, $listId, $ownerId]);
        } finally {
            $statement->closeCursor();
        }
    }

    public function changeRight(int|string $rightId, int|string $listId, string $role): void
    {
        $statement = $this->prepare('UPDATE lic_autorisation
            INNER JOIN lic_compte ON lic_compte.id = lic_autorisation.id_compte
            SET lic_autorisation.type = ?
            WHERE lic_autorisation.id = ? AND lic_autorisation.id_liste = ?
              AND lic_autorisation.type != "proprietaire" AND lic_compte.deleted_to IS NULL
              AND COALESCE(lic_compte.fonction, "") != "admin"');
        try {
            $statement->execute([$role, $rightId, $listId]);
        } finally {
            $statement->closeCursor();
        }
    }

    public function create(string $name, string $visibility, string $link): string|false
    {
        $statement = $this->prepare('INSERT INTO lic_liste (nom, partage, lien_partage) VALUES (?,?,?)');
        try {
            $statement->execute([htmlentities($name), $visibility, $link]);
            return $this->database->lastInsertId();
        } finally {
            $statement->closeCursor();
        }
    }

    public function addOwner(int|string $accountId, int|string $listId): void
    {
        $statement = $this->prepare('INSERT INTO lic_autorisation (id_compte, id_liste, `type`)
            VALUES (?, ?, "proprietaire")');
        try {
            $statement->execute([$accountId, $listId]);
        } finally {
            $statement->closeCursor();
        }
    }

    public function addCoOwner(int|string $accountId, int|string $listId, int|string $ownerId): void
    {
        $statement = $this->prepare('INSERT INTO lic_autorisation (id_compte, id_liste, `type`)
            SELECT id, ?, "proprietaire" FROM lic_compte WHERE id = ? AND id != ? AND deleted_to IS NULL');
        try {
            $statement->execute([$listId, $accountId, $ownerId]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Le co-propriétaire sélectionné n’est pas un compte actif valide.');
            }
        } finally {
            $statement->closeCursor();
        }
    }

    public function addAdministrators(int|string $listId): void
    {
        $accounts = $this->prepare('SELECT lic_compte.id
            FROM lic_compte
            LEFT JOIN lic_autorisation ON lic_autorisation.id_compte = lic_compte.id
                AND lic_autorisation.id_liste = ?
            WHERE lic_compte.fonction = "admin" AND lic_compte.deleted_to IS NULL
              AND lic_autorisation.id IS NULL');
        $accounts->execute([$listId]);
        try {
            $right = $this->prepare('INSERT INTO lic_autorisation (id_compte, id_liste, type)
                VALUES (?, ?, "moderateur")');
            try {
                while ($account = $accounts->fetch()) {
                    $right->execute([$account['id'], $listId]);
                }
            } finally {
                $right->closeCursor();
            }
        } finally {
            $accounts->closeCursor();
        }
    }
}
