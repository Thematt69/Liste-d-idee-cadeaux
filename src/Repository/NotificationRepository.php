<?php

namespace App\Repository;

use PDO;
use RuntimeException;

final class NotificationRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function unreadForAccount(int|string $accountId): array
    {
        $statement = $this->database->prepare('SELECT id, titre, message, created_to
                FROM lic_notif
                WHERE id_compte = ? AND etat = "non-lu" AND deleted_to IS NULL
                ORDER BY created_to DESC');
        if ($statement === false) {
            throw new RuntimeException('Lecture des notifications impossible.');
        }
        try {
            $statement->execute([$accountId]);
            return $statement->fetchAll();
        } finally {
            $statement->closeCursor();
        }
    }

    public function markRead(int|string $notificationId, int|string $accountId): bool
    {
        $statement = $this->database->prepare('UPDATE lic_notif
                SET etat = "lu", read_at = CURRENT_TIMESTAMP
                WHERE id = ? AND id_compte = ? AND etat = "non-lu" AND deleted_to IS NULL');
        if ($statement === false) {
            throw new RuntimeException('Mise a jour de la notification impossible.');
        }
        try {
            $statement->execute([$notificationId, $accountId]);
            return $statement->rowCount() > 0;
        } finally {
            $statement->closeCursor();
        }
    }
}
