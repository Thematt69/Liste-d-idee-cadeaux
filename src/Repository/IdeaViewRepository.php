<?php

namespace App\Repository;

use PDO;
use RuntimeException;

final class IdeaViewRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function findForList(int|string $listId, string $right): array
    {
        $statement = $this->database->prepare('SELECT  id, nom, commentaire, lien, is_buy,
            CASE WHEN ? = "proprietaire" THEN NULL ELSE buy_from END AS buy_from, price
            FROM lic_idee WHERE id_liste = ? AND deleted_to IS NULL');
        if ($statement === false) {
            throw new RuntimeException('Lecture des idees impossible.');
        }
        try {
            $statement->execute([$right, $listId]);
            return $statement->fetchAll();
        } finally {
            $statement->closeCursor();
        }
    }

    public function findReserver(int|string $accountId): array|false
    {
        $statement = $this->database->prepare('SELECT prenom FROM lic_compte WHERE id = ? AND deleted_to IS NULL');
        if ($statement === false) {
            throw new RuntimeException('Lecture du compte impossible.');
        }
        try {
            $statement->execute([$accountId]);
            return $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }
}
