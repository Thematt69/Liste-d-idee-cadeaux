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
        $statement = $this->database->prepare('SELECT id, titre, message, created_to, content_format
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
            if ($statement->rowCount() > 0) {
                return true;
            }
        } finally {
            $statement->closeCursor();
        }
        $read = $this->database->prepare('SELECT 1 FROM lic_notif
                WHERE id = ? AND id_compte = ? AND etat = "lu" AND deleted_to IS NULL');
        if ($read === false) {
            throw new RuntimeException('Lecture de la notification impossible.');
        }
        try {
            $read->execute([$notificationId, $accountId]);
            return $read->fetchColumn() !== false;
        } finally {
            $read->closeCursor();
        }
    }
}
