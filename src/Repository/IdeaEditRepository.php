<?php

namespace App\Repository;

use App\Security\ListPermissions;
use PDO;
use PDOStatement;
use RuntimeException;

final class IdeaEditRepository
{
    public function __construct(private PDO $database)
    {
    }

    private function prepare(string $sql): PDOStatement
    {
        $statement = $this->database->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Operation sur une idee impossible.');
        }
        return $statement;
    }

    public function findAuthorized(int|string $accountId, int|string $target, bool $editing, bool $lock): array|false
    {
        $sql = $editing
            ? 'SELECT lic_autorisation.type as droit, lic_liste.lien_partage as partage,
                      lic_idee.id, lic_idee.nom, lic_idee.commentaire, lic_idee.lien, lic_idee.is_buy,
                      lic_idee.buy_from, lic_idee.price
               FROM lic_autorisation
               INNER JOIN lic_idee ON lic_idee.id_liste = lic_autorisation.id_liste
               INNER JOIN lic_liste ON lic_liste.id = lic_idee.id_liste
               INNER JOIN lic_compte ON lic_compte.id = lic_autorisation.id_compte
               WHERE lic_compte.id = ? AND lic_idee.id = ? AND lic_idee.deleted_to IS NULL'
            : 'SELECT lic_autorisation.type as droit, lic_liste.lien_partage as partage, lic_liste.id as id_liste
               FROM lic_autorisation
               INNER JOIN lic_liste ON lic_liste.id = lic_autorisation.id_liste
               INNER JOIN lic_compte ON lic_compte.id = lic_autorisation.id_compte
               WHERE lic_compte.id = ? AND lic_liste.lien_partage = ?';
        $sql .= ' AND lic_liste.deleted_to IS NULL AND lic_compte.deleted_to IS NULL
                  AND lic_autorisation.type IN ' . ListPermissions::EDIT_ROLES_SQL . '
                  AND (' . ListPermissions::SHARED_LIST_SQL . ' OR ' . ListPermissions::OWNER_SQL . ')
                  ORDER BY (' . ListPermissions::OWNER_SQL . ') DESC LIMIT 1';
        $statement = $this->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
        try {
            $statement->execute([$accountId, $target]);
            return $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function save(
        array $idea,
        int|string $accountId,
        bool $editing,
        bool $delete,
        bool $owner,
        array $fields
    ): void {
        if ($delete) {
            $sql = 'UPDATE lic_idee SET deleted_to = ? WHERE id = ? AND deleted_to IS NULL';
            $params = [(new \DateTime())->format('Y-m-d H:i:s'), $idea['id']];
        } elseif (!$editing) {
            $sql = $owner
                ? 'INSERT INTO lic_idee (id_liste, nom, commentaire, lien, is_buy, price) VALUES (?,?,?,?,?,?)'
                : 'INSERT INTO lic_idee (id_liste, nom, commentaire, lien, buy_from, price) VALUES (?,?,?,?,?,?)';
            $state = $owner ? $fields['bought'] : ($fields['reserve'] ? $accountId : null);
            $params = [$idea['id_liste'], $fields['name'], $fields['comment'], $fields['link'], $state, $fields['price']];
        } elseif ($owner) {
            $sql = 'UPDATE lic_idee SET nom = ?, commentaire = ?, lien = ?, is_buy = ?, price = ?,
                buy_from = CASE WHEN ? = 1 THEN NULL ELSE buy_from END WHERE id = ? AND deleted_to IS NULL';
            $params = [$fields['name'], $fields['comment'], $fields['link'], $fields['bought'], $fields['price'],
                $fields['bought'], $idea['id']];
        } else {
            $sql = 'UPDATE lic_idee SET nom = ?, commentaire = ?, lien = ?, price = ?,
                buy_from = CASE
                    WHEN ? = 1 AND buy_from IS NULL AND COALESCE(is_buy, 0) = 0 THEN ?
                    WHEN ? = 0 AND buy_from = ? AND COALESCE(is_buy, 0) = 0 THEN NULL
                    ELSE buy_from END
                WHERE id = ? AND deleted_to IS NULL';
            $params = [$fields['name'], $fields['comment'], $fields['link'], $fields['price'],
                (int) $fields['reserve'], $accountId, (int) $fields['reserve'], $accountId, $idea['id']];
        }
        $statement = $this->prepare($sql);
        try {
            $statement->execute($params);
            if ($delete && $statement->rowCount() !== 1) {
                throw new RuntimeException('Suppression impossible.');
            }
        } finally {
            $statement->closeCursor();
        }
    }

    public function findReserver(int|string $id): array|false
    {
        $statement = $this->prepare('SELECT mail FROM lic_compte WHERE id = ? AND deleted_to IS NULL');
        try {
            $statement->execute([$id]);
            return $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function notifyDeleted(int|string $id, string $name): void
    {
        $statement = $this->prepare('INSERT INTO lic_notif (id_compte, titre, message) VALUES (?, ?, ?)');
        try {
            $statement->execute([$id, "Suppression d'une idée réservée",
                'L\'idée "' . $name . '" que vous aviez réservée a été supprimée par le propriétaire de la liste.']);
        } finally {
            $statement->closeCursor();
        }
    }
}
