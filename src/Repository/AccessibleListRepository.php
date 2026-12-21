<?php

namespace App\Repository;

use App\Security\ListPermissions;
use PDO;
use RuntimeException;

final class AccessibleListRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function findForAccount(int|string $accountId): array
    {
        $sql = 'SELECT lic_liste.nom as nom, lic_liste.lien_partage as lien_partage, lic_liste.id as id
            FROM lic_liste
            INNER JOIN lic_autorisation ON lic_autorisation.id_liste = lic_liste.id
            WHERE lic_autorisation.id_compte = ? AND lic_liste.deleted_to IS NULL
              AND (' . ListPermissions::OWNER_SQL . '
                   OR (lic_liste.partage = "limite" AND lic_autorisation.type IN ' . ListPermissions::SHARE_ROLES_SQL . '))
            UNION
            SELECT lic_liste.nom as nom, lic_liste.lien_partage as lien_partage, lic_liste.id as id
            FROM lic_liste
            WHERE lic_liste.partage = "public" AND lic_liste.deleted_to IS NULL
            ORDER BY nom ASC';
        $statement = $this->database->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Preparation de la lecture des listes impossible.');
        }
        try {
            $statement->execute([$accountId]);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }
    }

    public function findOwners(int|string $listId): array
    {
        $sql = 'SELECT lic_compte.prenom as prenom, lic_compte.id as id
            FROM lic_compte
            INNER JOIN lic_autorisation ON lic_autorisation.id_compte = lic_compte.id
            WHERE ' . ListPermissions::OWNER_SQL . ' AND lic_autorisation.id_liste = ?
              AND lic_compte.deleted_to IS NULL
            ORDER BY lic_compte.prenom ASC';
        $statement = $this->database->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Preparation de la lecture des proprietaires impossible.');
        }
        try {
            $statement->execute([$listId]);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }
    }
}
