<?php

declare(strict_types=1);

namespace App\Repository;

use InvalidArgumentException;
use PDO;
use RuntimeException;

final class ListReadRepository
{
    public function __construct(private PDO $database)
    {
    }

    /**
     * @return list<array{id: int, nom: string, lien_partage: string,
     *     proprietaires: list<array{id: int, prenom: string}>}>
     */
    public function accessibleTo(int $accountId): array
    {
        if ($accountId < 1) {
            throw new InvalidArgumentException('Identité requise.');
        }
        // Preserve the historical UNION: public lists are enumerated for signed-in accounts.
        $statement = $this->database->prepare('SELECT lic_liste.nom, lic_liste.lien_partage, lic_liste.id
            FROM lic_liste
            INNER JOIN lic_autorisation ON lic_autorisation.id_liste = lic_liste.id
            WHERE lic_autorisation.id_compte = ? AND lic_liste.deleted_to IS NULL
            UNION
            SELECT lic_liste.nom, lic_liste.lien_partage, lic_liste.id
            FROM lic_liste
            WHERE lic_liste.partage = "public" AND lic_liste.deleted_to IS NULL
            ORDER BY nom ASC');
        if ($statement === false) {
            throw new RuntimeException('Lecture des listes indisponible.');
        }
        $statement->execute([$accountId]);
        try {
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }
        $lists = [];
        foreach ($rows as $row) {
            $lists[] = ['id' => (int) $row['id'], 'nom' => (string) $row['nom'],
                'lien_partage' => (string) $row['lien_partage'],
                'proprietaires' => $this->ownersOf((int) $row['id'])];
        }
        return $lists;
    }

    /** @return list<array{id: int, prenom: string}> */
    private function ownersOf(int $listId): array
    {
        $statement = $this->database->prepare('SELECT lic_compte.prenom, lic_compte.id
            FROM lic_compte
            INNER JOIN lic_autorisation ON lic_autorisation.id_compte = lic_compte.id
            WHERE lic_autorisation.type = "proprietaire" AND lic_autorisation.id_liste = ?
                AND lic_compte.deleted_to IS NULL
            ORDER BY lic_compte.prenom ASC');
        if ($statement === false) {
            throw new RuntimeException('Lecture des propriétaires indisponible.');
        }
        $statement->execute([$listId]);
        try {
            $owners = [];
            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                $owners[] = ['id' => (int) $row['id'], 'prenom' => (string) $row['prenom']];
            }
            return $owners;
        } finally {
            $statement->closeCursor();
        }
    }
}
