<?php

namespace App\Repository;

use PDO;
use PDOStatement;
use RuntimeException;

final class AdminNotificationRepository
{
    public function __construct(private PDO $database)
    {
    }

    private function prepare(string $sql): PDOStatement
    {
        $statement = $this->database->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Operation administrative impossible.');
        }
        return $statement;
    }

    public function lockAdmin(int|string $accountId): bool
    {
        $statement = $this->prepare(
            'SELECT id FROM lic_compte WHERE id = ? AND fonction = "admin" AND deleted_to IS NULL FOR UPDATE'
        );
        try {
            $statement->execute([$accountId]);
            return (bool) $statement->fetch();
        } finally {
            $statement->closeCursor();
        }
    }

    public function lockRecipients(array $ids, bool $all): array
    {
        $sql = 'SELECT id, mail FROM lic_compte WHERE deleted_to IS NULL';
        if (!$all) {
            $sql .= ' AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        }
        $statement = $this->prepare($sql . ' FOR UPDATE');
        try {
            $statement->execute($all ? [] : $ids);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }
    }

    public function createNotifications(array $accounts, string $title, string $message): void
    {
        $statement = $this->prepare("INSERT INTO lic_notif (id_compte, titre, message, content_format) VALUES (?, ?, ?, 'plain-v1')");
        try {
            foreach ($accounts as $account) {
                $statement->execute([$account['id'], $title, $message]);
            }
        } finally {
            $statement->closeCursor();
        }
    }

    public function activeAccounts(): array
    {
        $statement = $this->prepare('SELECT id,prenom,nom,mail FROM lic_compte WHERE deleted_to IS NULL');
        try {
            $statement->execute([]);
            return $statement->fetchAll();
        } finally {
            $statement->closeCursor();
        }
    }
}
