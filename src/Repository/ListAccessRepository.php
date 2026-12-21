<?php

namespace App\Repository;

use App\Security\ListPermissions;
use PDO;
use RuntimeException;
use Throwable;

final class ListAccessRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function find(string $link, int|string $accountId, bool $grantPublicAccess = false): array|false
    {
        // Le droit propriétaire prévaut sur les droits historiques qui se chevauchent.
        $sql = 'SELECT lic_liste.id, lic_liste.nom, lic_liste.partage, lic_autorisation.type AS droit
            FROM lic_liste
            LEFT JOIN lic_autorisation ON lic_autorisation.id_liste = lic_liste.id AND lic_autorisation.id_compte = ?
            WHERE lic_liste.lien_partage = ? AND lic_liste.deleted_to IS NULL
              AND (' . ListPermissions::OWNER_SQL . '
                   OR (' . ListPermissions::SHARED_LIST_SQL . ' AND lic_autorisation.type IN ' . ListPermissions::SHARE_ROLES_SQL . ')
                   OR (lic_liste.partage = "public" AND lic_autorisation.id IS NULL))
            ORDER BY (' . ListPermissions::OWNER_SQL . ') DESC, (lic_autorisation.type = "moderateur") DESC
            LIMIT 1';
        if ($grantPublicAccess) {
            $this->database->beginTransaction();
        }
        try {
            $response = $this->database->prepare($sql . ($grantPublicAccess ? ' FOR UPDATE' : ''));
            if ($response === false) {
                throw new RuntimeException('Lecture indisponible.');
            }
            try {
                $response->execute([$accountId, $link]);
                $list = $response->fetch();
            } finally {
                $response->closeCursor();
            }
            if ($grantPublicAccess) {
                if ($list && $list['partage'] === 'public' && $list['droit'] === null) {
                    $response = $this->database->prepare('INSERT INTO lic_autorisation (id_compte, id_liste, type)
                        SELECT id, ?, "lecteur" FROM lic_compte WHERE id = ? AND deleted_to IS NULL');
                    if ($response === false) {
                        throw new RuntimeException('Lecture indisponible.');
                    }
                    try {
                        $response->execute([$list['id'], $accountId]);
                        $inserted = $response->rowCount();
                    } finally {
                        $response->closeCursor();
                    }
                    if ($inserted !== 1) {
                        throw new RuntimeException('Lecture indisponible.');
                    }
                    $list['droit'] = ListPermissions::READER;
                }
                $this->database->commit();
            }
            return $list;
        } catch (Throwable $error) {
            if ($grantPublicAccess && $this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $error;
        }
    }
}
